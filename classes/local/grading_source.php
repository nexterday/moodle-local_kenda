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

use cm_info;
use core\clock;
use core\di;
use moodle_url;
use stdClass;

/**
 * Finds work of one kind of activity that waits for a grade.
 *
 * One query counts everything in all courses. Only activities in which the person sees some groups need another one.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class grading_source {
    /**
     * Returns the name of the activity module.
     *
     * @return string
     */
    abstract protected function get_module(): string;

    /**
     * Counts what waits.
     *
     * @param string $where Condition for the table of the activity, which has the alias a.
     * @param array $params Parameters of the condition.
     * @param int[]|null $groups The groups that count, null for everybody.
     * @return stdClass[] By activity: id, course, amount, oldest.
     */
    abstract protected function count(string $where, array $params, ?array $groups): array;

    /**
     * Returns the page for grading.
     *
     * @param cm_info $cm The activity.
     * @return moodle_url
     */
    abstract protected function get_url(cm_info $cm): moodle_url;

    /**
     * Returns the page to start with, which can be the one for the person who has waited longest.
     *
     * @param cm_info $cm The activity.
     * @param int[]|null $groups The groups that count, null for everybody.
     * @return moodle_url
     */
    public function get_start_url(cm_info $cm, ?array $groups): moodle_url {
        return $this->get_url($cm);
    }

    /**
     * Finds what waits for the current person.
     *
     * @param stdClass[] $courses The courses by id.
     * @return grading_item[]
     */
    public function collect(array $courses): array {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal(array_keys($courses), SQL_PARAMS_NAMED, 'course');
        $items = [];
        foreach ($this->count("a.course {$insql}", $params, null) as $row) {
            $course = $courses[$row->course];
            $cm = get_fast_modinfo($course)->instances[$this->get_module()][$row->id] ?? null;
            if (!$cm || !$this->can_grade($cm)) {
                continue;
            }
            $groups = teaching_courses::get_groups($course, $cm);
            if ($groups !== null) {
                $row = $groups ? $this->count('a.id = :instance', ['instance' => $row->id], $groups)[$row->id] ?? null : null;
            }
            if ($row) {
                $url = $this->get_url($cm);
                $items[] = new grading_item((int) $course->id, (int) $cm->id, (int) $row->amount, (int) $row->oldest, $url);
            }
        }
        return $items;
    }

    /**
     * Tells whether the current person may grade an activity.
     *
     * @param cm_info $cm The activity.
     * @return bool
     */
    public function can_grade(cm_info $cm): bool {
        return $cm->uservisible && !$cm->deletioninprogress && has_capability("mod/{$this->get_module()}:grade", $cm->context);
    }

    /**
     * Returns the condition that somebody is still active in the course.
     *
     * @param string $user The field with the id of the person.
     * @param string $prefix Prefix for parameters.
     * @return array The condition and its parameters.
     */
    protected function get_active_sql(string $user, string $prefix = 'active'): array {
        $now = di::get(clock::class)->time();
        $sql = "EXISTS (SELECT 1
                          FROM {user_enrolments} ue
                          JOIN {enrol} en ON en.id = ue.enrolid
                          JOIN {user} eu ON eu.id = ue.userid
                         WHERE ue.userid = {$user} AND en.courseid = a.course AND ue.status = 0 AND en.status = 0
                               AND eu.deleted = 0 AND eu.suspended = 0
                               AND ue.timestart <= :{$prefix}start AND (ue.timeend = 0 OR ue.timeend > :{$prefix}end))";
        return [$sql, ["{$prefix}start" => $now, "{$prefix}end" => $now]];
    }

    /**
     * Returns the condition that somebody is in one of some groups.
     *
     * @param string $user The field with the id of the person.
     * @param int[]|null $groups The groups, null for everybody.
     * @return array The condition and its parameters.
     */
    protected function get_group_sql(string $user, ?array $groups): array {
        global $DB;

        if ($groups === null) {
            return ['1 = 1', []];
        }
        [$insql, $params] = $DB->get_in_or_equal($groups, SQL_PARAMS_NAMED, 'group', true, 0);
        return ["EXISTS (SELECT 1 FROM {groups_members} gm WHERE gm.userid = {$user} AND gm.groupid {$insql})", $params];
    }
}
