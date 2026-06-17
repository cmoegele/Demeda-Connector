<?php
namespace MosesConnector\RoomDisplay;

use Course;
use DateTime;
use ResourceBooking;
use Room;
use User;

/**
 * Detaildaten für die Raumaushang-Detailansicht (Modal).
 */
final class EventDetailBuilder
{
    public static function eventKey(ResourceBooking $booking, DateTime $begin): string
    {
        return $booking->id . '~' . $begin->getTimestamp();
    }

    /**
     * @return array<string, mixed>
     */
    public static function build(
        Room $room,
        ResourceBooking $booking,
        DateTime $begin,
        DateTime $end,
        string $title
    ): array {
        $building = $room->building ? $room->building->name : '';
        $location = trim($room->name . ($building !== '' ? ', ' . $building : ''));

        return [
            'key'        => self::eventKey($booking, $begin),
            'title'      => $title,
            'begin'      => $begin->format('d.m.Y H:i'),
            'end'        => $end->format('d.m.Y H:i'),
            'time_range' => sprintf(
                _('%1$s bis %2$s'),
                $begin->format('d.m.Y H:i'),
                $end->format('d.m.Y H:i')
            ),
            'room'       => $room->name,
            'building'   => $building,
            'location'   => $location,
            'lecturers'  => self::lecturers($booking),
            'units'      => self::teachingUnits($booking),
            'modules'    => self::studyModules($booking),
            'type'       => (int) $booking->booking_type,
        ];
    }

    /**
     * @return string[]
     */
    private static function lecturers(ResourceBooking $booking): array
    {
        $names = [];

        if ($booking->getAssignedUserType() === 'course') {
            $course = $booking->assigned_course_date->course ?? null;
            if ($course instanceof Course) {
                foreach ($course->getMembersWithStatus('dozent', true) as $member) {
                    $names[] = $member->getFullName();
                }
            }
        } elseif ($booking->getAssignedUserType() === 'user' && $booking->assigned_user instanceof User) {
            $names[] = $booking->assigned_user->getFullName();
        }

        if (!$names && $booking->booking_user instanceof User) {
            $names[] = $booking->booking_user->getFullName();
        }

        return array_values(array_unique(array_filter($names)));
    }

    /**
     * @return string[]
     */
    private static function teachingUnits(ResourceBooking $booking): array
    {
        if ($booking->getAssignedUserType() !== 'course') {
            return [];
        }

        $course = $booking->assigned_course_date->course ?? null;
        if (!$course instanceof Course) {
            return [];
        }

        $units = [];
        if ($course->home_institut) {
            $units[] = $course->home_institut->getFullName();
        }

        return array_values(array_filter($units));
    }

    /**
     * @return string[]
     */
    private static function studyModules(ResourceBooking $booking): array
    {
        if ($booking->getAssignedUserType() !== 'course') {
            return [];
        }

        $course = $booking->assigned_course_date->course ?? null;
        if (!$course instanceof Course) {
            return [];
        }

        $modules = [];
        if (class_exists(Course::class) && method_exists(Course::class, 'getMVVModulesForCourseId')) {
            foreach (Course::getMVVModulesForCourseId($course->id) as $module) {
                $label = trim(($module->code ?? '') . ' ' . ($module->name ?? ''));
                if ($label !== '') {
                    $modules[] = $label;
                }
            }
        }

        if (!$modules && trim((string) $course->veranstaltungsnummer) !== '') {
            $modules[] = trim($course->veranstaltungsnummer . ' ' . $course->name);
        }

        return array_values(array_unique(array_filter($modules)));
    }
}
