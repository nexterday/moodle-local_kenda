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
 * Finds attempts in quizzes with answers that a person has to grade.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quiz_source extends grading_source {
    #[\Override]
    protected function get_module(): string {
        return 'quiz';
    }

    #[\Override]
    protected function get_url(cm_info $cm): moodle_url {
        return new moodle_url('/mod/quiz/report.php', ['id' => $cm->id, 'mode' => 'grading']);
    }

    #[\Override]
    protected function count(string $where, array $params, ?array $groups): array {
        global $DB;

        // A finished attempt has no sum of marks as long as one of its questions still needs a grade.
        [$active, $activeparams] = $this->get_active_sql('qa.userid');
        [$ingroup, $groupparams] = $this->get_group_sql('qa.userid', $groups);
        $sql = "SELECT a.id, a.course, COUNT(qa.id) AS amount, MIN(qa.timefinish) AS oldest
                  FROM {quiz} a
                  JOIN {quiz_attempts} qa ON qa.quiz = a.id
                 WHERE {$where} AND qa.preview = 0 AND qa.state = 'finished' AND qa.sumgrades IS NULL
                       AND {$active} AND {$ingroup}
              GROUP BY a.id, a.course";
        return $DB->get_records_sql($sql, $params + $activeparams + $groupparams);
    }
}
