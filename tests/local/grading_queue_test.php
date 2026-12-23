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

use local_kenda\hook\collect_grading;
use local_kenda\observer;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;

/**
 * Tests for the list of what waits for a grade.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(grading_queue::class)]
#[CoversClass(grading_item::class)]
#[CoversClass(grading_source::class)]
#[CoversClass(assign_source::class)]
#[CoversClass(quiz_source::class)]
#[CoversClass(teaching_courses::class)]
#[CoversClass(collect_grading::class)]
#[CoversClass(observer::class)]
final class grading_queue_test extends \advanced_testcase {
    /** @var stdClass A course. */
    private stdClass $course;

    /** @var stdClass Somebody who teaches it. */
    private stdClass $teacher;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
    }

    /**
     * Creates an assignment.
     *
     * @param array $options More settings.
     * @return stdClass
     */
    private function create_assignment(array $options = []): stdClass {
        return $this->getDataGenerator()->create_module('assign', $options + [
            'course' => $this->course->id,
            'assignsubmission_onlinetext_enabled' => 1,
            'submissiondrafts' => 0,
        ]);
    }

    /**
     * Hands something in.
     *
     * @param stdClass $assignment The assignment.
     * @param stdClass $student The student.
     * @param int $time When it was, 0 for a minute ago.
     */
    private function submit(stdClass $assignment, stdClass $student, int $time = 0): void {
        global $DB;

        $this->setUser($student);
        $this->getDataGenerator()->get_plugin_generator('mod_assign')->create_submission([
            'userid' => $student->id,
            'cmid' => $assignment->cmid,
            'onlinetext' => 'Text',
        ]);
        // A grade in the same second as the submission would not count. A team changes the rows of all its members.
        $now = time();
        $select = 'assignment = ? AND timemodified > ?';
        $DB->set_field_select('assign_submission', 'timemodified', $time ?: $now - MINSECS, $select, [
            $assignment->id,
            $now - MINSECS / 2,
        ]);
    }

    /**
     * Grades a submission.
     *
     * @param stdClass $assignment The assignment.
     * @param stdClass $student The student.
     */
    private function grade(stdClass $assignment, stdClass $student): void {
        global $CFG;

        require_once("{$CFG->dirroot}/mod/assign/locallib.php");
        $cm = get_coursemodule_from_instance('assign', $assignment->id);
        $assign = new \assign(\context_module::instance($cm->id), $cm, $this->course);
        $assign->save_grade($student->id, (object) [
            'grade' => 50,
            'attemptnumber' => -1,
            'addattempt' => 0,
            'workflowstate' => '',
            'applytoall' => 1,
        ]);
    }

    /**
     * Returns the number of pieces of work by activity.
     *
     * @param stdClass|null $user Who looks, null for the teacher.
     * @param bool $fresh Whether to look again.
     * @return int[]
     */
    private function get_amounts(?stdClass $user = null, bool $fresh = true): array {
        $this->setUser($user ?? $this->teacher);
        $items = (new grading_queue(teaching_courses::get()))->get_items($fresh);
        return array_combine(array_column($items, 'cmid'), array_column($items, 'amount'));
    }

    /**
     * What was handed in counts until it is graded, and again after a change. What has waited longest comes first.
     */
    public function test_assignments(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        [$new, $old, $empty] = [$this->create_assignment(), $this->create_assignment(), $this->create_assignment()];
        [$anna, $ben] = [$generator->create_and_enrol($this->course), $generator->create_and_enrol($this->course)];
        $this->submit($new, $anna, time() - DAYSECS);
        $this->submit($old, $anna, time() - 2 * DAYSECS);
        $this->submit($old, $ben, time() - 5 * DAYSECS);
        $this->assertSame([$old->cmid => 2, $new->cmid => 1], $this->get_amounts());

        $this->grade($old, $ben);
        $this->grade($new, $anna);
        $this->assertSame([$old->cmid => 1], $this->get_amounts());
        $this->submit($new, $anna, time() + 5);
        $this->assertArrayHasKey($new->cmid, $this->get_amounts());

        // People who have left do not count.
        $DB->set_field('user_enrolments', 'status', ENROL_USER_SUSPENDED, ['userid' => $anna->id]);
        $this->assertSame([], $this->get_amounts());
        $this->assertArrayNotHasKey($empty->cmid, $this->get_amounts());
    }

    /**
     * Grading starts with the person who has waited longest. The address does not give away anonymous authors.
     */
    public function test_start(): void {
        $generator = $this->getDataGenerator();
        [$plain, $blind] = [$this->create_assignment(), $this->create_assignment(['blindmarking' => 1])];
        [$anna, $ben] = [$generator->create_and_enrol($this->course), $generator->create_and_enrol($this->course)];
        $this->submit($plain, $anna, time() - DAYSECS);
        $this->submit($plain, $ben, time() - 2 * DAYSECS);
        $this->submit($blind, $ben, time() - HOURSECS);

        $this->setUser($this->teacher);
        $queue = new grading_queue(teaching_courses::get());
        $url = $queue->get_start_url();
        $this->assertSame([(string) $plain->cmid, 'grader', $ben->id], [
            (string) $url->get_param('id'), $url->get_param('action'), $url->get_param('userid'),
        ]);
        $this->assertNull($queue->get_start_url($blind->cmid)->get_param('userid'));
        $this->assertNull($queue->get_start_url($plain->cmid + 1000));
    }

    /**
     * Work of a team counts once.
     */
    public function test_teams(): void {
        $generator = $this->getDataGenerator();
        $assignment = $this->create_assignment(['teamsubmission' => 1]);
        $group = $generator->create_group(['courseid' => $this->course->id]);
        $members = [];
        foreach ([$group->id, $group->id, 0, 0] as $groupid) {
            $members[] = $member = $generator->create_and_enrol($this->course);
            if ($groupid) {
                $generator->create_group_member(['groupid' => $groupid, 'userid' => $member->id]);
            }
        }
        $this->submit($assignment, $members[0]);
        $this->submit($assignment, $members[1]);
        $this->assertSame([$assignment->cmid => 1], $this->get_amounts());
        $this->submit($assignment, $members[2]);
        $this->assertSame([$assignment->cmid => 2], $this->get_amounts());

        $this->grade($assignment, $members[0]);
        $this->assertSame([$assignment->cmid => 1], $this->get_amounts());
    }

    /**
     * With separate groups, people only see what they may grade. Those without the permission see nothing.
     */
    public function test_groups_and_roles(): void {
        $generator = $this->getDataGenerator();
        $assignment = $this->create_assignment(['groupmode' => SEPARATEGROUPS]);
        $hidden = $this->create_assignment();
        [$tutor, $stranger] = [
            $generator->create_and_enrol($this->course, 'teacher'),
            $generator->create_and_enrol($this->course, 'teacher'),
        ];
        $group = $generator->create_group(['courseid' => $this->course->id]);
        [$inside, $outside] = [$generator->create_and_enrol($this->course), $generator->create_and_enrol($this->course)];
        foreach ([$tutor, $inside] as $member) {
            $generator->create_group_member(['groupid' => $group->id, 'userid' => $member->id]);
        }
        $this->submit($assignment, $inside);
        $this->submit($assignment, $outside);
        $this->submit($hidden, $outside);
        $context = \context_module::instance($hidden->cmid);
        $roleid = array_key_first(get_archetype_roles('teacher'));
        assign_capability('mod/assign:grade', CAP_PROHIBIT, $roleid, $context->id);

        $this->assertSame(2, $this->get_amounts()[$assignment->cmid]);
        $this->assertSame([$assignment->cmid => 1], $this->get_amounts($tutor));
        $this->assertSame([], $this->get_amounts($stranger));
        $this->assertSame([], $this->get_amounts($inside));
    }

    /**
     * Attempts in quizzes count if they have answers that a person has to grade.
     */
    public function test_quizzes(): void {
        $generator = $this->getDataGenerator();
        $quiz = $generator->create_module('quiz', ['course' => $this->course->id, 'sumgrades' => 2, 'grade' => 10]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category();
        quiz_add_quiz_question($questions->create_question('essay', null, ['category' => $category->id])->id, $quiz);
        [$anna, $ben, $cem] = array_map(fn() => $generator->create_and_enrol($this->course), range(1, 3));

        // Cem starts, but does not finish.
        foreach ([[$anna, 'Text', true], [$ben, '', true], [$cem, 'Text', false]] as [$student, $answer, $finish]) {
            $this->setUser($student);
            $attempt = $generator->get_plugin_generator('mod_quiz')->create_attempt($quiz->id, $student->id);
            $attempt = \mod_quiz\quiz_attempt::create($attempt->id);
            if ($answer) {
                $attempt->process_submitted_actions(time(), false, [1 => ['answer' => $answer, 'answerformat' => FORMAT_HTML]]);
            }
            if ($finish) {
                $this->finish($attempt);
            }
        }
        $this->assertSame([$quiz->cmid => 1], $this->get_amounts());
        $url = (new grading_queue(teaching_courses::get()))->get_start_url();
        $this->assertSame('grading', $url->get_param('mode'));
    }

    /**
     * Finishes an attempt.
     *
     * @param \mod_quiz\quiz_attempt $attempt The attempt.
     */
    private function finish(\mod_quiz\quiz_attempt $attempt): void {
        // Moodle 5.0 to 5.3 all have these two steps.
        $attempt->process_submit(time(), false);
        $attempt->process_grade_submission(time());
    }

    /**
     * Plugins can add other work. If one fails, the rest is still there.
     */
    public function test_plugins(): void {
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $url = new moodle_url('/mod/forum/view.php', ['id' => $forum->cmid]);
        $this->redirectHook(collect_grading::class, function (collect_grading $hook) use ($forum, $url): void {
            $this->assertSame([(int) $this->course->id], array_keys($hook->courses));
            $hook->add_item(new grading_item((int) $this->course->id, $forum->cmid, 4, time(), $url));
            $hook->add_item(new grading_item((int) $this->course->id, $forum->cmid, 0, time(), $url));
            $hook->add_item(new grading_item(SITEID, $forum->cmid, 1, time(), $url));
            throw new \coding_exception('Broken');
        });
        $this->assertSame([$forum->cmid => 4], $this->get_amounts());
        $this->assertDebuggingCalled();
        $this->assertTrue($url->compare((new grading_queue(teaching_courses::get()))->get_start_url()));
        $this->assertDebuggingCalled();
    }

    /**
     * The numbers are kept for a few minutes, but not after the person has graded something.
     */
    public function test_cache(): void {
        $assignment = $this->create_assignment();
        $student = $this->getDataGenerator()->create_and_enrol($this->course);
        $this->assertSame([], $this->get_amounts(null, false));
        $this->submit($assignment, $student);
        $this->assertSame([], $this->get_amounts(null, false));
        $this->assertSame([$assignment->cmid => 1], $this->get_amounts());

        $this->grade($assignment, $student);
        $this->assertSame([], $this->get_amounts(null, false));
    }

    /**
     * Whoever may not grade an assignment any more does not get the number from before.
     */
    public function test_cache_and_rights(): void {
        $assignment = $this->create_assignment();
        $this->submit($assignment, $this->getDataGenerator()->create_and_enrol($this->course));
        $this->assertSame([$assignment->cmid => 1], $this->get_amounts());
        $roleid = array_key_first(get_archetype_roles('editingteacher'));
        assign_capability('mod/assign:grade', CAP_PROHIBIT, $roleid, \context_module::instance($assignment->cmid)->id, true);
        $this->assertSame([], $this->get_amounts(null, false));
    }

    /**
     * Many activities do not need more queries, as long as nobody is limited to groups.
     */
    public function test_queries(): void {
        global $DB;

        $student = $this->getDataGenerator()->create_and_enrol($this->course);
        $this->submit($this->create_assignment(), $student);
        $measure = function () use ($DB): int {
            $this->get_amounts();
            $queue = new grading_queue(teaching_courses::get());
            $reads = $DB->perf_get_reads();
            $queue->get_items(true);
            return $DB->perf_get_reads() - $reads;
        };
        $few = $measure();
        for ($i = 0; $i < 5; $i++) {
            $this->submit($this->create_assignment(), $student);
        }
        $this->assertLessThanOrEqual($few, $measure());
    }
}
