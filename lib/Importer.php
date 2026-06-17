<?php
namespace MosesConnector;

use Config;
use Course;
use CourseDate;
use CourseMember;
use CourseTopic;
use Exception;
use MosesConnector\Models\ImporterBaseGroup;
use Resource;
use ResourceBooking;
use ResourceRequest;
use SimpleORMap;
use Statusgruppen;
use StgteilVersion;
use StudipArrayObject;
use StudipVersion;
use URLHelper;

final class Importer
{
    private MosesAPI $api;
    private StgteilVersion $version;

    private string $semester_id;

    /**
     * @var int[]
     */
    private array $imported = [
        'buildings'    => 0,
        'rooms'        => 0,
        'groups'       => 0,
        'dates'        => 0,
        'statusgroups' => 0,
        'bookings'     => 0,
        'requests'     => 0,
    ];

    /**
     * @var int[]
     */
    private array $deleted = [
        'groups'       => 0,
        'dates'        => 0,
        'statusgroups' => 0,
        'bookings'     => 0,
        'requests'     => 0,
    ];

    /**
     * @var array[]
     */
    private array $storage = [
        'basegroup_ids' => [],
        'course_ids'    => [],
        'date_ids'      => [],
        'statusgroups'  => [],
    ];

    /**
     * @var string[]
     */
    private array $errors = [];

    /**
     * @var int[]
     */
    private array $included_ids = [];

    /**
     * @var string[]
     */
    private array $requestable_room_ids;

    /** @var array */
    private array $filters;

    public static function createDateId($mosesId): string
    {
        return md5("moses-date-{$mosesId}");
    }

    /**
     * @return CourseDate[]
     */
    public static function findDatesByMosesId($mosesId): array
    {
        $result = [];

        $id = self::createDateId($mosesId);
        $date = CourseDate::find($id);
        if (!$date) {
            return $result;
        }

        $result[] = $date;

        $index = 1;
        $cloneId = md5("{$id}|{$index}");
        while ($date = CourseDate::find($cloneId)) {
            $result[] = $date;
            $index += 1;
            $cloneId = md5("{$id}|{$index}");
        }

        return $result;
    }

    public static function createStatusgroupId(CourseDate $date, $mosesId): string
    {
        return md5("statusgruppe-{$date->range_id}-{$mosesId}");
    }

    public static function findStatusgroupByDateANdMosesId(CourseDate $date, $mosesId): ?Statusgruppen
    {
        return Statusgruppen::find(self::createStatusgroupId($date, $mosesId));
    }

    public function __construct(
        MosesAPI $api,
        StgteilVersion $version,
        string $semester_id,
        array $filters = []
    ) {
        $this->api = $api;
        $this->version = $version;
        $this->semester_id = $semester_id;
        $this->filters = $filters;

        $this->requestable_room_ids = Config::get()->MOSES_REQUESTABLE_ROOMS;
    }

    public function setIncludedMosesIds(array $included_ids): Importer
    {
        $this->included_ids = $included_ids;
        return $this;
    }

    private function shouldSkip(StudipArrayObject $item): bool
    {
        if ($this->isIdExcluded($item['id'])) {
            return true;
        }

        if (!empty($this->filters['fachsemester'])) {
            $ids = $this->reduceGroupIds($item['mplBasisgruppeIds'] ?? [], $this->filters['fachsemester']);
            return count($ids) === 0;
        }

        return false;
    }

    private function isIdExcluded(?int $id): bool
    {
        if ($id === null) {
            return false;
        }

        if (count($this->included_ids) === 0) {
            return false;
        }

        return !in_array($id, $this->included_ids);
    }

    private function reduceGroupIds(array $input, array $fachsemester): array
    {
        return array_filter(
            $input,
            function ($id) use ($fachsemester): bool {
                return (bool) ImporterBaseGroup::countBySql(
                    "semester_id = ? AND group_id = ? AND fach_semester IN (?)",
                    [$this->semester_id, $id, $fachsemester]
                );
            }
        );
    }

    public function getImported(string $type): int
    {
        if (!isset($this->imported[$type])) {
            throw new Exception("Unknown type {$type}");
        }
        return $this->imported[$type];
    }

