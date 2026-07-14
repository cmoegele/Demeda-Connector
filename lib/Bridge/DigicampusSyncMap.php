<?php
namespace MosesConnector\Bridge;

use RuntimeException;

/**
 * Persistente Zuordnung Moses-Buchung ↔ Digicampus-Singledate (JSON-Datei).
 */
final class DigicampusSyncMap
{
    public static function defaultPath(): string
    {
        $env = getenv('MOSES_DC_MAP_DB');
        if (is_string($env) && $env !== '') {
            return $env;
        }

        return dirname(__DIR__, 2) . '/data/moses_digicampus_map.json';
    }

    public static function open(?string $path = null): self
    {
        $path ??= self::defaultPath();
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("Verzeichnis für Mapping-Datei nicht anlegbar: {$dir}");
        }

        return new self($path);
    }

    private string $path;

    /** @var array<string, array<string, mixed>> */
    private array $rows = [];

    private function __construct(string $path)
    {
        $this->path = $path;
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                $this->rows = $decoded;
            }
        }
    }

    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $moses_id): ?array
    {
        $key = (string) $moses_id;

        return $this->rows[$key] ?? null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listBySemester(string $semester_eid): array
    {
        $result = [];
        foreach ($this->rows as $row) {
            if (($row['semester_eid'] ?? '') === $semester_eid) {
                $result[] = $row;
            }
        }

        return $result;
    }

    public function upsert(
        int $moses_id,
        string $semester_eid,
        string $course_id,
        ?string $topic_id,
        ?string $singledate_id,
        string $content_hash,
        ?string $lvnummer
    ): void {
        $key = (string) $moses_id;
        $this->rows[$key] = [
            'moses_id'      => $moses_id,
            'semester_eid'  => $semester_eid,
            'course_id'     => $course_id,
            'topic_id'      => $topic_id,
            'singledate_id' => $singledate_id,
            'content_hash'  => $content_hash,
            'lvnummer'      => $lvnummer,
            'updated_at'    => gmdate('c'),
        ];
        $this->persist();
    }

    public function delete(int $moses_id): void
    {
        unset($this->rows[(string) $moses_id]);
        $this->persist();
    }

    private function persist(): void
    {
        file_put_contents(
            $this->path,
            json_encode($this->rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL
        );
    }
}
