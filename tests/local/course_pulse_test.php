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

use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;

/**
 * Tests for the look at how courses are doing.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(course_pulse::class)]
#[CoversClass(missing_work::class)]
#[CoversClass(stopped_steps::class)]
#[CoversClass(teaching_courses::class)]
final class course_pulse_test extends \advanced_testcase {
    /** @var int The time in these tests. */
    private const NOW = 1799805600;

    /** @var stdClass A course. */
    private stdClass $course;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(self::NOW);
        $this->course = $this->getDataGenerator()->create_course([
            'enablecompletion' => 1,
            'startdate' => self::NOW - 90 * DAYSECS,
        ]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
    }

    /**
     * Adds a student who has been in the course for some time.
     *
     * @param string $name First name.
     * @param int|null $days Days since the last visit, null for never.
     * @param int $joined Days since the enrolment.
     * @return stdClass
     */
    private function create_student(string $name, ?int $days = 0, int $joined = 60): stdClass {
        global $DB;

        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['firstname' => $name, 'lastname' => 'S']);
        $DB->set_field('user_enrolments', 'timecreated', self::NOW - $joined * DAYSECS, ['userid' => $user->id]);
        $DB->set_field('user_enrolments', 'timestart', 0, ['userid' => $user->id]);
        if ($days !== null) {
            $DB->insert_record('user_lastaccess', [
                'userid' => $user->id,
                'courseid' => $this->course->id,
                'timeaccess' => self::NOW - $days * DAYSECS,
            ]);
        }
        return $user;
    }

    /**
     * Looks at the course again.
     *
     * @return array
     */
    private function look(): array {
        \cache::make('local_kenda', 'pulse')->purge();
        return course_pulse::get(teaching_courses::get())[$this->course->id];
    }

    /**
     * People who stay away are in the list, those who were away longest first. New ones and teachers are not.
     */
    public function test_quiet_people(): void {
        $this->create_student('Active', 1);
        $this->create_student('Away', 12);
        $this->create_student('Never', null);
        $this->create_student('New', null, 3);

        $data = $this->look();
        $this->assertSame([4, 1], [$data['total'], $data['active']]);
        $this->assertSame(['Never S', 'Away S'], array_column($data['people'], 'name'));
        $this->assertSame([0, self::NOW - 12 * DAYSECS], array_column($data['people'], 'access'));
    }

    /**
     * If the site hides the last access, nobody learns about it here.
     */
    public function test_hidden_access(): void {
        $this->create_student('Away', 12);
        set_config('hiddenuserfields', 'lastaccess');
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'teacher'));
        $roleid = array_key_first(get_archetype_roles('teacher'));
        assign_capability('moodle/course:viewhiddenuserfields', CAP_PROHIBIT, $roleid, \context_system::instance()->id, true);

        $data = $this->look();
        $this->assertSame([1, null, []], [$data['total'], $data['active'], $data['people']]);
    }

    /**
     * With separate groups, people only see their groups, and nobody without a group.
     */
    public function test_groups(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $DB->set_field('course', 'groupmode', SEPARATEGROUPS, ['id' => $this->course->id]);
        rebuild_course_cache($this->course->id);
        [$inside] = [$this->create_student('Inside', 12), $this->create_student('Outside', 12)];
        $tutor = $generator->create_and_enrol($this->course, 'teacher');
        $group = $generator->create_group(['courseid' => $this->course->id]);
        $this->setUser($tutor);
        $this->assertSame([0, []], [$this->look()['total'], $this->look()['people']]);

        foreach ([$tutor, $inside] as $member) {
            $generator->create_group_member(['groupid' => $group->id, 'userid' => $member->id]);
        }
        $this->assertSame(['Inside S'], array_column($this->look()['people'], 'name'));
    }

    /**
     * People who did not hand in several assignments are in the list, if there is no good reason.
     */
    public function test_missing_work(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $assignments = array_map(fn(int $days) => $generator->create_module('assign', [
            'course' => $this->course->id,
            'duedate' => self::NOW - $days * DAYSECS,
            'assignsubmission_onlinetext_enabled' => 1,
        ]), [2, 5, 9]);
        // Not for everybody, too old, and not due yet.
        foreach ([['visible' => 0], ['duedate' => self::NOW - 50 * DAYSECS], ['duedate' => self::NOW + DAYSECS]] as $options) {
            $generator->create_module('assign', $options + [
                'course' => $this->course->id,
                'duedate' => self::NOW - DAYSECS,
                'assignsubmission_onlinetext_enabled' => 1,
            ]);
        }
        $names = ['Missing', 'Extended', 'Graded', 'Override', 'Done', 'Late'];
        $students = [];
        foreach ($names as $name) {
            $students[$name] = $this->create_student($name, 0, $name === 'Late' ? 3 : 60);
        }
        foreach (array_slice($assignments, 0, 2) as $assignment) {
            $DB->insert_record('assign_user_flags', [
                'assignment' => $assignment->id,
                'userid' => $students['Extended']->id,
                'extensionduedate' => self::NOW + DAYSECS,
            ]);
            $DB->insert_record('assign_grades', [
                'assignment' => $assignment->id,
                'userid' => $students['Graded']->id,
                'grade' => 50,
            ]);
            $DB->insert_record('assign_overrides', [
                'assignid' => $assignment->id,
                'userid' => $students['Override']->id,
                'duedate' => self::NOW + DAYSECS,
            ]);
            $DB->insert_record('assign_submission', [
                'assignment' => $assignment->id,
                'userid' => $students['Done']->id,
                'status' => 'submitted',
                'latest' => 1,
            ]);
        }

        $people = $this->look()['people'];
        $this->assertSame([['Missing S', 3, null]], array_map(
            fn(array $person) => [$person['name'], $person['missing'], $person['access']],
            $people,
        ));
    }

    /**
     * An assignment only counts if the person can grade it and see everybody in it. Anonymous ones never count.
     */
    public function test_missing_work_of_others(): void {
        $generator = $this->getDataGenerator();
        $create = fn(array $options) => $generator->create_module('assign', $options + [
            'course' => $this->course->id,
            'duedate' => self::NOW - 2 * DAYSECS,
            'assignsubmission_onlinetext_enabled' => 1,
        ]);
        $this->create_student('Missing');
        $this->setUser($generator->create_and_enrol($this->course, 'teacher'));
        $first = $create([]);
        $create(['blindmarking' => 1]);
        $create(['groupmode' => SEPARATEGROUPS]);
        $this->assertSame([], $this->look()['people']);

        $create([]);
        $this->assertSame([2], array_column($this->look()['people'], 'missing'));
        $roleid = array_key_first(get_archetype_roles('teacher'));
        assign_capability('mod/assign:grade', CAP_PROHIBIT, $roleid, \context_module::instance($first->cmid)->id, true);
        $this->assertSame([], $this->look()['people']);
    }

    /**
     * Whoever loses a permission or a group does not get the names from before.
     */
    public function test_cache_and_rights(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $away = $this->create_student('Away', 12);
        $this->create_student('Suspended', 12);
        $DB->set_field('user', 'suspended', 1, ['firstname' => 'Suspended']);
        $tutor = $generator->create_and_enrol($this->course, 'teacher');
        $group = $generator->create_group(['courseid' => $this->course->id]);
        $DB->set_field('course', 'groupmode', SEPARATEGROUPS, ['id' => $this->course->id]);
        rebuild_course_cache($this->course->id);
        foreach ([$tutor, $away] as $member) {
            $generator->create_group_member(['groupid' => $group->id, 'userid' => $member->id]);
        }
        $this->setUser($tutor);
        $get = fn(): array => array_column(course_pulse::get(teaching_courses::get())[$this->course->id]['people'], 'name');
        $this->assertSame(['Away S'], $get());

        groups_remove_member($group->id, $tutor->id);
        $this->assertSame([], $get());
        groups_add_member($group->id, $tutor->id);
        $this->assertSame(['Away S'], $get());

        $this->setUser($generator->create_and_enrol($this->course, 'editingteacher'));
        $this->assertSame(['Away S'], $get());
    }

    /**
     * People with two reasons come first.
     */
    public function test_order(): void {
        $person = fn(int $id, ?int $access, int $missing) => ['id' => $id, 'access' => $access, 'missing' => $missing];
        $sorted = course_pulse::sort_people([$person(1, 50, 0), $person(2, null, 3), $person(3, 90, 2), $person(4, 0, 0)]);
        $this->assertSame([3, 2, 4, 1], array_column($sorted, 'id'));
    }

    /**
     * A step is in the list if at least three people stopped before it a week ago.
     */
    public function test_stopped_steps(): void {
        global $DB;

        [$first, $second, $third] = array_map(fn() => (int) $this->getDataGenerator()->create_module('page', [
            'course' => $this->course->id,
            'completion' => COMPLETION_TRACKING_MANUAL,
        ])->cmid, range(1, 3));
        $complete = fn(stdClass $user, int $cmid, int $days) => $DB->insert_record('course_modules_completion', [
            'coursemoduleid' => $cmid,
            'userid' => $user->id,
            'completionstate' => COMPLETION_COMPLETE,
            'timemodified' => self::NOW - $days * DAYSECS,
        ]);
        $students = array_map(fn(int $number) => $this->create_student("S{$number}"), range(1, 5));
        $complete($students[0], $first, 20);
        $complete($students[1], $first, 10);
        // This one still works, and this one did the next step before.
        $complete($students[2], $first, 2);
        $complete($students[3], $first, 10);
        $complete($students[3], $second, 15);
        $this->assertSame([], $this->look()['stopped']);

        $complete($students[4], $first, 9);
        $DB->set_field('course_modules_completion', 'timemodified', self::NOW - 8 * DAYSECS, ['userid' => $students[2]->id]);
        $this->assertSame([$second => 4], $this->look()['stopped']);

        // The Studio can change both numbers.
        set_config('stoppedpeople', '5', 'local_kenda');
        $this->assertSame([], $this->look()['stopped']);
        set_config('stoppedpeople', '3', 'local_kenda');
        set_config('stoppeddays', '14', 'local_kenda');
        $this->assertSame([], $this->look()['stopped']);
        set_config('stoppeddays', '7', 'local_kenda');

        // A step that is not open to everybody says nothing about people.
        $DB->set_field('course_modules', 'availability', '{"op":"&","c":[],"showc":[]}', ['id' => $second]);
        rebuild_course_cache($this->course->id);
        $this->assertSame([], $this->look()['stopped']);
        $this->assertGreaterThan($second, $third);
    }

    /**
     * Only courses that are running count, and what was found is kept for each person.
     */
    public function test_courses_and_cache(): void {
        $course = fn(array $values): stdClass => (object) ($values + ['visible' => 1, 'startdate' => 0, 'enddate' => 0]);
        $courses = [
            1 => $course([]),
            2 => $course(['visible' => 0]),
            3 => $course(['startdate' => self::NOW + 1]),
            4 => $course(['enddate' => self::NOW - 1]),
            5 => $course(['enddate' => self::NOW + 1]),
        ];
        $this->assertSame([1, 5], array_keys(teaching_courses::get_running($courses)));

        $this->assertSame(0, $this->look()['total']);
        $this->create_student('New');
        $this->assertSame(0, course_pulse::get(teaching_courses::get())[$this->course->id]['total']);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $this->assertSame(1, course_pulse::get(teaching_courses::get())[$this->course->id]['total']);
    }
}