    public function getDeleted(string $type): int
    {
        if (!isset($this->imported[$type])) {
            throw new Exception("Unknown type {$type}");
        }
        return $this->deleted[$type];
    }

    public function import(array $executed_steps = null)
    {
        $execute_step = function (string $step) use ($executed_steps): bool {
            return $executed_steps === null
                || in_array($step, $executed_steps);
        };

        if ($execute_step('buildings')) {
            $this->importBuildings();
        }
        if ($execute_step('rooms')) {
            $this->importRooms();
        }
        if ($execute_step('basegroups')) {
            $this->importBasegroups();
        }
        if ($execute_step('dates')) {
            $this->importDates();
        }
        if ($execute_step('cleanup_bg') && empty($this->filters['fachsemester'])) {
            $this->cleanupBasegroups();
        }
        if ($execute_step('cleanup') && empty($this->filters['fachsemester'])) {
            $this->cleanupDatesAndStatusgroups();
        }
    }

    /** @var ResourceImporter|null */
    private ?ResourceImporter $resource_importer = null;

    private function getResourceImporter(): ResourceImporter
    {
        if ($this->resource_importer === null) {
            $this->resource_importer = new ResourceImporter($this->api);
        }

        return $this->resource_importer;
    }

    private function importBuildings(): void
    {
        $resource_importer = $this->getResourceImporter();
        $resource_importer->importBuildings();

        $this->imported['buildings'] = $resource_importer->getImported('buildings');
        $this->errors = array_merge($this->errors, $resource_importer->getErrors());
    }

    private function importRooms(): void
    {
        $resource_importer = $this->getResourceImporter();

        if ($resource_importer->getImported('buildings') === 0) {
            $resource_importer->importBuildings();
            $this->imported['buildings'] = $resource_importer->getImported('buildings');
        }

        $resource_importer->importRooms();
        $this->imported['rooms'] = $resource_importer->getImported('rooms');
        $this->errors = array_merge($this->errors, $resource_importer->getErrors());
    }

    private function importBasegroups(): void
    {
        $this->api->fetchBaseGroups($this->version->id, null, ['semesterEid' => $this->semester_id])->each(function ($basegroup) {
            $g = new Models\ImporterBaseGroup([$this->semester_id, $basegroup['id']]);
            $g->name = $basegroup['mittelname'];
            $g->fach_semester = $basegroup['fachsemester'];
            $this->imported['groups'] += $g->store();

            $this->storage['basegroup_ids'][] = $basegroup['id'];
        });
    }

    private function importDates(): void
    {
        $this->api->fetchScheduleByStudipSemesterId($this->semester_id)->each(function (StudipArrayObject $item) {
            if ($this->shouldSkip($item)) {
                return;
            }

            if (!isset($item['veranstaltungEid'])) {
                $this->addError(
                    'Fehler bei Eintrag %s: Fehlendes Feld "veranstaltungEid" (lvnummer: %s)',
                    $item['id'],
                    $item['lvnummer']
                );
                return;
            }

            [$course_id, $topic_id] = explode('-', $item['veranstaltungEid']);

            if (!Course::exists($course_id)) {
                $this->addError(
                    'Fehler bei Eintrag %s: Veranstaltung mit Id %s nicht vorhanden (lvnummer: %s)',
                    $item['id'],
                    $course_id,
                    $item['lvnummer']
                );
                return;
            }

            if (!CourseTopic::exists($topic_id)) {
                $this->addError(
                    'Fehler bei Eintrag %s: Thema mit Id %s nicht vorhanden (lvnummer: %s)',
                    $item['id'],
                    $topic_id,
                    $item['lvnummer']
                );
                return;
            }

            // Store course id for later use
            if (!in_array($course_id, $this->storage['course_ids'])) {
                $this->storage['course_ids'][] = $course_id;
            }

            // Create and store date id
            $date_id = self::createDateId($item['id']);
            $this->storage['date_ids'][] = $date_id;

            // Create course date and store relation
            $date = CourseDate::import([
                'termin_id' => $date_id,
                'range_id'  => $course_id,
                'topic_id'  => null,
                'autor_id'  => '',
                'date'      => strtotime($item['start']),
                'end_time'  => strtotime($item['end']),
            ]);
            $this->imported['dates'] += $date->store();

            // Assign topic
            if (!$date->topics->findOneBy('issue_id', $topic_id)) {
                $date->topics[] = CourseTopic::find($topic_id);
                $date->store();
            }

            // Assign teachers
            $assigned = 0;
            foreach ($item['dozierendeEids'] as $teacher_id) {
                if (!CourseMember::exists([$course_id, $teacher_id])) {
                    CourseMember::create([
                        'Seminar_id' => $course_id,
                        'user_id'    => $teacher_id,
                        'status'     => 'dozent',
                    ]);
                }

                if (!$date->dozenten->findOneBy('user_id', $teacher_id)) {
                    $date->dozenten[] = \User::find($teacher_id);
                    $assigned += 1;
                }
            }
            if ($assigned > 0) {
                $date->store();
            }

            $this->storeRelation($date, $item->getArrayCopy());

            // Update statusgroups and room bookings
            $this->updateStatusgroups($date, $item->getArrayCopy());
            $this->updateRoombooking($date, $item->getArrayCopy());
        });
    }

