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
use stdClass;

/**
 * Finds the steps of a course before which several people stopped.
 *
 * A person stopped if the last step was done more than a week ago, and the one that follows in the course is not done.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class stopped_steps {
    /** @var int Number of people from which on a step is worth a look. Smaller numbers would be about single people. */
    public const MINIMUM = 3;

    /** @var int Largest number of steps. */
    private const LIMIT = 3;

    /** @var int Largest number of records to look at in a course. */
    private const MAX_RECORDS = 2000;

    /**
     * Prepares the search.
     *
     * @param stdClass $course The course.
     * @param int $now The time now.
     */
    public function __construct(
        /** @var stdClass The course. */
        private readonly stdClass $course,
        /** @var int The time now. */
        private readonly int $now,
    ) {
    }

    /**
     * Tells whether an activity is open to everybody in the course.
     *
     * @param cm_info $cm The activity.
     * @return bool
     */
    public static function is_for_everybody(cm_info $cm): bool {
        return $cm->visible && !$cm->is_stealth() && !$cm->deletioninprogress
            && !$cm->availability && !$cm->get_section_info()->availability;
    }

    /**
     * Finds the steps.
     *
     * @param callable $people Returns the query for the people and its parameters.
     * @return int[] Number of people by activity, most first.
     */
    public function find(callable $people): array {
        global $CFG, $DB;

        require_once("{$CFG->libdir}/completionlib.php");
        if (empty($CFG->enablecompletion) || !$this->course->enablecompletion) {
            return [];
        }
        $steps = $this->get_steps();
        $waiting = [];
        foreach ($this->get_last_steps($people(), array_keys($steps)) as $userid => $cmid) {
            $next = $steps[$cmid];
            if ($next && self::is_for_everybody($next)) {
                $waiting[$next->id][$userid] = true;
            }
        }
        $waiting = array_filter($waiting, fn(array $users) => count($users) >= self::MINIMUM);
        if (!$waiting) {
            return [];
        }

        // Some have done the next step before.
        [$insql, $params] = $DB->get_in_or_equal(array_keys($waiting), SQL_PARAMS_NAMED);
        $sql = "SELECT id, coursemoduleid, userid
                  FROM {course_modules_completion}
                 WHERE coursemoduleid {$insql} AND completionstate IN (:complete, :pass)";
        $done = $DB->get_recordset_sql($sql, $params + self::get_done_params());
        foreach ($done as $record) {
            unset($waiting[$record->coursemoduleid][$record->userid]);
        }
        $done->close();
        $counts = array_filter(array_map('count', $waiting), fn(int $count) => $count >= self::MINIMUM);
        arsort($counts);
        return array_slice($counts, 0, self::LIMIT, true);
    }

    /**
     * Returns the steps in their order.
     *
     * @return array For the id of each activity with completion, the activity that follows, or null after the last one.
     */
    private function get_steps(): array {
        $modinfo = get_fast_modinfo($this->course);
        $cms = array_values(array_filter(
            array_merge(...array_map(
                fn(array $ids) => array_map($modinfo->get_cm(...), $ids),
                array_values($modinfo->get_sections()),
            )),
            fn(cm_info $cm) => $cm->completion != COMPLETION_TRACKING_NONE && $cm->visible && !$cm->deletioninprogress,
        ));
        $steps = [];
        foreach ($cms as $index => $cm) {
            $steps[(int) $cm->id] = $cms[$index + 1] ?? null;
        }
        return $steps;
    }

    /**
     * Finds the last step of the people who have not done any for a week.
     *
     * @param array $people Query for the people and its parameters.
     * @param int[] $order The activities in their order.
     * @return int[] The activity by person.
     */
    private function get_last_steps(array $people, array $order): array {
        global $DB;

        if (count($order) < 2) {
            return [];
        }
        [$sql, $params] = $people;
        $records = $DB->get_records_sql(
            "SELECT c.id, c.userid, c.coursemoduleid
               FROM {course_modules_completion} c
               JOIN {course_modules} cm ON cm.id = c.coursemoduleid AND cm.course = :course
               JOIN (SELECT lc.userid, MAX(lc.timemodified) AS lasttime
                       FROM {course_modules_completion} lc
                       JOIN {course_modules} lcm ON lcm.id = lc.coursemoduleid AND lcm.course = :samecourse
                       JOIN ({$sql}) e ON e.id = lc.userid
                      WHERE lc.completionstate IN (:lastcomplete, :lastpass)
                   GROUP BY lc.userid
                     HAVING MAX(lc.timemodified) < :before) l ON l.userid = c.userid AND l.lasttime = c.timemodified
              WHERE c.completionstate IN (:complete, :pass)
           ORDER BY c.id",
            $params + self::get_done_params() + self::get_done_params('last') + [
                'course' => $this->course->id,
                'samecourse' => $this->course->id,
                'before' => $this->now - WEEKSECS,
            ],
            0,
            self::MAX_RECORDS,
        );

        // Of several steps in the same second, the one that comes last in the course counts.
        $positions = array_flip($order);
        $last = [];
        foreach ($records as $record) {
            $position = $positions[$record->coursemoduleid] ?? -1;
            if ($position > ($last[$record->userid] ?? -1)) {
                $last[$record->userid] = $position;
            }
        }
        return array_map(fn(int $position) => $order[$position], $last);
    }

    /**
     * Returns the states of steps that are done.
     *
     * @param string $prefix Prefix for the names.
     * @return int[]
     */
    private static function get_done_params(string $prefix = ''): array {
        return ["{$prefix}complete" => COMPLETION_COMPLETE, "{$prefix}pass" => COMPLETION_COMPLETE_PASS];
    }
}
