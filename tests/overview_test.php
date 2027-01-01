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

namespace local_kenda;

use core\check\check;
use core\check\result;
use local_kenda\local\decks;
use local_kenda\local\preset_manager;
use local_kenda\local\studio\version_manager;
use local_kenda\local\site_health;
use local_kenda\local\teaching_courses;
use local_kenda\output\admin_overview;
use local_kenda\output\grading_page;
use local_kenda\output\teaching_overview;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_kenda\hook\build_home;

/**
 * Tests for the overviews on the dashboard.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(teaching_overview::class)]
#[CoversClass(admin_overview::class)]
#[CoversClass(grading_page::class)]
#[CoversClass(site_health::class)]
#[CoversClass(teaching_courses::class)]
#[CoversClass(decks::class)]
#[CoversClass(hook_callbacks::class)]
#[CoversFunction('local_kenda_output_fragment_overview')]
final class overview_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once("{$CFG->dirroot}/local/kenda/lib.php");
        $this->resetAfterTest();
    }

    /**
     * Without the permission in a course, nothing of this course is in the overview.
     */
    public function test_permission(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        [$first, $second] = [$generator->create_course(), $generator->create_course()];
        $teacher = $generator->create_and_enrol($first, 'editingteacher');
        $generator->enrol_user($teacher->id, $second->id, 'editingteacher');
        $this->setUser($teacher);
        $this->assertEqualsCanonicalizing([$first->id, $second->id], array_keys(teaching_courses::get()));

        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $context = \context_course::instance($second->id);
        assign_capability('local/kenda:viewtelemetry', CAP_PROHIBIT, $roleid, $context->id, true);
        $this->assertEquals([$first->id], array_keys(teaching_courses::get()));
    }

    /**
     * Returns what the dashboard gets.
     *
     * @param string $space The space.
     * @return string HTML.
     */
    private function build(string $space): string {
        $page = new moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/my/');
        $hook = new build_home($page, $space);
        hook_callbacks::build_home($hook);
        return $hook->get_html();
    }

    /**
     * People who teach see what waits, whom to check on and their courses.
     */
    public function test_teaching(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Cells & more', 'startdate' => time() - 90 * DAYSECS]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student', ['firstname' => 'Ann', 'lastname' => 'O & P']);
        $DB->set_field('user_enrolments', 'timecreated', time() - 60 * DAYSECS, ['userid' => $student->id]);
        $DB->set_field('user_enrolments', 'timestart', 0, ['userid' => $student->id]);
        $assignment = $generator->create_module('assign', [
            'course' => $course->id,
            'name' => 'Draw & label',
            'assignsubmission_onlinetext_enabled' => 1,
            'submissiondrafts' => 0,
        ]);

        $this->setUser($teacher);
        $html = local_kenda_output_fragment_overview(['space' => 'teaching']);
        $this->assertStringContainsString('Nothing waits for a grade', $html);
        $this->assertStringNotContainsString('data-card="grading"', $html);

        $this->setUser($student);
        $generator->get_plugin_generator('mod_assign')->create_submission([
            'userid' => $student->id,
            'cmid' => $assignment->cmid,
            'onlinetext' => 'Text',
        ]);
        $this->setUser($teacher);
        local\grading_queue::forget((int) $teacher->id);
        $html = local_kenda_output_fragment_overview(['space' => 'teaching']);
        $this->assertStringContainsString('1 piece of work to grade', $html);
        $this->assertStringContainsString('less than a day', $html);
        $this->assertStringContainsString('Draw &amp; label', $html);
        $this->assertStringContainsString('Cells &amp; more', $html);
        $this->assertStringContainsString('Not here yet.', $html);
        $this->assertStringContainsString('0 of 1 were here', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringContainsString('Ann O &amp; P', $html);
    }

    /**
     * People who may see nowhere what waits are refused, by the list and by the overview. An empty list would look like a fault.
     *
     * @param string $person Who asks.
     */
    #[DataProvider('refused_provider')]
    public function test_refused(string $person): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = match ($person) {
            'student' => $generator->create_and_enrol($course),
            'suspended' => $generator->create_and_enrol($course, 'editingteacher', null, 'manual', 0, 0, ENROL_USER_SUSPENDED),
            'prohibited' => $generator->create_and_enrol($course, 'editingteacher'),
            'nocourse' => $generator->create_user(),
        };
        if ($person === 'prohibited') {
            $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
            $context = \context_course::instance($course->id);
            assign_capability('local/kenda:viewtelemetry', CAP_PROHIBIT, $roleid, $context->id, true);
        }
        $this->setUser($user);
        $calls = [
            fn() => teaching_courses::require_any(),
            fn() => local_kenda_output_fragment_overview(['space' => 'teaching']),
        ];
        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('There was an answer');
            } catch (\required_capability_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }
    }

    /**
     * People without the right.
     *
     * @return array[]
     */
    public static function refused_provider(): array {
        return [
            'Student' => ['student'],
            'Teacher whose enrolment is suspended' => ['suspended'],
            'Teacher without the permission in the only course' => ['prohibited'],
            'Person without a course' => ['nocourse'],
        ];
    }

    /**
     * A guest is refused too.
     */
    public function test_guest_refused(): void {
        $this->setGuestUser();
        $this->expectException(\required_capability_exception::class);
        teaching_courses::require_any();
    }

    /**
     * With the right, an empty list stays an answer.
     *
     * @param string $place Where the person has the right.
     * @param int $courses Number of courses in the list.
     */
    #[DataProvider('empty_provider')]
    public function test_nothing_waits(string $place, int $courses): void {
        $generator = $this->getDataGenerator();
        $category = $generator->create_category();
        $generator->create_course(['category' => $category->id]);
        $managerid = array_key_first(get_archetype_roles('manager'));
        if ($place === 'course') {
            // Teaches one course and studies in another one.
            $user = $generator->create_and_enrol($generator->create_course(), 'teacher');
            $generator->enrol_user($user->id, $generator->create_course()->id, 'student');
        } else {
            $user = $generator->create_user();
            role_assign($managerid, $user->id, $place === 'category'
                ? \context_coursecat::instance($category->id) : \context_system::instance());
        }
        $this->setUser($user);
        $this->assertCount($courses, teaching_courses::require_any());
        $this->assertStringContainsString(
            'Nothing waits for a grade',
            local_kenda_output_fragment_overview(['space' => 'teaching']),
        );
    }

    /**
     * Places of the right.
     *
     * @return array[]
     */
    public static function empty_provider(): array {
        return [
            'One course' => ['course', 1],
            'A category' => ['category', 0],
            'The site' => ['site', 0],
        ];
    }

    /**
     * The preset says which cards there are, and in which order.
     */
    public function test_preset(): void {
        $presets = new preset_manager();
        $this->setAdminUser();
        $this->assertSame(['grading', 'atrisk', 'stuck', 'coursehealth'], decks::get_cards('teaching'));
        $presets->assign($presets->get_by_shortname('enterprise'));
        $this->assertSame(['grading', 'coursehealth', 'atrisk'], decks::get_cards('teaching'));
        $this->assertSame(['deadlines', 'grades', 'courses', 'goal'], decks::get_cards('learning'));

        $preset = $presets->import(json_encode([
            'schema' => 1,
            'shortname' => 'own',
            'name' => 'Own',
            'decks' => ['teaching' => [], 'admin' => ['drafts']],
        ]));
        $presets->assign($preset);
        $this->assertSame('', $this->build('teaching'));
        $this->assertNotSame('', $this->build('admin'));
        $html = local_kenda_output_fragment_overview(['space' => 'admin']);
        $this->assertStringNotContainsString('data-card=', $html);

        // The card says what waits, and what was published last.
        $manager = new version_manager();
        $manager->change('Spring & summer', fn() => null);
        $manager->save_draft('start', ['missing' => 3] + $manager->get_section('start', null), '');
        $html = local_kenda_output_fragment_overview(['space' => 'admin']);
        $this->assertStringContainsString('data-card="drafts"', $html);
        $this->assertStringContainsString('A draft waits to be published', $html);
        $this->assertStringContainsString('Spring &amp; summer', $html);
    }

    /**
     * Administrators see checks that need a look. Others do not get them.
     */
    public function test_administration(): void {
        $this->setAdminUser();
        $this->assertStringContainsString('data-fragment="overview"', $this->build('admin'));
        $checks = [
            ['name' => 'Cron <b>', 'summary' => 'It did not run', 'status' => result::ERROR, 'url' => 'https://example.com/'],
        ];
        $cache = \cache::make('local_kenda', 'sitehealth');
        $cache->set('en', ['checks' => $checks, 'plugins' => ['total' => 7, 'updates' => 2, 'missing' => 0]]);
        $html = local_kenda_output_fragment_overview(['space' => 'admin']);
        $this->assertStringContainsString('1 thing is worth a look', $html);
        $this->assertStringContainsString('Cron &lt;b&gt;', $html);
        $this->assertStringContainsString('Updates available', $html);
        $this->assertStringNotContainsString('Missing from disk', $html);
        $cache->set('en', ['checks' => [], 'plugins' => ['total' => 7, 'updates' => 0, 'missing' => 0]]);
        $html = local_kenda_output_fragment_overview(['space' => 'admin']);
        $this->assertStringContainsString('No status check reports a problem', $html);

        $manager = $this->getDataGenerator()->create_user();
        role_assign(array_key_first(get_archetype_roles('manager')), $manager->id, \context_system::instance());
        $this->setUser($manager);
        $this->assertSame('', $this->build('admin'));
        $this->expectException(\required_capability_exception::class);
        local_kenda_output_fragment_overview(['space' => 'admin']);
    }

    /**
     * The checks of Moodle and the numbers of plugins are complete.
     */
    public function test_health(): void {
        $this->setAdminUser();
        $data = site_health::get();
        foreach ($data['checks'] as $check) {
            $this->assertContains($check['status'], [result::WARNING, result::ERROR, result::CRITICAL]);
            $this->assertNotSame('', $check['name']);
        }
        // Without cron, there is something to say.
        $this->assertNotEmpty($data['checks']);
        $this->assertGreaterThanOrEqual(2, $data['plugins']['total']);
        $this->assertSame($data, site_health::get());
        $this->assertTrue(class_exists(check::class));
    }

    /**
     * Visitors and unknown spaces get nothing.
     */
    public function test_visitors(): void {
        $this->setGuestUser();
        $this->expectException(\invalid_parameter_exception::class);
        local_kenda_output_fragment_overview(['space' => 'teaching']);
    }

    /**
     * The waiting time is in whole days.
     */
    public function test_wait(): void {
        $this->assertSame(['less than a day', '1 day', '3 days', 'less than a day'], array_map(
            fn(int $seconds) => grading_page::format_wait(1000000000 - $seconds, 1000000000),
            [HOURSECS, DAYSECS, 3 * DAYSECS + 5, -5],
        ));
    }
}
