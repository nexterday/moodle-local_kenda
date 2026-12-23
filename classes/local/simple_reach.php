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

/**
 * Up to how many people get Simple view. Those who teach are counted as well, although they keep the full navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class simple_reach {
    /** @var string Accounts that are in use. */
    private const ACTIVE = 'u.deleted = 0 AND u.suspended = 0';

    /**
     * Counts the people who are in any course.
     *
     * @return int
     */
    public static function count_all(): int {
        global $DB;

        return $DB->count_records_sql('SELECT COUNT(DISTINCT u.id)
                                         FROM {user} u
                                         JOIN {user_enrolments} ue ON ue.userid = u.id
                                        WHERE ue.status = 0 AND ' . self::ACTIVE);
    }

    /**
     * Counts the people in some categories and cohorts.
     *
     * @param simple_rules $rules The categories and cohorts.
     * @return int
     */
    public static function count(simple_rules $rules): int {
        global $DB;

        $where = [];
        $params = [];
        if ($rules->cohorts) {
            [$sql, $params] = $DB->get_in_or_equal($rules->cohorts, SQL_PARAMS_NAMED, 'cohort');
            $where[] = "u.id IN (SELECT cm.userid FROM {cohort_members} cm WHERE cm.cohortid {$sql})";
        }
        $paths = [];
        foreach ($rules->categories as $index => $id) {
            // The category itself, and those below it.
            $paths[] = $DB->sql_like($DB->sql_concat('cc.path', "'/'"), ":path{$index}");
            $params["path{$index}"] = "%/{$id}/%";
        }
        if ($paths) {
            $where[] = 'u.id IN (SELECT ue.userid
                                   FROM {user_enrolments} ue
                                   JOIN {enrol} e ON e.id = ue.enrolid
                                   JOIN {course} c ON c.id = e.courseid
                                   JOIN {course_categories} cc ON cc.id = c.category
                                  WHERE ue.status = 0 AND (' . implode(' OR ', $paths) . '))';
        }
        if (!$where) {
            return 0;
        }
        $sql = 'SELECT COUNT(u.id) FROM {user} u WHERE ' . self::ACTIVE . ' AND (' . implode(' OR ', $where) . ')';
        return $DB->count_records_sql($sql, $params);
    }
}