    private function cleanupBasegroups(): void
    {
        $this->deleted['groups'] = Models\ImporterBaseGroup::deleteBySQL(
            'semester_id = ? AND group_id NOT IN (?)',
            [$this->semester_id, $this->storage['basegroup_ids']]
        );
    }

    private function cleanupDatesAndStatusgroups(): void
    {
        // Remove date relations that were not imported this time
        if (count($this->storage['date_ids']) > 0) {
            Models\ImporterBaseGroupRelation::findEachBySQL(
                function (Models\ImporterBaseGroupRelation $relation) {
                    $this->deleted['dates'] += $relation->range->delete();
                    $relation->delete();
                },
                "semester_id = ? AND range_type = 'date' AND range_id NOT IN (?)",
                [$this->semester_id, $this->storage['date_ids']]
            );
        }

        // Remove group relations that were not imported this time
        if (count($this->storage['statusgroups']) > 0) {
            Models\ImporterBaseGroupRelation::findEachBySQL(
                function (Models\ImporterBaseGroupRelation $relation) {
                    $this->deleted['statusgroups'] += $relation->range->delete();
                    $relation->delete();
                },
                "semester_id = ? AND range_type = 'statusgroup' AND range_id NOT IN (?)",
                [$this->semester_id, $this->storage['statusgroups']]
            );
        }

        // Clean up statusgroup assignments to a date
        if (count($this->storage['date_ids']) > 0) {
            CourseDate::findEachBySQL(
                function (CourseDate $date) {
                    if (
                        count($date->statusgruppen) > 0
                        && count($date->statusgruppen) === count($date->course->statusgruppen)
                    ) {
                        $date->statusgruppen->exchangeArray([]);
                        $date->store();
                    }
                },
                "termin_id IN (?)",
                [$this->storage['date_ids']]
            );
        }
    }

