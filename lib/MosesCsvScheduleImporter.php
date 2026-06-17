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

                $begin_ts = strtotime($iso_begin);
                $end_ts = strtotime($iso_end);
                if (!$begin_ts || !$end_ts || $begin_ts >= $end_ts) {
                    $stats['skipped_no_time']++;
                    continue;
                }

                $normalized = $this->normalizeRoomName($room_name_raw);
                if ($normalized === '' || in_array(mb_strtolower($normalized), ['online', 'ohne ort'], true)) {
                    $stats['skipped_online']++;
                    continue;
                }

                if (!array_key_exists($normalized, $room_cache)) {
                    $room_cache[$normalized] = $this->resolveRoomId($this->roomCandidates($normalized));
                }
                $room_id = $room_cache[$normalized];

                if (!$room_id) {
                    $stats['skipped_nomap']++;
                    if (count($stats['unmapped_examples']) < 25) {
                        $stats['unmapped_examples'][] = $room_name_raw;
                    }
                    continue;
                }

                $id_seed = $source_label . '|'
                    . ($booking_id !== '' ? $booking_id : $title)
                    . '|' . $iso_begin . '|' . $iso_end . '|' . $room_name_raw;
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

    private function normalizeRoomName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '';
        }

        $name = preg_replace('/\s+/', ' ', $name) ?? $name;
        $name = preg_replace('/^MHC,\s*/i', '', $name) ?? $name;
        $name = preg_replace('/^LGB\s+(\d{2}\.\d{3})$/i', '$1', $name) ?? $name;

        return trim($name);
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
