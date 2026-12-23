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
use moodle_url;

/**
 * Finds submissions of assignments that wait for a grade, by the same rules as the assignment itself.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_source extends grading_source {
    /** @var string Joins the grade of a submission. */
    private const GRADE = 'LEFT JOIN {assign_grades} g ON g.assignment = s.assignment AND g.userid = s.userid
                                                       AND g.attemptnumber = s.attemptnumber';

    /** @var string Condition that a submission was handed in and not graded since. A scale without a choice has the grade -1. */
    private const WAITING = "s.latest = 1 AND s.status = 'submitted' AND s.timemodified IS NOT NULL
                             AND (g.id IS NULL OR g.grade IS NULL OR s.timemodified >= g.timemodified
                                  OR (a.grade < 0 AND g.grade = -1))";

    #[\Override]
    protected function get_module(): string {
        return 'assign';
    }

    #[\Override]
    protected function get_url(cm_info $cm): moodle_url {
        return new moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'grader']);
    }

    #[\Override]
    public function get_start_url(cm_info $cm, ?array $groups): moodle_url {
        global $DB;

        $url = $this->get_url($cm);
        $assign = $DB->get_record('assign', ['id' => $cm->instance], 'id, blindmarking, revealidentities, teamsubmission');
        // An address must not tell who the author of an anonymous submission is.
        if (($assign->blindmarking && !$assign->revealidentities) || $assign->teamsubmission) {
            return $url;
        }
        [$from, $params] = $this->get_people_sql('a.id = :instance', ['instance' => $cm->instance], $groups);
        $first = $DB->get_records_sql("SELECT s.id, s.userid {$from} ORDER BY s.timemodified, s.id", $params, 0, 1);
        if ($first) {
            $url->param('userid', reset($first)->userid);
        }
        return $url;
    }

    #[\Override]
    protected function count(string $where, array $params, ?array $groups): array {
        global $DB;

        $rows = [];
        foreach (['s' => $this->get_people_sql(...), 't' => $this->get_teams_sql(...)] as $table => $build) {
            [$from, $allparams] = $build($where, $params, $groups);
            $sql = "SELECT a.id, a.course, COUNT({$table}.id) AS amount, MIN({$table}.timemodified) AS oldest
                      {$from}
                  GROUP BY a.id, a.course";
            $rows += $DB->get_records_sql($sql, $allparams);
        }
        return $rows;
    }

    /**
     * Returns the submissions of single people.
     *
     * @param string $where Condition for the assignment.
     * @param array $params Parameters of the condition.
     * @param int[]|null $groups The groups that count, null for everybody.
     * @return array The part of the query from FROM on, and its parameters.
     */
    private function get_people_sql(string $where, array $params, ?array $groups): array {
        [$active, $activeparams] = $this->get_active_sql('s.userid');
        [$ingroup, $groupparams] = $this->get_group_sql('s.userid', $groups);
        $sql = 'FROM {assign} a JOIN {assign_submission} s ON s.assignment = a.id ' . self::GRADE . "
               WHERE a.teamsubmission = 0 AND {$where} AND " . self::WAITING . " AND {$active} AND {$ingroup}";
        return [$sql, $params + $activeparams + $groupparams];
    }

    /**
     * Returns the submissions of teams. Such a submission has no person, but the one who handed it in has one as well.
     *
     * @param string $where Condition for the assignment.
     * @param array $params Parameters of the condition.
     * @param int[]|null $groups The groups that count, null for everybody.
     * @return array The part of the query from FROM on, and its parameters.
     */
    private function get_teams_sql(string $where, array $params, ?array $groups): array {
        global $DB;

        [$active, $activeparams] = $this->get_active_sql('s.userid');
        [$insql, $groupparams] = $groups === null
            ? ['>= 0', []] : $DB->get_in_or_equal($groups, SQL_PARAMS_NAMED, 'group', true, -1);
        $member = 'SELECT 1 FROM {groups_members} gm JOIN {groups} gr ON gr.id = gm.groupid
                    WHERE gm.userid = s.userid AND gr.courseid = a.course';
        // People without a team hand in together as well, with the group 0.
        $sql = "FROM {assign} a JOIN {assign_submission} t ON t.assignment = a.id
               WHERE a.teamsubmission = 1 AND {$where} AND t.userid = 0 AND t.latest = 1 AND t.status = 'submitted'
                     AND t.groupid {$insql} AND EXISTS (
                         SELECT 1 FROM {assign_submission} s " . self::GRADE . "
                          WHERE s.assignment = a.id AND s.userid <> 0 AND " . self::WAITING . " AND {$active}
                                AND ((t.groupid <> 0 AND EXISTS ({$member} AND gr.id = t.groupid))
                                     OR (t.groupid = 0 AND NOT EXISTS ({$member}))))";
        return [$sql, $params + $activeparams + $groupparams];
    }
}
