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
 * Finds the people who did not hand in several assignments that were due in the last weeks.
 *
 * Assignments that are not for everybody, that need no submission, that are anonymous or that teams hand in do not
 * count. Extensions, other dates for a person or a group, and grades without a submission are respected.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class missing_work {
    /** @var int How far back to look. */
    private const PERIOD = 4 * WEEKSECS;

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
     * Finds the people.
     *
     * @param array $people Query for the people and its parameters.
     * @param int $limit Largest number of people.
     * @return int[] Number of assignments by person, most first.
     */
    public function find(array $people, int $limit): array {
        global $DB;

        $minimum = start_rules::get_number('missing');
        $assignments = $this->get_assignments();
        if (count($assignments) < $minimum) {
            return [];
        }
        [$sql, $params] = $people;
        [$insql, $inparams] = $DB->get_in_or_equal($assignments, SQL_PARAMS_NAMED, 'assign');
        $records = $DB->get_records_sql_menu(
            "SELECT e.id, COUNT(a.id) AS missing
               FROM ({$sql}) e
               JOIN {assign} a ON a.id {$insql}
              WHERE NOT EXISTS (SELECT 1
                                  FROM {assign_submission} s
                                 WHERE s.assignment = a.id AND s.userid = e.id AND s.latest = 1 AND s.status = 'submitted')
                    AND NOT EXISTS (SELECT 1
                                      FROM {assign_grades} g
                                     WHERE g.assignment = a.id AND g.userid = e.id AND g.grade >= 0)
                    AND NOT EXISTS (SELECT 1
                                      FROM {assign_user_flags} f
                                     WHERE f.assignment = a.id AND f.userid = e.id AND f.extensionduedate > :extension)
                    AND NOT EXISTS (SELECT 1
                                      FROM {assign_overrides} o
                                 LEFT JOIN {groups_members} gm ON gm.groupid = o.groupid
                                     WHERE o.assignid = a.id AND (o.userid = e.id OR gm.userid = e.id)
                                           AND (o.duedate = 0 OR o.duedate > :override))
                    AND EXISTS (SELECT 1
                                  FROM {user_enrolments} ue
                                  JOIN {enrol} en ON en.id = ue.enrolid
                                 WHERE en.courseid = a.course AND ue.userid = e.id
                                       AND ue.timecreated < a.duedate AND ue.timestart < a.duedate)
           GROUP BY e.id
             HAVING COUNT(a.id) >= :minimum
           ORDER BY missing DESC, e.id",
            $params + $inparams + ['extension' => $this->now, 'override' => $this->now, 'minimum' => $minimum],
            0,
            $limit,
        );
        return array_map('intval', $records);
    }

    /**
     * Returns the assignments that everybody should have handed in by now.
     *
     * @return int[]
     */
    private function get_assignments(): array {
        global $DB;

        $ids = $DB->get_fieldset_select(
            'assign',
            'id',
            'course = :course AND duedate > :from AND duedate < :now AND nosubmissions = 0 AND teamsubmission = 0
                AND (blindmarking = 0 OR revealidentities = 1)',
            ['course' => $this->course->id, 'from' => $this->now - self::PERIOD, 'now' => $this->now],
        );
        $cms = $ids ? get_fast_modinfo($this->course)->get_instances_of('assign') : [];
        $groups = teaching_courses::get_groups($this->course);
        return array_values(array_filter(
            $ids,
            fn($id) => isset($cms[$id]) && stopped_steps::is_for_everybody($cms[$id]) && $this->shows_people($cms[$id], $groups),
        ));
    }

    /**
     * Tells whether the current person may see in an assignment what the people of the course did.
     *
     * @param cm_info $cm The assignment.
     * @param int[]|null $groups The groups that the person sees in the course, null for everybody.
     * @return bool
     */
    private function shows_people(cm_info $cm, ?array $groups): bool {
        if (!has_capability('mod/assign:grade', $cm->context)) {
            return false;
        }
        $own = teaching_courses::get_groups($this->course, $cm);
        return $own === null || ($groups !== null && !array_diff($groups, $own));
    }
}
