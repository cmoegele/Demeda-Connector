<?php
namespace MosesConnector;

use Config;
use MosesConnector\Moses\Building;
use MosesConnector\Moses\DateAllocation;
use MosesConnector\Moses\Room;
use MosesConnector\Moses\Semester;
use MosesConnector\Moses\SubjectSemesterClassification;
use SimpleCollection;
use StudipArrayObject;
use Traversable;
use URLHelper;

final class MosesAPI
{
    private const DEFAULT_PAGESIZE = 256;

    private static ?MosesAPI $instance = null;

    public static function getInstance(): MosesAPI
    {
        if (self::$instance === null) {
            self::$instance = self::create(
                Config::get()->getValue('MOSES_API_URL'),
                Config::get()->getValue('MOSES_API_TOKEN'),
            );
        }

        return self::$instance;
    }

    public static function create(string $url, string $token): MosesAPI
    {
        return new self($url, $token);
    }

    private string $url;
    private string $token;
    private ?array $last_response = null;

    private function __construct(string $url, string $token)
    {
        $this->url = rtrim($url, '/') . '/';
        $this->token = $token;
    }

    public function getLastResponse(): ?array
    {
        return $this->last_response;
    }

    public function fetchBaseGroups(
        string $version_id = null,
        int $fach_semester = null,
        array $parameters = []
    ): SimpleCollection {
        $valid_parameters = [
            'semesterId',
            'semesterEid',
            'pageNumber',
            'pageSize',
            'idlist',
            'editlist',
        ];

        return $this->fetchAsCollection(
            $this->chunk('mplbasisgruppe', $version_id, $fach_semester),
            $this->validateParameters($parameters, $valid_parameters),
            true
        );
    }

    /**
     * @return Traversable|DateAllocation[]
     */
    public function fetchDateAllocations(array $parameters = []): Traversable
    {
        $parameters['fillBuchungList'] = 'true';

        $valid_parameters = [
            'fillBuchungList',
            'semesterId',
            'pageNumber',
            'pageSize',
            'idlist',
            'eidlist',
            'name',
        ];

        yield from $this->fetch(
            $this->chunk('mplterminanmeldung'),
            $this->validateParameters($parameters, $valid_parameters),
            null,
            function (array $row) {
                return DateAllocation::createFromArray($row);
            }
        );
    }

//    public function fetchDateAllocation(int $id): ?DateAllocation
//    {
//        return $this->fetch(
//            $this->chunk('mplterminanmeldung', $id)
//        )->map(function (StudipArrayObject $row) {
//            return DateAllocation::createFromArray($row->getArrayCopy());
//        })[0] ?? null;
//    }

    /**
     * @return SubjectSemesterClassification[]
     */
    public function fetchFachsemesterEinstufungen(
        array $parameters = []
    ): array {
        $valid_parameters = [
            'semesterId',
            'pageNumber',
            'pageSize',
            'idlist',
            'editlist',
            'name',
        ];

        return $this->fetchAsCollection(
            $this->chunk('mplfachsemestereinstufung'),
            $this->validateParameters($parameters, $valid_parameters)
        )->map(function (StudipArrayObject $row) {
            return SubjectSemesterClassification::createFromArray($row->getArrayCopy());
        });
    }

    /**
     * @return SubjectSemesterClassification[]
     */
    public function fetchFachsemesterEinstufungenByStudiumId(
        int $id,
        array $parameters = []
    ): array {
        $valid_parameters = [
            'semesterId',
            'pageNumber',
            'pageSize',
            'idlist',
            'editlist',
            'name',
        ];

        return $this->fetchAsCollection(
            $this->chunk('mplfachsemestereinstufung', 'mplstudium', $id),
            $this->validateParameters($parameters, $valid_parameters)
        )->map(function (StudipArrayObject $row) {
            return SubjectSemesterClassification::createFromArray($row->getArrayCopy());
        });
    }

    /**
     * @return SubjectSemesterClassification[]
     */
    public function fetchFachsemesterEinstufungenByStudipId(
        string $id,
        array $parameters = []
    ): array {
        $valid_parameters = [
            'semesterId',
            'pageNumber',
            'pageSize',
            'idlist',
            'editlist',
            'name',
        ];

        return $this->fetchAsCollection(
            $this->chunk('mplfachsemestereinstufung', 'eid', $id),
            $this->validateParameters($parameters, $valid_parameters)
        )->map(function (StudipArrayObject $row) {
            return SubjectSemesterClassification::createFromArray($row->getArrayCopy());
        });
    }

    public function fetchFachsemesterEinstufungById(int $id): ?SubjectSemesterClassification
    {
        return $this->fetchAsCollection(
            $this->chunk('mplfachsemestereinstufung', $id),
        )->map(function (StudipArrayObject $row) {
            return SubjectSemesterClassification::createFromArray($row->getArrayCopy());
        })[0] ?? null;
    }

    /**
     * @return Traversable|Building[]
     */
    public function fetchBuildings(array $parameters = []): Traversable
    {
        $valid_parameters = [
            'pageNumber',
            'pageSize',
            'idlist',
            'editlist',
            'name',
        ];

        yield from $this->fetch(
            $this->chunk('gebaeude'),
            $this->validateParameters($parameters, $valid_parameters),
            null,
            function (array $row) {
                return Building::createFromArray($row);
            }
        );
    }

