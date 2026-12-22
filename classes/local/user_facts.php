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

use cache;
use context_course;
use moodle_page;

/**
 * What the conditions of links need to know about the current person. Everything is only read when a link asks for it.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class user_facts {
    /**
     * Creates the facts.
     *
     * @param moodle_page $page The page that is shown.
     */
    public function __construct(
        /** @var moodle_page The page that is shown. */
        private readonly moodle_page $page,
    ) {
    }

    /**
     * Returns the roles that the person has anywhere on the site.
     *
     * In a course that the person looks at in another role, it is only that role.
     *
     * @return int[]
     */
    public function get_roles(): array {
        global $CFG, $USER;

        $courseid = $this->page->course->id;
        if (is_role_switched($courseid)) {
            return [(int) $USER->access['rsw'][context_course::instance($courseid)->path]];
        }
        return [...$this->get_stored('roles'), (int) $CFG->defaultuserroleid];
    }

    /**
     * Returns the cohorts of the person.
     *
     * @return int[]
     */
    public function get_cohorts(): array {
        return $this->get_stored('cohorts');
    }

    /**
     * Returns the value of a profile field.
     *
     * @param string $field Short name of a custom field, or one of visibility::USER_FIELDS.
     * @return string Empty if the person did not fill it in, or if the field does not exist.
     */
    public function get_field(string $field): string {
        global $USER;

        $value = in_array($field, visibility::USER_FIELDS, true) ? ($USER->$field ?? '') : ($USER->profile[$field] ?? '');
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Returns ids from the database, which are kept for a few minutes.
     *
     * @param string $name roles or cohorts.
     * @return int[]
     */
    private function get_stored(string $name): array {
        global $DB, $USER;

        $cache = cache::make('local_kenda', 'userfacts');
        $key = "{$name}_{$USER->id}";
        $ids = $cache->get($key);
        if (!is_array($ids)) {
            $sql = $name === 'roles'
                ? 'SELECT DISTINCT roleid FROM {role_assignments} WHERE userid = :userid'
                : 'SELECT cohortid FROM {cohort_members} WHERE userid = :userid';
            $ids = array_map('intval', $DB->get_fieldset_sql($sql, ['userid' => $USER->id]));
            $cache->set($key, $ids);
        }
        return $ids;
    }
}
