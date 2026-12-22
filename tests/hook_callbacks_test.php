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

use core\hook\output\before_standard_head_html_generation;
use local_kenda\local\preset_manager;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_config;
use theme_kenda\hook\build_exam;
use theme_kenda\hook\site_tokens;

/**
 * Tests for the connection between the presets and the theme.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(hook_callbacks::class)]
final class hook_callbacks_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Returns what is added to the head of a course page.
     *
     * @param \stdClass $course The course.
     * @param string $theme The theme.
     * @return string
     */
    private function get_head(\stdClass $course, string $theme = 'kenda'): string {
        $page = new moodle_page();
        $page->set_course($course);
        $page->force_theme($theme);
        $hook = new before_standard_head_html_generation($page->get_renderer('core'));
        hook_callbacks::before_standard_head_html_generation($hook);
        return $hook->get_output();
    }

    /**
     * The preset of the site is part of the stylesheet, also for Bootstrap.
     */
    public function test_stylesheet(): void {
        $manager = new preset_manager();
        $manager->assign($manager->get_by_shortname('medical'));
        $css = theme_config::load('kenda')->get_css_content_debug('scss', null, null);

        $this->assertSame(1, preg_match('/--kenda-primary:\s*#0f766e/', $css));
        $this->assertSame(1, preg_match('/--bs-primary:\s*#0f766e/', $css));
        $this->assertSame(1, preg_match('/--kenda-radius:\s*10px/', $css));
    }

    /**
     * Without the plugin in the database, the theme keeps its own values.
     */
    public function test_not_installed(): void {
        $manager = new preset_manager();
        $manager->assign($manager->get_by_shortname('medical'));
        unset_config('version', 'local_kenda');

        $hook = new site_tokens();
        hook_callbacks::site_tokens($hook);
        $this->assertEquals(new \theme_kenda\local\tokens(), $hook->get_tokens());
        $this->assertSame('', $this->get_head($this->getDataGenerator()->create_course()));
    }

    /**
     * Courses in a category with its own preset get its colours, all others nothing.
     */
    public function test_category(): void {
        $generator = $this->getDataGenerator();
        $top = $generator->create_category();
        $inside = $generator->create_course(['category' => $generator->create_category(['parent' => $top->id])->id]);
        $outside = $generator->create_course();
        $this->assertSame('', $this->get_head($inside));

        $manager = new preset_manager();
        $manager->assign($manager->get_by_shortname('medical'), (int) $top->id);

        $head = $this->get_head($inside);
        $this->assertStringStartsWith('<style>:root{--kenda-primary:#0f766e;', $head);
        $this->assertStringContainsString('--kenda-radius:10px;', $head);
        $this->assertSame('', $this->get_head($outside));
        $this->assertSame('', $this->get_head(get_site()));
        $this->assertSame('', $this->get_head($inside, 'boost'));
    }

    /**
     * Pages do not need more queries on sites without presets for categories, and one for the category otherwise.
     */
    public function test_queries(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $category = $this->getDataGenerator()->create_category();
        $this->get_head($course);
        $reads = $DB->perf_get_reads();
        $this->get_head($course);
        $this->assertSame($reads, $DB->perf_get_reads());

        $manager = new preset_manager();
        $manager->assign($manager->get_by_shortname('medical'), (int) $category->id);
        $this->get_head($course);
        $reads = $DB->perf_get_reads();
        $this->get_head($course);
        $this->assertLessThanOrEqual($reads + 1, $DB->perf_get_reads());
    }

    /**
     * Exams have the options of the preset for their category.
     */
    public function test_exam(): void {
        $category = $this->getDataGenerator()->create_category();
        $inside = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $manager = new preset_manager();
        $manager->assign($manager->get_by_shortname('medical'), (int) $category->id);

        foreach ([[$inside, false], [$this->getDataGenerator()->create_course(), true]] as [$course, $calm]) {
            $page = new moodle_page();
            $page->set_course($course);
            $hook = new build_exam($page);
            hook_callbacks::build_exam($hook);
            $this->assertSame($calm, $hook->get_config()->calmtimer);
            $this->assertTrue($hook->get_config()->expandcanvas);
        }
    }
}
