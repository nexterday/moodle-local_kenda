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

use context_system;
use local_kenda\form\simple_form;
use moodle_page;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\local\shell_config;

/**
 * Tests for the rules about Simple view.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(simple_rules::class)]
#[CoversClass(simple_form::class)]
#[CoversClass(user_facts::class)]
#[CoversClass(shell_provider::class)]
final class simple_rules_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Tells what the theme gets for a page.
     *
     * @param \stdClass|null $course The course, null for a page of the site.
     * @return shell_config
     */
    private function get_config(?\stdClass $course = null): shell_config {
        $page = new moodle_page();
        $page->set_url(new moodle_url('/my/'));
        if ($course) {
            $page->set_course($course);
        } else {
            $page->set_context(context_system::instance());
        }
        return (new shell_provider($page))->get_config(new shell_config());
    }

    /**
     * Without rules, nobody gets Simple view, and there is no preview.
     */
    public function test_no_rules(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));

        $this->assertFalse(simple_rules::load()->has_any());
        $this->assertFalse($this->get_config($course)->simple);
        $this->assertFalse($this->get_config()->simplepreview);
    }

    /**
     * A category counts for its courses and for those of the categories below it.
     */
    public function test_categories(): void {
        $generator = $this->getDataGenerator();
        $school = $generator->create_category();
        $class = $generator->create_category(['parent' => $school->id]);
        $inside = $generator->create_course(['category' => $class->id]);
        $outside = $generator->create_course();
        $user = $generator->create_and_enrol($inside);
        (new simple_rules([(int) $school->id]))->save();

        $this->setUser($user);
        $this->assertTrue($this->get_config($inside)->simple);
        $this->assertFalse($this->get_config($outside)->simple);
        $this->assertTrue($this->get_config($outside)->simplepreview);
        $this->assertTrue($this->get_config()->simple);
    }

    /**
     * Pages of the site stay as they are if one of the courses is somewhere else, or if there are none.
     */
    public function test_pages_of_the_site(): void {
        $generator = $this->getDataGenerator();
        $school = $generator->create_category();
        $inside = $generator->create_course(['category' => $school->id]);
        $outside = $generator->create_course();
        (new simple_rules([(int) $school->id]))->save();

        $user = $generator->create_and_enrol($inside);
        $generator->enrol_user($user->id, $outside->id);
        $this->setUser($user);
        $this->assertFalse($this->get_config()->simple);
        $this->assertTrue($this->get_config($inside)->simple);

        $this->setUser($generator->create_user());
        $this->assertFalse($this->get_config()->simple);
    }

    /**
     * Members of a cohort get Simple view everywhere.
     */
    public function test_cohorts(): void {
        global $CFG;

        require_once($CFG->dirroot . '/cohort/lib.php');
        $generator = $this->getDataGenerator();
        $cohort = $generator->create_cohort();
        $course = $generator->create_course();
        $member = $generator->create_and_enrol($course);
        cohort_add_member($cohort->id, $member->id);
        (new simple_rules([], [(int) $cohort->id]))->save();

        $this->setUser($member);
        $this->assertTrue($this->get_config()->simple);
        $this->assertTrue($this->get_config($course)->simple);
        $this->setUser($generator->create_and_enrol($course));
        $this->assertFalse($this->get_config($course)->simple);
    }

    /**
     * The setting of the theme is kept.
     */
    public function test_site_setting(): void {
        $page = new moodle_page();
        $page->set_context(context_system::instance());
        $this->setUser($this->getDataGenerator()->create_user());

        $this->assertTrue((new shell_provider($page))->get_config(new shell_config(simple: true))->simple);
    }

    /**
     * Changes are in the log of the configuration.
     */
    public function test_log(): void {
        global $DB;

        $this->setAdminUser();
        (new simple_rules([3, 5], [7]))->save();
        (new simple_rules([3], [7]))->save();

        $this->assertSame([3], simple_rules::load()->categories);
        $this->assertSame([7], simple_rules::load()->cohorts);
        $this->assertEquals(3, $DB->count_records('config_log', ['plugin' => 'local_kenda']));
    }

    /**
     * The form keeps cohorts that the person may not see, and forgets those that are gone.
     */
    public function test_form(): void {
        $generator = $this->getDataGenerator();
        $category = $generator->create_category();
        $cohort = $generator->create_cohort(['visible' => 0]);
        $manager = $generator->create_user();
        $roleid = $generator->create_role();
        assign_capability('local/kenda:managenavigation', CAP_ALLOW, $roleid, context_system::instance());
        role_assign($roleid, $manager->id, context_system::instance());
        $this->setUser($manager);

        simple_form::mock_submit(['categories' => [$category->id], 'cohorts' => []]);
        $rules = (new simple_form())->get_rules(new simple_rules([987654], [(int) $cohort->id, 987654]));
        $this->assertSame([(int) $category->id], $rules->categories);
        $this->assertSame([(int) $cohort->id], $rules->cohorts);
    }
}
