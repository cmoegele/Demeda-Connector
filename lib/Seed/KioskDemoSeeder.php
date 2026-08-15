<?php
namespace MosesConnector\Seed;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Demo-Daten: Studienbereiche Humanmedizin, Beispiel-Veranstaltungen, Kiosk-Belegungen.
 */
final class KioskDemoSeeder
{
    private const INSTITUTE_ID = '7d72c157fec1726886b69683678c9341';
    private const SEMESTER_SOSE_2026 = 'a1b2c3d4e5f6789012345678sose2026';
    private const PUBLIC_PLAN_PROPERTY = '94514a9ff5b3336a03cb8b82c8eaf148';
    private const BOOKING_COMMENT_PREFIX = 'Kiosk Demo Seed';

    /** @var array<string, string> */
    private const DEMO_ROOMS = [
        'SR1.2'  => 'd13dca08abdad11a6ea6c881108eec8d',
        'SR1.3'  => '0695983cc2210b82aa72c36a9184283d',
        '01.003' => '0a5fb61efc5c3f6bce7f01faf5230ebe',
    ];

  private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? self::createPdo();
    }

    /**
     * @return array{study_areas: int, courses: int, rooms_public: int, bookings: int, weeks: int, from: string, until: string}
     */
    public function seedAll(int $weeks = 4, ?\DateTimeInterface $until = null): array
    {
        $areas = $this->seedStudyAreas();
        $courses = $this->seedCourses($areas);
        $rooms = $this->ensurePublicRooms();
        $bookings = $this->seedKioskBookings($weeks, $until);

        $week_start = new \DateTime('monday this week');
        $week_start->setTime(0, 0, 0);
        $resolved_weeks = $until ? $this->weeksUntil($week_start, $until) : $weeks;
        $end = $until
            ? \DateTimeImmutable::createFromInterface($until)
            : (clone $week_start)->modify('+' . ($resolved_weeks * 7 - 1) . ' days');

        return [
            'study_areas'  => count($areas),
            'courses'      => $courses,
            'rooms_public' => $rooms,
            'bookings'     => $bookings,
            'weeks'        => $resolved_weeks,
            'from'         => $week_start->format('Y-m-d'),
            'until'        => $end->format('Y-m-d'),
        ];
    }

    /**
     * @return array<string, string> name => sem_tree_id
     */
    public function seedStudyAreas(): array
    {
        $now = time();
        $tree = [
            'Humanmedizin' => [
                'Modellstudiengang (M1–M3)' => [
                    'M1 – Grundlagen und Systeme',
                    'M2 – Organ- und Systemschwerpunkte',
                    'M3 – Klinische Perspektiven',
                ],
                'Klinischer Studienabschnitt' => [
                    'Famulatur und PJ-Vorbereitung',
                    'Klinische Wahlfächer',
                ],
                'Wahlfächer und Zusatzangebote' => [
                    'Wahlfächer Medizin',
                    'Skills-Lab und OSCE-Vorbereitung',
                ],
            ],
        ];

        $ids = [];
        $priority = 0;

        foreach ($tree as $root_name => $sections) {
            $root_id = $this->stableId('sem-tree-' . $root_name);
            $this->upsertStudyArea($root_id, 'root', $root_name, $priority++, $now, self::INSTITUTE_ID);
            $ids[$root_name] = $root_id;

            $sub_prio = 0;
            foreach ($sections as $section_name => $leaves) {
                $section_id = $this->stableId('sem-tree-' . $root_name . '-' . $section_name);
                $this->upsertStudyArea($section_id, $root_id, $section_name, $sub_prio++, $now);
                $ids[$section_name] = $section_id;

                $leaf_prio = 0;
                foreach ($leaves as $leaf_name) {
                    $leaf_id = $this->stableId('sem-tree-' . $root_name . '-' . $section_name . '-' . $leaf_name);
                    $this->upsertStudyArea($leaf_id, $section_id, $leaf_name, $leaf_prio++, $now);
                    $ids[$leaf_name] = $leaf_id;
                }
            }
        }

        return $ids;
    }

    /**
     * @param array<string, string> $areas
     */
    public function seedCourses(array $areas): int
    {
        $definitions = [
            ['nr' => 'MED-DEMO-001', 'name' => 'Mikrobiologie, Virologie und Hygiene (Demo)', 'area' => 'M2 – Organ- und Systemschwerpunkte'],
            ['nr' => 'MED-DEMO-002', 'name' => 'Anatomie in vivo – Thorax und Abdomen (Demo)', 'area' => 'M1 – Grundlagen und Systeme'],
            ['nr' => 'MED-DEMO-003', 'name' => 'Propädeutik klinische Medizin (Demo)', 'area' => 'M3 – Klinische Perspektiven'],
            ['nr' => 'MED-DEMO-004', 'name' => 'EKG und Thoraxdiagnostik (Demo)', 'area' => 'Skills-Lab und OSCE-Vorbereitung'],
            ['nr' => 'MED-DEMO-005', 'name' => 'Notfallmedizin Basis (Demo)', 'area' => 'Klinische Wahlfächer'],
            ['nr' => 'MED-DEMO-006', 'name' => 'Kommunikation in der Medizin (Demo)', 'area' => 'Wahlfächer Medizin'],
            ['nr' => 'MED-DEMO-007', 'name' => 'Pathologie – Fallbesprechung (Demo)', 'area' => 'M2 – Organ- und Systemschwerpunkte'],
            ['nr' => 'MED-DEMO-008', 'name' => 'Pharmakologie Repetitorium (Demo)', 'area' => 'M1 – Grundlagen und Systeme'],
            ['nr' => 'MED-DEMO-009', 'name' => 'PJ-Briefing Innere Medizin (Demo)', 'area' => 'Famulatur und PJ-Vorbereitung'],
            ['nr' => 'MED-DEMO-010', 'name' => 'OSCE-Training Kommunikation (Demo)', 'area' => 'Skills-Lab und OSCE-Vorbereitung'],
            ['nr' => 'MED-DEMO-011', 'name' => 'Radiologie Einführung (Demo)', 'area' => 'Klinische Wahlfächer'],
            ['nr' => 'MED-DEMO-012', 'name' => 'Ethik in der Humanmedizin (Demo)', 'area' => 'Wahlfächer Medizin'],
        ];

        $now = time();
        $created = 0;

        foreach ($definitions as $def) {
            $course_id = $this->stableId('course-' . $def['nr']);
            $area_id = $areas[$def['area']] ?? null;

            $stmt = $this->pdo->prepare(
                'INSERT INTO seminare
                    (Seminar_id, VeranstaltungsNummer, Institut_id, Name, Untertitel, status, Beschreibung,
                     Lesezugriff, Schreibzugriff, art, mkdate, chdate, visible)
                 VALUES
                    (:id, :nr, :inst, :name, :subtitle, 1, :desc, 0, 0, :art, :mk, :ch, 1)
                 ON DUPLICATE KEY UPDATE
                    Name = VALUES(Name),
                    VeranstaltungsNummer = VALUES(VeranstaltungsNummer),
                    Institut_id = VALUES(Institut_id),
                    chdate = VALUES(chdate),
                    visible = 1'
            );
            $stmt->execute([
                ':id'       => $course_id,
                ':nr'       => $def['nr'],
                ':inst'     => self::INSTITUTE_ID,
                ':name'     => $def['name'],
                ':subtitle' => 'Demeda Kiosk-Demo',
                ':desc'     => 'Automatisch angelegte Demo-Veranstaltung für Stud.IP und Raumdisplay.',
                ':art'      => 'Vorlesung',
                ':mk'       => $now,
                ':ch'       => $now,
            ]);

            $this->pdo->prepare(
                'INSERT IGNORE INTO semester_courses (semester_id, course_id) VALUES (?, ?)'
            )->execute([self::SEMESTER_SOSE_2026, $course_id]);

            if ($area_id) {
                $this->pdo->prepare(
                    'INSERT IGNORE INTO seminar_sem_tree (seminar_id, sem_tree_id) VALUES (?, ?)'
                )->execute([$course_id, $area_id]);
            }

            $created++;
        }

        return $created;
    }

    public function ensurePublicRooms(): int
    {
        $now = time();
        $updated = 0;

        foreach (self::DEMO_ROOMS as $name => $room_id) {
            $exists = $this->pdo->prepare('SELECT id FROM resources WHERE id = ?');
            $exists->execute([$room_id]);
            if (!$exists->fetchColumn()) {
                throw new RuntimeException("Raum nicht gefunden: {$name} ({$room_id})");
            }

            $this->pdo->prepare(
                'UPDATE resources SET requestable = 1, chdate = ? WHERE id = ?'
            )->execute([$now, $room_id]);

            $this->pdo->prepare(
                'INSERT INTO resource_properties (resource_id, property_id, state, mkdate, chdate)
                 VALUES (?, ?, \'1\', ?, ?)
                 ON DUPLICATE KEY UPDATE state = \'1\', chdate = VALUES(chdate)'
            )->execute([$room_id, self::PUBLIC_PLAN_PROPERTY, $now, $now]);

            $updated++;
        }

        return $updated;
    }

    public function seedKioskBookings(int $weeks = 4, ?\DateTimeInterface $until = null): int
    {
        $this->pdo->exec(
            "DELETE i FROM resource_booking_intervals i
             JOIN resource_bookings b ON b.id = i.booking_id
             WHERE b.internal_comment LIKE " . $this->pdo->quote(self::BOOKING_COMMENT_PREFIX . '%')
        );
        $this->pdo->exec(
            'DELETE FROM resource_bookings WHERE internal_comment LIKE '
            . $this->pdo->quote(self::BOOKING_COMMENT_PREFIX . '%')
        );

        $titles = [
            '[MED-DEMO-001] Mikrobiologie, Virologie und Hygiene',
            '[MED-DEMO-002] Anatomie in vivo – Thorax',
            '[MED-DEMO-003] Propädeutik klinische Medizin',
            '[MED-DEMO-004] EKG und Thoraxdiagnostik',
            '[MED-DEMO-005] Notfallmedizin Basis',
            '[MED-DEMO-006] Kommunikation in der Medizin',
            '[MED-DEMO-007] Pathologie – Fallbesprechung',
            '[MED-DEMO-008] Pharmakologie Repetitorium',
            '[MED-DEMO-009] PJ-Briefing Innere Medizin',
            '[MED-DEMO-010] OSCE-Training Kommunikation',
            '[MED-DEMO-011] Radiologie Einführung',
            '[MED-DEMO-012] Ethik in der Humanmedizin',
            'Skills-Lab: Nadelführung und Naht',
            'Tutorium: EKG-Interpretation',
            'Seminar: Pharmakologie Fall',
        ];

        $room_slots = [
            'SR1.2' => [
                [1, ['08:15', '10:00'], ['10:15', '12:00'], ['14:15', '16:00']],
                [2, ['08:15', '10:00'], ['10:15', '12:00'], ['16:15', '18:00']],
                [3, ['08:15', '10:00'], ['14:15', '16:00'], ['16:15', '18:00']],
                [4, ['10:15', '12:00'], ['14:15', '16:00']],
                [5, ['08:15', '10:00'], ['10:15', '12:00'], ['14:15', '16:00']],
            ],
            'SR1.3' => [
                [1, ['08:15', '10:00'], ['10:15', '12:00'], ['14:15', '16:00'], ['16:15', '18:00']],
                [2, ['08:15', '10:00'], ['14:15', '16:00']],
                [3, ['10:15', '12:00'], ['14:15', '16:00'], ['16:15', '18:00']],
                [4, ['08:15', '10:00'], ['10:15', '12:00'], ['14:15', '16:00']],
                [5, ['10:15', '12:00'], ['14:15', '16:00']],
            ],
            '01.003' => [
                [1, ['08:15', '10:00'], ['10:15', '12:00']],
                [2, ['14:15', '16:00'], ['16:15', '18:00']],
                [3, ['08:15', '10:00'], ['14:15', '16:00']],
                [4, ['10:15', '12:00']],
                [5, ['08:15', '10:00'], ['10:15', '12:00'], ['14:15', '16:00']],
            ],
        ];

        $week_start = new \DateTime('monday this week');
        $week_start->setTime(0, 0, 0);
        if ($until !== null) {
            $weeks = $this->weeksUntil($week_start, $until);
        }
        $weeks = max(1, min(52, $weeks));
        $inserted = 0;
        $title_idx = 0;

        $insert_booking = $this->pdo->prepare(
            'INSERT INTO resource_bookings
                (id, resource_id, range_id, description, begin, end, repeat_end, mkdate, chdate,
                 internal_comment, preparation_time, booking_type, booking_user_id, repetition_interval, weekdays, subsequent_time)
             VALUES
                (:id, :resource_id, :range_id, :description, :begin, :end, :repeat_end, :mkdate, :chdate,
                 :comment, 0, 1, \'\', \'\', \'\', 0)'
        );
        $insert_interval = $this->pdo->prepare(
            'INSERT INTO resource_booking_intervals
                (interval_id, resource_id, booking_id, begin, end, mkdate, chdate, takes_place)
             VALUES
                (:interval_id, :resource_id, :booking_id, :begin, :end, :mkdate, :chdate, 1)'
        );

        for ($w = 0; $w < $weeks; $w++) {
            foreach ($room_slots as $room_name => $weekday_patterns) {
                $resource_id = self::DEMO_ROOMS[$room_name];

                foreach ($weekday_patterns as $pattern) {
                    $weekday = (int) array_shift($pattern);
                    $day = (clone $week_start)->modify('+' . ($w * 7 + $weekday - 1) . ' days');

                    foreach ($pattern as $slot) {
                        [$from, $to] = $slot;
                        $begin = \DateTime::createFromFormat('Y-m-d H:i', $day->format('Y-m-d') . ' ' . $from);
                        $end   = \DateTime::createFromFormat('Y-m-d H:i', $day->format('Y-m-d') . ' ' . $to);
                        if (!$begin || !$end) {
                            continue;
                        }

                        $title = $titles[$title_idx % count($titles)];
                        $title_idx++;

                        $seed = self::BOOKING_COMMENT_PREFIX . '|' . $room_name . '|' . $begin->format('c');
                        $booking_id = $this->stableId('booking-' . $seed);
                        $range_id   = $this->stableId('range-' . $seed);
                        $now = time();

                        $insert_booking->execute([
                            ':id'          => $booking_id,
                            ':resource_id' => $resource_id,
                            ':range_id'    => $range_id,
                            ':description' => $title,
                            ':begin'       => $begin->getTimestamp(),
                            ':end'         => $end->getTimestamp(),
                            ':repeat_end'  => $end->getTimestamp(),
                            ':mkdate'      => $now,
                            ':chdate'      => $now,
                            ':comment'     => self::BOOKING_COMMENT_PREFIX . ' / ' . $room_name,
                        ]);
                        $insert_interval->execute([
                            ':interval_id' => $this->stableId('interval-' . $seed),
                            ':resource_id' => $resource_id,
                            ':booking_id'  => $booking_id,
                            ':begin'       => $begin->getTimestamp(),
                            ':end'         => $end->getTimestamp(),
                            ':mkdate'      => $now,
                            ':chdate'      => $now,
                        ]);
                        $inserted++;
                    }
                }
            }
        }

        return $inserted;
    }

    private function upsertStudyArea(
        string $id,
        string $parent_id,
        string $name,
        int $priority,
        int $now,
        ?string $studip_object_id = null
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO sem_tree
                (sem_tree_id, parent_id, priority, info, name, studip_object_id, type, mkdate, chdate)
             VALUES
                (:id, :parent, :prio, :info, :name, :obj, 0, :mk, :ch)
             ON DUPLICATE KEY UPDATE
                parent_id = VALUES(parent_id),
                name = VALUES(name),
                priority = VALUES(priority),
                studip_object_id = VALUES(studip_object_id),
                chdate = VALUES(chdate)'
        );
        $stmt->execute([
            ':id'     => $id,
            ':parent' => $parent_id,
            ':prio'   => $priority,
            ':info'   => 'Demeda Demo Studienbereich',
            ':name'   => $name,
            ':obj'    => $studip_object_id,
            ':mk'     => $now,
            ':ch'     => $now,
        ]);
    }

    private function weeksUntil(\DateTimeInterface $week_start, \DateTimeInterface $until): int
    {
        $start = \DateTimeImmutable::createFromInterface($week_start)->setTime(0, 0, 0);
        $end = \DateTimeImmutable::createFromInterface($until)->setTime(23, 59, 59);
        if ($end < $start) {
            throw new RuntimeException('Enddatum liegt vor Wochenbeginn.');
        }

        $days = (int) $start->diff($end)->days;

        return (int) floor($days / 7) + 1;
    }

    private function stableId(string $key): string
    {
        return substr(md5('demeda-kiosk-demo-' . $key), 0, 32);
    }

    private static function createPdo(): PDO
    {
        $host = getenv('DB_STUDIP_HOST') ?: 'localhost';
        $db   = getenv('DB_STUDIP_DATABASE') ?: 'studip';
        $user = getenv('DB_STUDIP_USER') ?: 'studip';
        $pass = getenv('DB_STUDIP_PASSWORD') ?: 'StudIP_Test_2026!';

        if ($pass === '') {
            throw new RuntimeException('DB_STUDIP_PASSWORD setzen.');
        }

        return new PDO(
            "mysql:host={$host};dbname={$db};charset=utf8mb4",
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
}