    /**
     * @return Traversable|Room[]
     */
    public function fetchRooms(array $parameters = []): Traversable
    {
        $valid_parameters = [
            'pageNumber',
            'pageSize',
            'idlist',
            'editlist',
            'name',
            'gebaeudeId',
        ];

        yield from $this->fetch(
            $this->chunk('raum'),
            $this->validateParameters($parameters, $valid_parameters),
            null,
            function (array $row) {
                return Room::createFromArray($row);
            }
        );
    }

    public function fetchScheduleByStudipSemesterId(string $semester_id): SimpleCollection
    {
        $valid_parameters = ['semesterEid'];

        return $this->fetchAsCollection(
            $this->chunk('mplstundenplan'),
            $this->validateParameters(['semesterEid' => $semester_id], $valid_parameters)
        );
    }

    public function fetchScheduleForBasegroup(int $base_group_id, array $parameters = []): SimpleCollection
    {
        $valid_parameters = ['semesterEid'];

        return $this->fetchAsCollection(
            $this->chunk('mplstundenplan', 'basisgruppe', $base_group_id),
            $this->validateParameters($parameters, $valid_parameters)
        );
    }

    public function fetchScheduleForGroup(int $group_id, array $parameters = []): SimpleCollection
    {
        $valid_parameters = ['semesterEid'];

        return $this->fetchAsCollection(
            $this->chunk('mplstundenplan', 'gruppe', $group_id),
            $this->validateParameters($parameters, $valid_parameters)
        );
    }

    public function fetchSemesters(array $parameters = []): array
    {
        $valid_parameters = [
            'pageNumber',
            'pageSize',
            'idlist',
            'editlist',
            'name',
        ];

        return $this->fetchAsCollection(
            $this->chunk('semester'),
            $this->validateParameters($parameters, $valid_parameters)
        )->map(function (StudipArrayObject $semester) {
            return Semester::createFromArray($semester->getArrayCopy());
        });
    }

    public function fetchSemesterById(int $semester_id): ?Semester
    {
        return $this->fetchAsCollection(
            $this->chunk('semester', $semester_id)
        )->map(function (StudipArrayObject $semester) {
            return Semester::createFromArray($semester->getArrayCopy());
        })[0] ?? null;
    }

    public function fetchSemesterByStudipId(string $semester_id): ?Semester
    {
        return $this->fetchAsCollection(
            $this->chunk('semester', 'eid', $semester_id)
        )->map(function (StudipArrayObject $semester) {
            return Semester::createFromArray($semester->getArrayCopy());
        })[0] ?? null;
    }

    /**
     * @param string[] $chunks
     */
    private function fetchAsCollection(
        array $chunks,
        array $parameters = [],
        ?bool $recurse = false,
        callable $modifier = null
    ): SimpleCollection {
        return SimpleCollection::createFromArray(
            iterator_to_array($this->fetch($chunks, $parameters, $recurse, $modifier), false)
        );
    }

    private function fetch(
        array $chunks,
        array $parameters = [],
        ?bool $recurse = false,
        callable $modifier = null
    ): Traversable {
        if (func_num_args() < 3 || $recurse === null) {
            $recurse = !isset($parameters['pageNumber']);
        }

        if ($modifier === null) {
            $modifier = function ($input) {
                return $input;
            };
        }

        $path = implode('/', $chunks);

        $url = URLHelper::getURL(
            $this->url . ltrim($path, '/'),
            $parameters,
            true
        );

        $json = file_get_contents(
            $url,
            false,
            stream_context_create([
                'http' => [
                    'ignore_errors' => true,
                    'header' => [
                        'Authorization: ' . ApiAuth::mosesAuthorizationHeader($this->token),
                    ]
                ]
            ])
        );

        $array = json_decode($json, true);

        $this->last_response = $array;

        if (isset($array['data'])) {
            foreach ($array['data'] as $row) {
                yield $modifier($row);
            }

            if (
                $recurse
                && isset($array['pageNumber'], $array['totalPages'])
                && $array['pageNumber'] < $array['totalPages']
            ) {
                for ($i = $array['pageNumber'] + 1; $i <= $array['totalPages']; $i += 1) {
                    yield from $this->fetch(
                        $chunks,
                        array_merge(
                            $parameters,
                            ['pageNumber' => $i]
                        ),
                        false,
                        $modifier
                    );
                }
            }
        } else {
            yield from $modifier($array);
        }
    }

    private function chunk(string $initial, ...$chunks): array
    {
        $result = [$initial];
        foreach ($chunks as $chunk) {
            if ($chunk === null) {
                break;
            }

            $result[] = $chunk;
        }

        return $result;
    }

    private function validateParameters(array $parameters, array $valid): array
    {
        foreach ($parameters as $index => $value) {
            if (!in_array($index, $valid)) {
                unset($parameters[$index]);
            }
        }

        if (in_array('pageSize', $valid) && !isset($parameters['pageSize'])) {
            $parameters['pageSize'] = self::DEFAULT_PAGESIZE;
        }

        return $parameters;
    }
}
