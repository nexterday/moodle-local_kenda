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

use context_coursecat;
use context_system;
use local_kenda\local\logo_store;
use local_kenda\local\look;
use local_kenda\local\page_look;
use local_kenda\local\preset_manager;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\hook\build_logo;

/**
 * Tests for the look of categories.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(look::class)]
#[CoversClass(page_look::class)]
#[CoversClass(logo_store::class)]
#[CoversClass(hook_callbacks::class)]
final class category_look_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }


    /**
     * Creates a page of a course.
     *
     * @param int $categoryid The category.
     * @return moodle_page
     */
    private function create_page(int $categoryid): moodle_page {
        $page = new moodle_page();
        $page->set_course($this->getDataGenerator()->create_course(['category' => $categoryid]));
        return $page;
    }

    /**
     * A category changes its preset for itself and the categories below, and nothing for others.
     */
    public function test_look(): void {
        $generator = $this->getDataGenerator();
        $category = (int) $generator->create_category()->id;
        $inside = $this->create_page((int) $generator->create_category(['parent' => $category])->id);
        $outside = $this->create_page((int) $generator->create_category()->id);
        $presets = new preset_manager();
        $presets->assign(
            $presets->get_by_shortname('medical'),
            $category,
            new look(accent: '#222222', layout: 'plain', logo: '12/own logo.png'),
        );
        set_config('logo', '3/site.png', 'local_kenda');

        $look = page_look::for_page($inside);
        $this->assertStringContainsString('--kenda-primary:#0f766e;', $look->css);
        $this->assertStringContainsString('--kenda-accent:#222222;', $look->css);
        $this->assertSame(['plain', '12/own logo.png'], [$look->layout, $look->logo]);
        $look = page_look::for_page($outside);
        $this->assertSame(['', '', '3/site.png'], [$look->css, $look->layout, $look->logo]);

        $hook = new build_logo($inside);
        hook_callbacks::build_logo($hook);
        $this->assertStringEndsWith('/local_kenda/logo/12/own%20logo.png', $hook->get_url()->out(false));

        // Another choice of a preset starts without changes, and the choice of the site stays its own.
        $presets->assign($presets->get_by_shortname('medical'), $category);
        $this->assertFalse($presets->get_category_look("/{$category}")->has_any());
        $this->assertSame('3/site.png', page_look::for_page($inside)->logo);
        set_config('logo', '', 'local_kenda');
        $hook = new build_logo($inside);
        hook_callbacks::build_logo($hook);
        $this->assertNull($hook->get_url());
    }

    /**
     * Stored data that is not known does no harm.
     */
    public function test_unknown_data(): void {
        $look = look::from_array(['primary' => '#123456', 'accent' => ['a'], 'other' => 'x', 'radius' => 4]);
        $this->assertSame(['#123456', '', '4'], [$look->primary, $look->accent, $look->radius]);
    }

    /**
     * Only people who manage the category find the page, also without rights for the whole site.
     */
    public function test_navigation(): void {
        global $CFG;

        require_once($CFG->dirroot . '/local/kenda/lib.php');
        $category = $this->getDataGenerator()->create_category();
        $other = $this->getDataGenerator()->create_category();
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $user->id, context_coursecat::instance($category->id)->id);
        $this->setUser($user);

        foreach ([[$category, true], [$other, false]] as [$place, $expected]) {
            $node = new \navigation_node('Test');
            local_kenda_extend_navigation_category_settings($node, context_coursecat::instance($place->id));
            $this->assertSame($expected, (bool) $node->find('local_kenda_category', null));
        }
        $this->assertFalse(has_capability('local/kenda:managepresets', context_system::instance()));
    }

    /**
     * Files other than logos are not served.
     */
    public function test_pluginfile(): void {
        global $CFG;

        require_once($CFG->dirroot . '/local/kenda/lib.php');
        $context = context_system::instance();
        $this->assertFalse(local_kenda_pluginfile(get_site(), null, $context, 'other', ['1', 'a.png'], false));
        $this->assertFalse(local_kenda_pluginfile(get_site(), null, $context, logo_store::AREA, ['1', 'a.png'], false));
    }
}