    private function updateRoombooking(CourseDate $date, array $item): void
    {
        // Sanitize
        $item['raumEids'] = array_values(array_filter($item['raumEids'] ?? []));
        $item['raumNames'] = array_values(array_filter($item['raumNames'] ?? []));

        if (!empty($item['raumEids']) ) {
            foreach ($item['raumEids'] as $index => $resource_id) {
                $resource_id = $this->resolveResourceId('room', $resource_id);
                if (!$resource_id) {
                    continue;
                }

                $current_date = $this->cloneDate($date, $index, $item);

                if (in_array($resource_id, $this->requestable_room_ids)) {
                    $resource = Resource::find($resource_id);


                    $request = ResourceRequest::findOneByTermin_id($current_date->id);
                    if (!$request) {
                        $request = new ResourceRequest();
                        $request->termin_id = $current_date->id;
                        $request->user_id = \User::findCurrent()->id;
                    } else {
                        $request->last_modified_by = \User::findCurrent()->id;
                    }
                    $request->course_id = $current_date->range_id;
                    $request->resource_id = $resource_id;
                    $request->category_id = $resource->category_id;
                    $request->begin = strtotime($item['start']);
                    $request->end = strtotime($item['end']);

                    if ($request->isNew() || $request->isDirty()) {
                        $request->comment = 'Importiert durch Moses-Connector (' . date('Y-m-d H:i:s') . ')';
                    }

                    $this->imported['requests'] += $request->store();
                } else {
                    $booking = ResourceBooking::findOneByRange_id($current_date->id);
                    if (!$booking) {
                        $booking = new ResourceBooking();
                        $booking->range_id = $current_date->id;
                    }
                    $booking->resource_id = $resource_id;
                    $booking->begin = strtotime($item['start']);
                    $booking->end = strtotime($item['end']);
                    $booking->repeat_end = strtotime($item['end']);
                    if (StudipVersion::olderThan('5.3')) {
                        $booking->repeat_quantity = 0;
                    }
                    $booking->repetition_interval = '';

                    if ($booking->isNew() || $booking->isDirty()) {
                        $booking->internal_comment = 'Importiert durch Moses-Connector (' . date('Y-m-d H:i:s') . ')';
                    }

                    // TODO: Try catch due to overlap
                    try {
                        $this->imported['bookings'] += $booking->store();
                    } catch (Exception $e) {
                        $this->addError(sprintf(
                            _('Der Raum für den Termin %s konnte für Veranstaltung %s nicht gebucht werden.'),
                            $current_date->getFullname(),
                            sprintf(
                                '<a href="%s">%s</a>',
                                URLHelper::getLink('seminar_main.php', ['auswahl' => $date->course->id], true),
                                htmlReady($date->course->getFullname('number-name'))
                            )
                        ));
                    }
                }
            }
        } elseif (!empty($item['raumNames'])) {
            foreach ($item['raumNames'] as $index => $raum) {
                $current_date = $this->cloneDate($date, $index, $item);
                $current_date->raum = $raum;
                $current_date->store();
            }
        } else {
            $this->deleted['bookings'] += ResourceBooking::deleteByRange_id($date->id);
            $this->deleted['requests'] += ResourceRequest::deleteByTermin_id($date->id);
        }
    }

    private function updateStatusgroups(CourseDate $date, array $item)
    {
        if (!isset($item['mplBasisgruppeIds'])) {
            return;
        }

        $ids = $item['mplBasisgruppeIds'];
        if (!empty($this->filters['fachsemester'])) {
            $ids = $this->reduceGroupIds($ids, $this->filters['fachsemester']);
        }

        foreach ($ids as $basegroup_id) {
            if (!isset($this->storage[$date->range_id])) {
                $this->storage[$date->range_id] = [];
            }
            if (!isset($this->storage[$date->range_id][$basegroup_id])) {
                $group_id = self::createStatusgroupId($date, $basegroup_id);

                $statusgroup = Statusgruppen::import([
                    'statusgruppe_id' => $group_id,
                    'name'            => Models\ImporterBaseGroup::find([$this->semester_id, $basegroup_id])->name,
                    'range_id'        => $date->range_id,
                ]);
                $this->imported['statusgroups'] += $statusgroup->store();

                $this->storage[$date->range_id][$basegroup_id] = $statusgroup->id;

                $this->storeRelationForGroup($statusgroup, $basegroup_id);

            } else {
                $statusgroup = Statusgruppen::find($this->storage[$date->range_id][$basegroup_id]);
            }

            // Add date
            if (!$statusgroup->dates->findOneBy('id', $date->id)) {
                $statusgroup->dates[] = $date;
                $statusgroup->store();
            }
        }

        // Cleanup statusgroup relations to course date
        // TODO
    }

