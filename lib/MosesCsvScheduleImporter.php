<?php
namespace MosesConnector;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Importiert manuelle Moses-CSV-Exporte als resource_bookings (Kiosk-Belegung).
 */
final class MosesCsvScheduleImporter
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? self::createPdoFromEnv();
    }

    /**
     * @return array{
     *   source: string,
     *   deleted: int,
     *   rows: int,
     *   imported: int,
     *   skipped_online: int,
     *   skipped_no_time: int,
     *   skipped_nomap: int,
     *   unmapped_examples: array<int, string>
     * }
     */
    public function importFile(string $file, string $source = ''): array
    {
        if (!is_readable($file)) {
            throw new RuntimeException("CSV-Datei nicht lesbar: {$file}");
        }

        $source_label = basename($source !== '' ? $source : $file);
        $map = $this->buildHeaderMap($this->readHeader($file));

        foreach (['Buchung ID', 'Veranstaltungsname', 'Raumname', 'ISO Beginn', 'ISO Ende'] as $column) {
            if (!array_key_exists($column, $map)) {
                throw new RuntimeException("Pflichtspalte fehlt: {$column}");
            }
        }

        $room_cache = [];
        $stats = [
            'source' => $source_label,
            'deleted' => 0,
            'rows' => 0,
            'imported' => 0,
            'skipped_online' => 0,
            'skipped_nomap' => 0,
            'skipped_no_time' => 0,
            'unmapped_examples' => [],
        ];

        $this->pdo->beginTransaction();

        try {
            $delete_pattern = 'Moses CSV Import: ' . $source_label . ' /%';
            $delete_intervals = $this->pdo->prepare(
                "DELETE i FROM resource_booking_intervals i
                 JOIN resource_bookings b ON b.id = i.booking_id
                 WHERE b.internal_comment LIKE ?"
            );
            $delete_intervals->execute([$delete_pattern]);
            $delete_bookings = $this->pdo->prepare(
                'DELETE FROM resource_bookings WHERE internal_comment LIKE ?'
            );
            $delete_bookings->execute([$delete_pattern]);
            $stats['deleted'] = $delete_bookings->rowCount();

            $fh = fopen($file, 'rb');
            fgetcsv($fh, 0, ';');

            $insert = $this->pdo->prepare(
                'INSERT INTO resource_bookings
                    (id, resource_id, range_id, description, begin, end, repeat_end, mkdate, chdate, internal_comment, preparation_time, booking_type, booking_user_id, repetition_interval, weekdays, subsequent_time)
                 VALUES
                    (:id, :resource_id, :range_id, :description, :begin, :end, :repeat_end, :mkdate, :chdate, :internal_comment, 0, 1, :booking_user_id, \'\', \'\', 0)'
            );
            $insert_interval = $this->pdo->prepare(
                'INSERT INTO resource_booking_intervals
                    (interval_id, resource_id, booking_id, begin, end, mkdate, chdate, takes_place)
                 VALUES
                    (:interval_id, :resource_id, :booking_id, :begin, :end, :mkdate, :chdate, 1)'
            );

            while (($row = fgetcsv($fh, 0, ';')) !== false) {
                $stats['rows']++;
                $booking_id = trim($this->value($row, $map, 'Buchung ID'));
                $title = trim($this->value($row, $map, 'Veranstaltungsname'));
                $room_name_raw = trim($this->value($row, $map, 'Raumname'));
                $iso_begin = trim($this->value($row, $map, 'ISO Beginn'));
                $iso_end = trim($this->value($row, $map, 'ISO Ende'));

                if ($iso_begin === '' || $iso_end === '') {
                    $stats['skipped_no_time']++;
                    continue;
                }

                $begin_ts = $this->parseBerlinTimestamp($iso_begin);
                $end_ts = $this->parseBerlinTimestamp($iso_end);
                if ($begin_ts === null || $end_ts === null || $begin_ts >= $end_ts) {
                    $stats['skipped_no_time']++;
                    continue;
                }

                $normalized = $this->normalizeRoomName($room_name_raw);
                if ($normalized === '' || in_array(mb_strtolower($normalized), ['online', 'ohne ort'], true)) {
                    $stats['skipped_online']++;
                    continue;
                }

                $room_parts = $this->splitRoomNames($room_name_raw);
                if (!$room_parts) {
                    $room_parts = [$normalized];
                }

                $mapped_any = false;
                foreach ($room_parts as $part_raw) {
                    $part = $this->normalizeRoomName($part_raw);
                    if ($part === '' || in_array(mb_strtolower($part), ['online', 'ohne ort'], true)) {
                        continue;
                    }
                    if (!array_key_exists($part, $room_cache)) {
                        $room_cache[$part] = $this->resolveRoomId($this->roomCandidates($part));
                    }
                    $room_id = $room_cache[$part];
                    if (!$room_id) {
                        continue;
                    }
                    $mapped_any = true;

                    $id_seed = $source_label . '|'
                        . ($booking_id !== '' ? $booking_id : $title)
                        . '|' . $iso_begin . '|' . $iso_end . '|' . $part;
                    $id = substr(md5('moses-csv-booking-' . $id_seed), 0, 32);
                    $range_id = substr(md5('moses-csv-range-' . $id_seed), 0, 32);
                    $now = time();

                    $insert->execute([
                        ':id' => $id,
                        ':resource_id' => $room_id,
                        ':range_id' => $range_id,
                        ':description' => $title !== '' ? $title : 'Moses-Termin',
                        ':begin' => $begin_ts,
                        ':end' => $end_ts,
                        ':repeat_end' => $end_ts,
                        ':mkdate' => $now,
                        ':chdate' => $now,
                        ':internal_comment' => 'Moses CSV Import: ' . $source_label . ' / Buchung ' . $booking_id,
                        ':booking_user_id' => '',
                    ]);
                    $insert_interval->execute([
                        ':interval_id' => substr(md5('moses-csv-interval-' . $id), 0, 32),
                        ':resource_id' => $room_id,
                        ':booking_id' => $id,
                        ':begin' => $begin_ts,
                        ':end' => $end_ts,
                        ':mkdate' => $now,
                        ':chdate' => $now,
                    ]);
                    $stats['imported']++;
                }

                if (!$mapped_any) {
                    $stats['skipped_nomap']++;
                    if (count($stats['unmapped_examples']) < 25) {
                        $stats['unmapped_examples'][] = $room_name_raw;
                    }
                }
            }

            fclose($fh);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $stats['unmapped_examples'] = array_values(
            array_unique(
                array_filter(
                    array_map('trim', $stats['unmapped_examples'])
                )
            )
        );

        return $stats;
    }

    /**
     * Importiert Moses-API-Stundenplan-Einträge (mplstundenplan) als resource_bookings.
     *
     * Raumwahl: bevorzugt raumgruppeNames (z. B. „großer Hörsaal LGB“), sonst raumNames, sonst Ort.
     *
     * @param iterable<int, array<string, mixed>> $items
     * @return array{
     *   source: string,
     *   deleted: int,
     *   rows: int,
     *   imported: int,
     *   skipped_online: int,
     *   skipped_no_time: int,
     *   skipped_nomap: int,
     *   unmapped_examples: array<int, string>
     * }
     */
    public function importApiItems(iterable $items, string $source_label = 'API', bool $replace_csv = false): array
    {
        $source_label = trim($source_label) !== '' ? trim($source_label) : 'API';
        $room_cache = [];
        $stats = [
            'source' => $source_label,
            'deleted' => 0,
            'rows' => 0,
            'imported' => 0,
            'skipped_online' => 0,
            'skipped_nomap' => 0,
            'skipped_no_time' => 0,
            'unmapped_examples' => [],
        ];

        $this->pdo->beginTransaction();

        try {
            if ($replace_csv) {
                $stats['deleted'] += $this->deleteByCommentPattern('Moses CSV Import:%');
            }
            $stats['deleted'] += $this->deleteByCommentPattern('Moses API Import: ' . $source_label . ' /%');

            $insert = $this->pdo->prepare(
                'INSERT INTO resource_bookings
                    (id, resource_id, range_id, description, begin, end, repeat_end, mkdate, chdate, internal_comment, preparation_time, booking_type, booking_user_id, repetition_interval, weekdays, subsequent_time)
                 VALUES
                    (:id, :resource_id, :range_id, :description, :begin, :end, :repeat_end, :mkdate, :chdate, :internal_comment, 0, 1, :booking_user_id, \'\', \'\', 0)'
            );
            $insert_interval = $this->pdo->prepare(
                'INSERT INTO resource_booking_intervals
                    (interval_id, resource_id, booking_id, begin, end, mkdate, chdate, takes_place)
                 VALUES
                    (:interval_id, :resource_id, :booking_id, :begin, :end, :mkdate, :chdate, 1)'
            );

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $stats['rows']++;

                $booking_id = (string) ($item['id'] ?? '');
                $title = trim((string) ($item['name'] ?? $item['veranstaltung'] ?? ''));
                $iso_begin = trim((string) ($item['start'] ?? ''));
                $iso_end = trim((string) ($item['end'] ?? ''));

                if ($iso_begin === '' || $iso_end === '') {
                    $stats['skipped_no_time']++;
                    continue;
                }

                $begin_ts = $this->parseBerlinTimestamp($iso_begin);
                $end_ts = $this->parseBerlinTimestamp($iso_end);
                if ($begin_ts === null || $end_ts === null || $begin_ts >= $end_ts) {
                    $stats['skipped_no_time']++;
                    continue;
                }

                $room_parts = $this->roomsFromApiItem($item);
                if (!$room_parts) {
                    $stats['skipped_online']++;
                    continue;
                }

                $mapped_any = false;
                $raw_label = implode(', ', $room_parts);
                foreach ($room_parts as $part_raw) {
                    $part = $this->normalizeRoomName($part_raw);
                    if ($part === '' || in_array(mb_strtolower($part), ['online', 'ohne ort'], true)) {
                        continue;
                    }
                    if (!array_key_exists($part, $room_cache)) {
                        $room_cache[$part] = $this->resolveRoomId($this->roomCandidates($part));
                    }
                    $room_id = $room_cache[$part];
                    if (!$room_id) {
                        continue;
                    }
                    $mapped_any = true;

                    $id_seed = 'api|' . $source_label . '|'
                        . ($booking_id !== '' ? $booking_id : $title)
                        . '|' . $iso_begin . '|' . $iso_end . '|' . $part;
                    $id = substr(md5('moses-api-booking-' . $id_seed), 0, 32);
                    $range_id = substr(md5('moses-api-range-' . $id_seed), 0, 32);
                    $now = time();

                    $insert->execute([
                        ':id' => $id,
                        ':resource_id' => $room_id,
                        ':range_id' => $range_id,
                        ':description' => $title !== '' ? $title : 'Moses-Termin',
                        ':begin' => $begin_ts,
                        ':end' => $end_ts,
                        ':repeat_end' => $end_ts,
                        ':mkdate' => $now,
                        ':chdate' => $now,
                        ':internal_comment' => 'Moses API Import: ' . $source_label . ' / Buchung ' . $booking_id,
                        ':booking_user_id' => '',
                    ]);
                    $insert_interval->execute([
                        ':interval_id' => substr(md5('moses-api-interval-' . $id), 0, 32),
                        ':resource_id' => $room_id,
                        ':booking_id' => $id,
                        ':begin' => $begin_ts,
                        ':end' => $end_ts,
                        ':mkdate' => $now,
                        ':chdate' => $now,
                    ]);
                    $stats['imported']++;
                }

                if (!$mapped_any) {
                    $stats['skipped_nomap']++;
                    if (count($stats['unmapped_examples']) < 25) {
                        $stats['unmapped_examples'][] = $raw_label;
                    }
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $stats['unmapped_examples'] = array_values(
            array_unique(
                array_filter(
                    array_map('trim', $stats['unmapped_examples'])
                )
            )
        );

        return $stats;
    }

    /**
     * Kiosk-Buchungen, die sich mit dem gerade importierten Stundenplan überschneiden.
     *
     * @return array<int, array{
     *   kiosk_id: string,
     *   purpose: string,
     *   internal_comment: string,
     *   room_name: string,
     *   building_name: string,
     *   begin: int,
     *   end: int,
     *   lectures: array<int, array{id: string, title: string, begin: int, end: int}>
     * }>
     */
    public function kioskScheduleOverlaps(string $scheduleCommentLike): array
    {
        $sql = 'SELECT
                k.id AS kiosk_id,
                k.description AS purpose,
                k.internal_comment,
                k.begin AS kiosk_begin,
                k.`end` AS kiosk_end,
                r.name AS room_name,
                b.name AS building_name,
                m.id AS lecture_id,
                m.description AS lecture,
                m.begin AS lecture_begin,
                m.`end` AS lecture_end
            FROM resource_bookings k
            JOIN resource_bookings m
              ON m.resource_id = k.resource_id
             AND m.begin < k.`end`
             AND m.`end` > k.begin
             AND m.id <> k.id
            JOIN resources r ON r.id = k.resource_id
            LEFT JOIN resources b ON b.id = r.parent_id
            WHERE k.internal_comment LIKE ?
              AND k.`end` > ?
              AND m.internal_comment LIKE ?
            ORDER BY k.begin, m.begin';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['Kiosk temporäre Buchung%', time(), $scheduleCommentLike]);

        $grouped = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $id = (string) $row['kiosk_id'];
            if (!isset($grouped[$id])) {
                $grouped[$id] = [
                    'kiosk_id' => $id,
                    'purpose' => (string) $row['purpose'],
                    'internal_comment' => (string) $row['internal_comment'],
                    'room_name' => (string) $row['room_name'],
                    'building_name' => (string) ($row['building_name'] ?? ''),
                    'begin' => (int) $row['kiosk_begin'],
                    'end' => (int) $row['kiosk_end'],
                    'lectures' => [],
                ];
            }
            $lectureId = (string) $row['lecture_id'];
            $grouped[$id]['lectures'][$lectureId] = [
                'id' => $lectureId,
                'title' => (string) $row['lecture'],
                'begin' => (int) $row['lecture_begin'],
                'end' => (int) $row['lecture_end'],
            ];
        }

        $result = [];
        foreach ($grouped as $item) {
            $item['lectures'] = array_values($item['lectures']);
            $result[] = $item;
        }

        return $result;
    }

    private function deleteByCommentPattern(string $pattern): int
    {
        $delete_intervals = $this->pdo->prepare(
            "DELETE i FROM resource_booking_intervals i
             JOIN resource_bookings b ON b.id = i.booking_id
             WHERE b.internal_comment LIKE ?"
        );
        $delete_intervals->execute([$pattern]);
        $delete_bookings = $this->pdo->prepare(
            'DELETE FROM resource_bookings WHERE internal_comment LIKE ?'
        );
        $delete_bookings->execute([$pattern]);

        return $delete_bookings->rowCount();
    }

    /**
     * @param array<string, mixed> $item
     * @return string[]
     */
    private function roomsFromApiItem(array $item): array
    {
        $groups = $this->normalizeStringList($item['raumgruppeNames'] ?? []);
        if ($groups) {
            return $groups;
        }

        $names = $this->normalizeStringList($item['raumNames'] ?? []);
        if ($names) {
            return $names;
        }

        $ort = $this->normalizeRoomName(trim((string) ($item['ort'] ?? '')));
        if ($ort === '' || in_array(mb_strtolower($ort), ['online', 'ohne ort'], true)) {
            return [];
        }

        return [$ort];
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

    private static function createPdoFromEnv(): PDO
    {
        $host = getenv('DB_STUDIP_HOST') ?: 'localhost';
        $db   = getenv('DB_STUDIP_DATABASE') ?: 'studip';
        $user = getenv('DB_STUDIP_USER') ?: 'studip';
        $pass = getenv('DB_STUDIP_PASSWORD') ?: 'StudIP_Test_2026!';

        return new PDO(
            "mysql:host={$host};dbname={$db};charset=utf8mb4",
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    /**
     * @return string[]
     */
    private function readHeader(string $file): array
    {
        $fh = fopen($file, 'rb');
        $header = fgetcsv($fh, 0, ';');
        fclose($fh);
        if (!is_array($header)) {
            throw new RuntimeException('CSV-Header konnte nicht gelesen werden.');
        }

        return $header;
    }

    /**
     * @param string[] $header
     * @return array<string, int>
     */
    private function buildHeaderMap(array $header): array
    {
        $map = [];
        foreach ($header as $idx => $name) {
            $map[trim((string) $name)] = $idx;
        }

        return $map;
    }

    /**
     * @param array<int, string> $row
     * @param array<string, int> $map
     */
    private function value(array $row, array $map, string $column): string
    {
        $idx = $map[$column] ?? null;
        if ($idx === null || !array_key_exists($idx, $row)) {
            return '';
        }

        return (string) $row[$idx];
    }

    /**
     * Moses-ISO-Zeiten sind Lokalzeit (Europe/Berlin), nicht UTC.
     * PHP-Default auf dem Server ist oft UTC → sonst +1/+2h Verschiebung im Display.
     */
    private function parseBerlinTimestamp(string $value): ?int
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        try {
            $dt = new \DateTimeImmutable($value, new \DateTimeZone('Europe/Berlin'));
        } catch (\Exception $e) {
            return null;
        }

        return $dt->getTimestamp();
    }

    private function normalizeRoomName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '';
        }

        $name = preg_replace('/\s+/', ' ', $name) ?? $name;
        $name = preg_replace('/^MHC,\s*/i', '', $name) ?? $name;
        $name = preg_replace('/^LGB\s+(\d{2}\.\d{3})$/i', '$1', $name) ?? $name;

        // AKK SR1.3 → SR1.3
        if (preg_match('/^AKK\s+(SR\d+(?:\.\d+)?)$/iu', $name, $m)) {
            return trim($m[1]);
        }
        // AKK SR3.1 / MK1 → SR3.1-MK1
        if (preg_match('/^AKK\s+(SR\d+(?:\.\d+)?)\s*\/\s*(MK\d+)$/iu', $name, $m)) {
            return trim($m[1]) . '-' . trim($m[2]);
        }
        // AKK LB1 → LB1
        if (preg_match('/^AKK\s+(LB\d+)$/iu', $name, $m)) {
            return trim($m[1]);
        }
        // LGB Hörsaal 2 LGB → Hörsaal 2 LGB
        if (preg_match('/^LGB\s+(Hörsaal\s+\d+\s+LGB)$/iu', $name, $m)) {
            return trim($m[1]);
        }
        // VG3 VG3_0.049 → VG3_0.049
        if (preg_match('/^VG3\s+(VG3_.+)$/iu', $name, $m)) {
            return trim($m[1]);
        }
        // SIP SIP_3.B.059 → SIP_3.B.059
        if (preg_match('/^SIP\s+(SIP_.+)$/iu', $name, $m)) {
            return trim($m[1]);
        }

        return trim($name);
    }

    /**
     * Mehrfachräume in einer Zelle aufteilen (Komma-getrennt).
     *
     * @return string[]
     */
    private function splitRoomNames(string $room_name_raw): array
    {
        $parts = preg_split('/\s*,\s*/', $room_name_raw) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts), static fn ($p) => $p !== ''));

        return $parts;
    }

    /**
     * @return string[]
     */
    private function roomCandidates(string $room_name): array
    {
        $candidates = [$room_name];
        if (preg_match('/^[A-ZÄÖÜ]{2,5}\s+(.+)$/u', $room_name, $m)) {
            $candidates[] = trim($m[1]);
        }
        // SR3.1 / MK1 ohne AKK-Prefix
        if (preg_match('/^(SR\d+(?:\.\d+)?)\s*\/\s*(MK\d+)$/iu', $room_name, $m)) {
            $candidates[] = trim($m[1]) . '-' . trim($m[2]);
            $candidates[] = trim($m[1]);
        }
        // nur SR-Teil
        if (preg_match('/^(SR\d+(?:\.\d+)?)/iu', $room_name, $m)) {
            $candidates[] = trim($m[1]);
        }

        return array_values(array_unique(array_filter($candidates)));
    }

    /**
     * @param string[] $room_names
     */
    private function resolveRoomId(array $room_names): ?string
    {
        foreach ($room_names as $room_name) {
            $exact = $this->pdo->prepare('SELECT id FROM resources WHERE name = ? LIMIT 1');
            $exact->execute([$room_name]);
            $id = $exact->fetchColumn();
            if ($id !== false) {
                return (string) $id;
            }
        }

        foreach ($room_names as $room_name) {
            if (!preg_match('/^\d{2}\.\d{3}$/', $room_name)) {
                continue;
            }
            $lgb = $this->pdo->prepare(
                "SELECT r.id FROM resources r
                 JOIN resources b ON b.id = r.parent_id
                 WHERE r.name = ? AND b.name = 'Lehrgebäude'
                 LIMIT 1"
            );
            $lgb->execute([$room_name]);
            $id = $lgb->fetchColumn();
            if ($id !== false) {
                return (string) $id;
            }
        }

        foreach ($room_names as $room_name) {
            $fuzzy = $this->pdo->prepare('SELECT id, name FROM resources WHERE name LIKE ?');
            $fuzzy->execute(['%' . $room_name . '%']);
            while ($row = $fuzzy->fetch(PDO::FETCH_ASSOC)) {
                $candidate = $this->normalizeRoomName((string) $row['name']);
                if ($candidate === $room_name) {
                    return (string) $row['id'];
                }
            }
        }

        return null;
    }
}
