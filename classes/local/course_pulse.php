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
use core\clock;
use core\di;
use stdClass;

/**
 * How a course is doing: who was there this week, whom to check on, and where people stopped.
 *
 * People are those whose completion is tracked in the course. Where the site hides the last access, it is not used.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_pulse {
    /** @var int Largest number of people that are kept for a course. */
    private const MAX_PEOPLE = 5;

    /** @var int The time now. */
    private readonly int $now;

    /** @var context_course The context of the course. */
    private readonly context_course $context;

    /**
     * Prepares the look at a course.
     *
     * @param stdClass $course The complete record of the course.
     */
    private function __construct(
        /** @var stdClass The course. */
        private readonly stdClass $course,
    ) {
        $this->now = di::get(clock::class)->time();
        $this->context = context_course::instance($course->id);
    }

    /**
     * Looks at courses. What was found is kept for half an hour.
     *
     * @param stdClass[] $courses Courses that the current person teaches, by id.
     * @return array[] By course: total, active (null if it is not shown), people and stopped.
     */
    public static function get(array $courses): array {
        global $USER;

        $cache = cache::make('local_kenda', 'pulse');
        $found = [];
        foreach ($courses as $id => $course) {
            // What a person may see depends on roles and groups, so everybody has an own copy.
            $pulse = new self($course);
            $key = "{$USER->id}_{$id}_{$pulse->get_rights()}";
            $data = $cache->get($key);
            if (!is_array($data)) {
                $data = $pulse->look();
                $cache->set($key, $data);
            }
            $found[$id] = $data;
        }
        return $found;
    }

    /**
     * Returns a short text that changes with what the current person may see. So nobody gets a copy from before.
     *
     * @return string
     */
    private function get_rights(): string {
        return md5(json_encode([
            teaching_courses::get_groups($this->course),
            $this->shows_access(),
            has_capability('moodle/site:viewfullnames', $this->context),
        ]));
    }

    /**
     * Collects everything about the course.
     *
     * @return array
     */
    private function look(): array {
        $groups = teaching_courses::get_groups($this->course);
        if ($groups === []) {
            return ['total' => 0, 'active' => null, 'people' => [], 'stopped' => []];
        }
        // These names of parameters are new on each call, so the list can be used more than once in a query.
        $people = function () use ($groups): array {
            [$sql, $params] = get_enrolled_sql($this->context, 'moodle/course:isincompletionreports', $groups ?? 0, true);
            return ["SELECT x.id FROM ({$sql}) x JOIN {user} xu ON xu.id = x.id AND xu.suspended = 0", $params];
        };
        $showaccess = $this->shows_access();
        return $this->count($people(), $showaccess) + [
            'people' => $this->find_people($people, $showaccess),
            'stopped' => (new stopped_steps($this->course, $this->now))->find($people),
        ];
    }

    /**
     * Tells whether the current person may know when others were last in the course.
     *
     * @return bool
     */
    private function shows_access(): bool {
        global $CFG;

        return !in_array('lastaccess', explode(',', $CFG->hiddenuserfields ?? ''), true)
            || has_capability('moodle/course:viewhiddenuserfields', $this->context);
    }

    /**
     * Counts all people, and those who were there in the last seven days.
     *
     * @param array $people Query for the people and its parameters.
     * @param bool $showaccess Whether the last access may be used.
     * @return array
     */
    private function count(array $people, bool $showaccess): array {
        global $DB;

        [$sql, $params] = $people;
        $record = $DB->get_record_sql(
            "SELECT COUNT(e.id) AS total, SUM(CASE WHEN la.timeaccess >= :week THEN 1 ELSE 0 END) AS active
               FROM ({$sql}) e
          LEFT JOIN {user_lastaccess} la ON la.userid = e.id AND la.courseid = :course",
            $params + ['week' => $this->now - WEEKSECS, 'course' => $this->course->id],
        );
        return ['total' => (int) $record->total, 'active' => $showaccess ? (int) $record->active : null];
    }

    /**
     * Finds the people who were not there for some time or who did not hand in several assignments.
     *
     * @param callable $people Returns the query for the people and its parameters.
     * @param bool $showaccess Whether the last access may be used.
     * @return array[] id, name, access (null if it does not matter, 0 for never) and missing.
     */
    private function find_people(callable $people, bool $showaccess): array {
        global $DB;

        $found = $showaccess ? $this->find_quiet($people()) : [];
        foreach ((new missing_work($this->course, $this->now))->find($people(), self::MAX_PEOPLE) as $id => $missing) {
            $found[$id] = ['missing' => $missing] + ($found[$id] ?? ['access' => null]);
        }
        $names = $DB->get_records_list('user', 'id', array_keys($found));
        $showfull = has_capability('moodle/site:viewfullnames', $this->context);
        $list = [];
        foreach (array_intersect_key($found, $names) as $id => $person) {
            $list[] = $person + ['id' => $id, 'name' => fullname($names[$id], $showfull)];
        }
        return self::sort_people($list);
    }

    /**
     * Sorts people: those with more than one reason first, then those who miss most, then those who were away longest.
     *
     * @param array[] $people The people.
     * @return array[] The first ones.
     */
    public static function sort_people(array $people): array {
        $rank = fn(array $person): array => [
            -((int) ($person['access'] !== null) + (int) ($person['missing'] > 0)),
            -$person['missing'],
            $person['access'] ?? PHP_INT_MAX,
            $person['id'],
        ];
        usort($people, fn(array $a, array $b) => $rank($a) <=> $rank($b));
        return array_slice($people, 0, self::MAX_PEOPLE);
    }

    /**
     * Finds the people who were not there for some time. Those who have just joined do not count.
     *
     * @param array $people Query for the people and its parameters.
     * @return array[] By person: access and missing.
     */
    private function find_quiet(array $people): array {
        global $DB;

        [$sql, $params] = $people;
        $before = $this->now - start_rules::get_number('quietdays') * DAYSECS;
        // A course that has just started has nobody who stays away.
        if ($this->course->startdate > $before) {
            return [];
        }
        $records = $DB->get_records_sql_menu(
            "SELECT e.id, COALESCE(la.timeaccess, 0) AS access
               FROM ({$sql}) e
          LEFT JOIN {user_lastaccess} la ON la.userid = e.id AND la.courseid = :course
              WHERE COALESCE(la.timeaccess, 0) < :before
                    AND EXISTS (SELECT 1
                                  FROM {user_enrolments} ue
                                  JOIN {enrol} en ON en.id = ue.enrolid
                                 WHERE en.courseid = :samecourse AND ue.userid = e.id
                                       AND ue.timecreated < :joined AND ue.timestart < :started)
           ORDER BY access, e.id",
            $params + [
                'course' => $this->course->id,
                'samecourse' => $this->course->id,
                'before' => $before,
                'joined' => $before,
                'started' => $before,
            ],
            0,
            self::MAX_PEOPLE,
        );
        return array_map(fn($access) => ['access' => (int) $access, 'missing' => 0], $records);
    }
}