    private function storeRelation(SimpleORMap $object, array $item)
    {
        // Prepare conditions
        $conditions = [
            'semester_id = ?' => $this->semester_id,
        ];
        if (isset($item['mplBasisgruppeIds'])) {
            $conditions['group_id IN (?)'] = $item['mplBasisgruppeIds'];
        }

        // Store relation for each base group
        Models\ImporterBaseGroup::findEachBySQL(
            function (Models\ImporterBaseGroup $group) use ($object) {
                $relation = Models\ImporterBaseGroupRelation::import([
                    'semester_id' => $this->semester_id,
                    'group_id'    => $group->group_id,
                    'range_id'    => $object->id,
                    'range_type'  => Models\ImporterBaseGroupRelation::getRangeTypeForObject($object),
                ]);
                $relation->store();
            },
            implode(' AND ', array_keys($conditions)),
            array_values($conditions)
        );

        // If base groups were imported, cleanup all invalid relations
        if (count($this->storage['basegroup_ids']) === 0) {
            return;
        }

        $conditions = [
            'semester_id = ?' => $this->semester_id,
            'group_id NOT IN (?)' => $item['mplBasisgruppeIds'] ?? $this->storage['basegroup_ids'],
            'range_id = ?' => $object->id,
            'range_type = ?' => Models\ImporterBaseGroupRelation::getRangeTypeForObject($object),
        ];
        Models\ImporterBaseGroupRelation::deleteBySQL(
            implode(' AND ', array_keys($conditions)),
            array_values($conditions)
        );
    }

    private function storeRelationForGroup(SimpleORMap $object, int $basegroup_id)
    {
        $relation = Models\ImporterBaseGroupRelation::import([
            'semester_id' => $this->semester_id,
            'group_id'    => $basegroup_id,
            'range_id'    => $object->id,
            'range_type'  => Models\ImporterBaseGroupRelation::getRangeTypeForObject($object),
        ]);
        $relation->store();
    }

    private function cloneDate(CourseDate $date, int $index, array $item): CourseDate
    {
        if ($index === 0) {
            return $date;
        }

        // Create and store date id
        $date_id = md5("{$date->id}|{$index}");
        $this->storage['date_ids'][] = $date_id;

        // Create course date and store relation
        $new_date = CourseDate::import([
            'termin_id' => $date_id,
            'range_id'  => $date->range_id,
            'topic_id'  => null,
            'autor_id'  => '',
            'date'      => $date->date,
            'end_time'  => $date->end_time,
        ]);
        $this->imported['dates'] += $new_date->store();

        // Copy topics and teachers
        foreach ($date->topics as $topic) {
            if (!$date->topics->findOneBy('issue_id', $topic->id)) {
                $new_date->topics[] = $topic;
            }
        }
        foreach ($date->dozenten as $teacher) {
            if (!$new_date->dozenten->findOneBy('user_id', $teacher->id)) {
                $new_date->dozenten[] = $teacher;
            }
        }
        $new_date->store();

        $this->storeRelation($new_date, $item);

        // Update statusgroups with dummy group
        if (!isset($this->storage[$new_date->range_id])) {
            $this->storage[$new_date->range_id] = [];
        }
        $group_id = md5("statusgruppe-{$new_date->range_id}-dummygroup}");
        if (!isset($this->storage[$new_date->range_id][$group_id])) {

            $statusgroup = Statusgruppen::import([
                'statusgruppe_id' => $group_id,
                'name'            => 'Dummy Raumbuchung',
                'range_id'        => $new_date->range_id,
            ]);
            $this->imported['statusgroups'] += $statusgroup->store();

            $this->storage[$new_date->range_id][$group_id] = $statusgroup->id;
        } else {
            $statusgroup = Statusgruppen::find($this->storage[$new_date->range_id][$group_id]);
        }

        // Add date
        if (!$statusgroup->dates->findOneBy('id', $new_date->id)) {
            $statusgroup->dates[] = $new_date;
            $statusgroup->store();
        }

        return $new_date;
    }

    private function addError(string $error, string ...$variables): void
    {
        $this->errors[] = vsprintf($error, $variables);
    }

    private function resolveResourceId(string $entity_type, string $resource_id): ?string
    {
        if (Resource::exists($resource_id)) {
            return $resource_id;
        }

        $mapped = ExternalIdMapping::findInternalId($entity_type, $resource_id);
        if ($mapped && Resource::exists($mapped)) {
            return $mapped;
        }

        return null;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
