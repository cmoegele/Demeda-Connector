<?php
namespace MosesConnector;

use Config;
use Course;
use Exception;
use Lvgruppe;
use Modul;
use Modulteil;
use SimpleCollection;
use SimpleORMap;
use StgteilAbschnitt;
use StgteilabschnittModul;
use StgteilVersion;
use StudiengangTeil;

/**
 * @property string[] $institutes
 * @property string[] $organisational_units
 * @property string[] $rooms
 * @property string $subject_id
 * @property string $degree_id
 */
abstract class ConfiguredType extends Type
{
    protected ?array $institutes;
    protected ?array $organisational_units;
    protected ?array $rooms;
    protected ?array $requestable_rooms;
    protected ?string $subject_id;
    protected ?string $degree_id;

    protected array $path_items = [];

    public function __construct()
    {
        $this->institutes = Config::get()->getValue('MOSES_INSTITUTES');
        if (!$this->institutes) {
            throw new Exception('Institutes are not yet configured');
        }

        $this->organisational_units = Config::get()->getValue('MOSES_ORGANISATIONSEINHEITEN');
        if (!$this->organisational_units) {
            throw new Exception('Organisational units are not yet configured');
        }

        $this->rooms = Config::get()->getValue('MOSES_ROOMS');
        if (!$this->rooms) {
            throw new Exception('Rooms are not yet configured');
        }

        $this->requestable_rooms = Config::get()->getValue('MOSES_REQUESTABLE_ROOMS');
        if (!$this->requestable_rooms) {
            throw new Exception('Requestable rooms are not yet configured');
        }

        $this->subject_id = Config::get()->getValue('MOSES_SUBJECT_ID');
        if (!$this->subject_id) {
            throw new Exception('Subject is not yet configured');
        }

        $this->degree_id = Config::get()->getValue('MOSES_DEGREE_ID');
        if (!$this->degree_id) {
            throw new Exception('Subject is not yet configured');
        }
    }

    protected function forEachStudycoursePart(callable $callable): void
    {
        StudiengangTeil::findEachBySQL(
            function (StudiengangTeil $teil) use ($callable) {
                if (count($teil->versionen) > 1) {
                    throw new Exception('Invalid StudiengangTeil');
                }

                $this->add($teil);

                $callable($teil);

                $this->remove($teil);
            },
            'fach_id = ?',
            [$this->subject_id]
        );
    }

    protected function forEachStudyCoursePartVersion(callable $callable): void
    {
        $this->forEachStudyCoursePart(function (StudiengangTeil $teil) use ($callable) {
            /* @var StgteilVersion $version */
            $version = $teil->versionen->first();

            $this->add($version);

            $callable($version);

            $this->remove($version);

        });
    }

    protected function forEachModule(callable $callable): void
    {
        $this->forEachStudyCoursePartVersion(function (StgteilVersion $version) use ($callable) {
            $this->each($version->abschnitte, function (StgteilAbschnitt $abschnitt) use ($callable) {
                $this->each($abschnitt->modul_zuordnungen, function (StgteilabschnittModul $modul_zuordnung) use ($callable) {
                    if ($modul_zuordnung->modul->stat !== 'genehmigt') {
                        return;
                    }
                    $this->add($modul_zuordnung->modul);

                    $callable($modul_zuordnung->modul);

                    $this->remove($modul_zuordnung->modul);
                });
            });
        });
    }

    protected function forEachModulePart(callable $callable): void
    {
        $this->forEachModule(function (Modul $module) use ($callable) {
            $this->each($module->modulteile, $callable);
        });
    }

    protected function forEachCourseTopic(callable $callable): void
    {
        $this->forEachModulePart(function (Modulteil $modulteil) use ($callable) {
            $this->each($modulteil->lvgruppen, function (Lvgruppe $gruppe) use ($callable) {
                $this->each($gruppe->courses, function (Course $course) use ($callable) {
                    $this->each($course->topics, $callable);
                });
            });
        });
    }

    protected function each(SimpleCollection $collection, callable $callable): void
    {
        $collection->each(function ($item) use ($callable) {
            $this->add($item);
            $callable($item);
            $this->remove($item);
        });
    }

    /**
     * @template T of SimpleORMap
     * @param class-string<T> $class
     * @return T
     */
    protected function get(string $class): SimpleORMap
    {
        foreach ($this->path_items as $item) {
            if (get_class($item) === $class) {
                return $item;
            }
        }

        throw new Exception("No item of type {$class} stored");
    }

    protected function add(SimpleORMap $item): void
    {
        $this->path_items[] = $item;
    }

    protected function remove(SimpleORMap $item): void
    {
        $this->path_items = array_filter(
            $this->path_items,
            function (SimpleORMap $i) use ($item) {
                return $i !== $item;
            }
        );
    }
}
