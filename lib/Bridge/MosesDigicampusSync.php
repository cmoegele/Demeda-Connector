<?php
namespace MosesConnector\Bridge;

use MosesConnector\DigicampusAPI;
use RuntimeException;

/**
 * Synchronisiert Moses-Stundenplan-Einträge mit Digicampus-Singledates.
 */
final class MosesDigicampusSync
{
    private MosesHttpClient $moses;
    private DigicampusAPI $digicampus;
    private DigicampusSyncMap $map;

    /** @var array<string, string> */
    private array $course_overrides;

    /** @var int[] */
    private array $moses_id_filter;

    private string $veranstaltung_prefix;

    private ?string $default_course_id;

    private ?ModuleCourseMap $module_course_map;

    private ?MosesModuleResolver $module_resolver;

    private ?MosesLocalEidMap $local_eid_map;

    /** @var string[] */
    private array $module_number_filter;

    public function __construct(
        MosesHttpClient $moses,
        DigicampusAPI $digicampus,
        DigicampusSyncMap $map,
        array $course_overrides = [],
        array $moses_id_filter = [],
        string $veranstaltung_prefix = '',
        ?string $default_course_id = null,
        ?ModuleCourseMap $module_course_map = null,
        array $module_number_filter = [],
        ?MosesLocalEidMap $local_eid_map = null
    ) {
        $this->moses = $moses;
        $this->digicampus = $digicampus;
        $this->map = $map;
        $this->course_overrides = $course_overrides;
        $this->moses_id_filter = array_map('intval', $moses_id_filter);
        $this->veranstaltung_prefix = $veranstaltung_prefix;
        $this->default_course_id = $default_course_id;
        $this->module_course_map = $module_course_map;
        $this->local_eid_map = $local_eid_map;
        $this->module_resolver = ($module_course_map || $module_number_filter || $local_eid_map)
            ? new MosesModuleResolver($moses, $local_eid_map)
            : null;
        $this->module_number_filter = array_map(
            static fn (string $value): string => ModuleNumber::normalize($value),
            $module_number_filter
        );
    }

    /**
     * @return array{
     *   created: int,
     *   updated: int,
     *   unchanged: int,
     *   skipped: int,
     *   pruned: int,
     *   errors: string[]
     * }
     */
    public function sync(
        string $semester_eid,
        bool $dry_run = false,
        bool $prune = false
    ): array {
        $stats = [
            'created'   => 0,
            'updated'   => 0,
            'unchanged' => 0,
            'skipped'   => 0,
            'pruned'    => 0,
            'errors'    => [],
        ];

        $seen_moses_ids = [];

        foreach ($this->moses->fetchSchedule($semester_eid) as $item) {
            $moses_id = (int) ($item['id'] ?? 0);
            if ($moses_id <= 0) {
                $stats['skipped'] += 1;
                continue;
            }

            if ($this->moses_id_filter && !in_array($moses_id, $this->moses_id_filter, true)) {
                continue;
            }

            $veranstaltung_eid = trim((string) ($item['veranstaltungEid'] ?? ''));
            if ($veranstaltung_eid === '') {
                $stats['skipped'] += 1;
                continue;
            }

            if (
                $this->veranstaltung_prefix !== ''
                && !str_starts_with($veranstaltung_eid, $this->veranstaltung_prefix)
            ) {
                continue;
            }

            if ($this->module_number_filter && !$this->matchesModuleFilter($item)) {
                continue;
            }

            $seen_moses_ids[$moses_id] = true;

            try {
                $action = $this->syncItem($semester_eid, $item, $dry_run);
                $stats[$action] += 1;
            } catch (\Throwable $e) {
                $lv = $item['lvnummer'] ?? '?';
                $stats['errors'][] = "Moses #{$moses_id} (LV {$lv}): " . $e->getMessage();
            }
        }

        if ($prune && !$dry_run) {
            foreach ($this->map->listBySemester($semester_eid) as $row) {
                $moses_id = (int) $row['moses_id'];
                if (isset($seen_moses_ids[$moses_id])) {
                    continue;
                }

                $course_id = (string) $row['course_id'];
                $singledate_id = (string) ($row['singledate_id'] ?? '');
                if ($singledate_id === '') {
                    $this->map->delete($moses_id);
                    $stats['pruned'] += 1;
                    continue;
                }

                try {
                    $this->digicampus->deleteSingleDate($course_id, $singledate_id);
                    $this->map->delete($moses_id);
                    $stats['pruned'] += 1;
                } catch (\Throwable $e) {
                    $stats['errors'][] = "Prune Moses #{$moses_id}: " . $e->getMessage();
                }
            }
        }

        return $stats;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function syncItem(string $semester_eid, array $item, bool $dry_run): string
    {
        $moses_id = (int) $item['id'];
        $veranstaltung_eid = trim((string) ($item['veranstaltungEid'] ?? ''));

        if ($veranstaltung_eid === '') {
            throw new RuntimeException('Fehlendes Feld veranstaltungEid.');
        }

        [$course_id, $topic_id] = $this->parseVeranstaltungEid($veranstaltung_eid, $item);
        $payload = $this->buildSingleDatePayload($item);
        $hash = $this->buildContentHash($payload);

        $existing = $this->map->find($moses_id);
        if ($existing && ($existing['content_hash'] ?? '') === $hash && !empty($existing['singledate_id'])) {
            return 'unchanged';
        }

        if ($dry_run) {
            return $existing && !empty($existing['singledate_id']) ? 'updated' : 'created';
        }

        $singledate_id = $existing['singledate_id'] ?? null;
        if ($singledate_id) {
            $this->digicampus->updateSingleDate($course_id, (string) $singledate_id, $payload);
            $this->map->upsert(
                $moses_id,
                $semester_eid,
                $course_id,
                $topic_id,
                (string) $singledate_id,
                $hash,
                isset($item['lvnummer']) ? (string) $item['lvnummer'] : null
            );

            return 'updated';
        }

        $singledate_id = $this->digicampus->createSingleDate($course_id, $payload);
        $this->map->upsert(
            $moses_id,
            $semester_eid,
            $course_id,
            $topic_id,
            $singledate_id,
            $hash,
            isset($item['lvnummer']) ? (string) $item['lvnummer'] : null
        );

        return 'created';
    }

    /**
     * @param array<string, mixed> $item
     * @return array{0: string, 1: ?string}
     */
    private function parseVeranstaltungEid(string $veranstaltung_eid, array $item): array
    {
        if (isset($this->course_overrides[$veranstaltung_eid])) {
            return [$this->course_overrides[$veranstaltung_eid], null];
        }

        if ($this->module_course_map && $this->module_resolver) {
            foreach ($this->module_resolver->resolveModuleNumbers($item) as $module_number) {
                $course_id = $this->module_course_map->get($module_number);
                if ($course_id) {
                    return [$course_id, $module_number];
                }
            }

            $modules = $this->module_resolver->resolveModuleNumbers($item);
            throw new RuntimeException(
                'Keine Digicampus-Zuordnung für Modulnummer(n): '
                . ($modules ? implode(', ', $modules) : 'keine Modulnummer am Termin')
            );
        }

        $parts = explode('-', $veranstaltung_eid, 2);
        if (
            count($parts) === 2
            && preg_match('/^[a-f0-9]{32}$/i', $parts[0])
            && preg_match('/^[a-f0-9]{32}$/i', $parts[1])
        ) {
            return [$parts[0], $parts[1]];
        }

        if ($this->default_course_id) {
            return [$this->default_course_id, $veranstaltung_eid];
        }

        if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
            throw new RuntimeException("Ungültige veranstaltungEid: {$veranstaltung_eid}");
        }

        return [$parts[0], $parts[1]];
    }

