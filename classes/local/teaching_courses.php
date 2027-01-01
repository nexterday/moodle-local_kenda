<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_kenda\local;

use context_course;
use context_system;
use core\clock;
use core\di;
use core_course_category;
use required_capability_exception;
use stdClass;
use theme_kenda\local\course_list;

/**
 * The courses that count for the overview of a person who teaches.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class teaching_courses {
    /**
     * Returns the courses that the current person teaches, the last one that was visited first.
     *
     * @return stdClass[] By id, at most course_list::LIMIT.
     */
    public static function get(): array {
        global $DB;

        $courses = array_filter(
            (new course_list())->get(true),
            fn(stdClass $course) => has_capability('local/kenda:viewtelemetry', context_course::instance($course->id)),
        );
        $ids = array_slice(array_map(fn(stdClass $course) => (int) $course->id, $courses), 0, course_list::LIMIT);
        $records = $ids ? $DB->get_records_list('course', 'id', $ids) : [];
        return array_replace(array_intersect_key(array_flip($ids), $records), $records);
    }

    /**
     * Returns the courses that the current person teaches, and refuses people who have no right to see what waits anywhere.
     *
     * Somebody with the right for the site or a category, but without a course of their own, gets an empty list.
     *
     * @return stdClass[] By id, at most course_list::LIMIT.
     * @throws required_capability_exception
     */
    public static function require_any(): array {
        $courses = self::get();
        if (!$courses && !core_course_category::has_capability_on_any('local/kenda:viewtelemetry')) {
            throw new required_capability_exception(
                context_system::instance(),
                'local/kenda:viewtelemetry',
                'nopermissions',
                '',
            );
        }
        return $courses;
    }

    /**
     * Leaves out courses that are hidden, have not started or are over.
     *
     * @param stdClass[] $courses The courses by id.
     * @return stdClass[]
     */
    public static function get_running(array $courses): array {
        $now = di::get(clock::class)->time();
        return array_filter(
            $courses,
            fn(stdClass $course) => $course->visible && $course->startdate <= $now
                && (!$course->enddate || $course->enddate > $now),
        );
    }

    /**
     * Returns the groups that limit whom the current person may see.
     *
     * @param stdClass $course The course.
     * @param \cm_info|null $cm The activity, null for the course as a whole.
     * @return int[]|null Null if there is no limit. An empty list means nobody.
     */
    public static function get_groups(stdClass $course, ?\cm_info $cm = null): ?array {
        global $USER;

        $mode = $cm ? groups_get_activity_groupmode($cm, $course) : groups_get_course_groupmode($course);
        $context = $cm ? $cm->context : context_course::instance($course->id);
        if ((int) $mode !== SEPARATEGROUPS || has_capability('moodle/site:accessallgroups', $context)) {
            return null;
        }
        return array_map('intval', array_keys(groups_get_all_groups($course->id, $USER->id, $cm->groupingid ?? 0)));
    }
}