    /**
     * @param array<string, mixed> $item
     */
    private function matchesModuleFilter(array $item): bool
    {
        if (!$this->module_resolver) {
            return false;
        }

        $numbers = $this->module_resolver->resolveModuleNumbers($item);

        return (bool) array_intersect($numbers, $this->module_number_filter);
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function buildSingleDatePayload(array $item): array
    {
        $start = $this->parseTimestamp($item['start'] ?? null, 'start');
        $end = $this->parseTimestamp($item['end'] ?? null, 'end');

        if ($end <= $start) {
            throw new RuntimeException('Endzeit liegt nicht nach Startzeit.');
        }

        $payload = [
            'start_time' => $start,
            'end_time'   => $end,
            'type'       => $this->mapEventType($item),
        ];

        $room = $this->resolveRoomLabel($item);
        if ($room !== '') {
            $payload['room'] = $room;
        }

        $teachers = $this->normalizeStringList($item['dozierendeEids'] ?? []);
        if ($teachers) {
            $payload['related_persons'] = $teachers;
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildContentHash(array $payload): string
    {
        $normalized = $payload;
        if (isset($normalized['related_persons']) && is_array($normalized['related_persons'])) {
            $persons = $normalized['related_persons'];
            sort($persons);
            $normalized['related_persons'] = $persons;
        }

        return hash('sha256', json_encode($normalized, JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<string, mixed> $item
     */
    private function resolveRoomLabel(array $item): string
    {
        $names = $this->normalizeStringList($item['raumNames'] ?? []);
        if ($names) {
            return implode(', ', $names);
        }

        $eids = $this->normalizeStringList($item['raumEids'] ?? []);
        if ($eids) {
            return implode(', ', $eids);
        }

        return '';
    }

    /**
     * @param array<string, mixed> $item
     */
    private function mapEventType(array $item): int
    {
        $candidates = [
            $item['terminTyp'] ?? null,
            $item['terminArt'] ?? null,
            $item['art'] ?? null,
        ];

        foreach ($candidates as $value) {
            if (is_numeric($value)) {
                $int = (int) $value;
                if ($int >= 1 && $int <= 8) {
                    return $int;
                }
            }
        }

        return 1;
    }

    /**
     * @param mixed $value
     * @return string[]
     */
    private function normalizeStringList($value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $entry) {
            if ($entry === null || $entry === '') {
                continue;
            }
            $result[] = (string) $entry;
        }

        return array_values(array_unique($result));
    }

    /**
     * @param mixed $value
     */
    private function parseTimestamp($value, string $field): int
    {
        if (!is_string($value) || trim($value) === '') {
            throw new RuntimeException("Fehlendes Feld {$field}.");
        }

        $ts = strtotime($value);
        if ($ts === false) {
            throw new RuntimeException("Ungültiges Datum in {$field}: {$value}");
        }

        return $ts;
    }
}
