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
use local_kenda\hook_callbacks;
use moodle_page;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\hook\build_shell;
use theme_kenda\local\course_layout;
use theme_kenda\local\shell_builder;
use theme_kenda\local\shell_config;
use theme_kenda\local\shell_item;

/**
 * Tests for the navigation that the engine gives to the theme.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(shell_provider::class)]
#[CoversClass(hook_callbacks::class)]
final class shell_provider_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
    }

    /**
     * Returns the navigation of a page.
     *
     * @param \stdClass|null $course The course of the page.
     * @return shell_config
     */
    private function build(?\stdClass $course = null): shell_config {
        global $PAGE;

        // Parts of the core navigation look at the global page.
        $PAGE = $page = new moodle_page();
        $page->set_url(new moodle_url('/course/view.php', ['id' => $course->id ?? SITEID]));
        $page->set_context(context_system::instance());
        if ($course) {
            $page->set_course($course);
        }
        $page->set_heading('Cells &amp; more');
        return (new shell_builder())->build($page);
    }

    /**
     * Returns the names of entries.
     *
     * @param shell_item[] $items The entries.
     * @return string[]
     */
    private function get_ids(array $items): array {
        return array_map(fn(shell_item $item) => $item->id, $items);
    }

    /**
     * The preset of the site gives shape, entries and words, and a category can have its own.
     */
    public function test_presets(): void {
        $generator = $this->getDataGenerator();
        $category = $generator->create_category();
        $inside = $generator->create_course(['category' => $category->id]);
        $presets = new preset_manager();
        $presets->assign($presets->get_by_shortname('enterprise'));
        $presets->assign($presets->get_by_shortname('school'), (int) $category->id);

        $config = $this->build();
        $this->assertSame(shell_config::TOP, $config->variant);
        $this->assertSame(['courses' => 'My learning', 'teacher' => 'Facilitator'], $config->terms);
        $this->assertContains('catalogue', $this->get_ids($config->items['learning']));
        $this->assertNotEmpty($config->items['teaching']);

        $config = $this->build($inside);
        $this->assertSame(shell_config::RAIL, $config->variant);
        $this->assertSame('My subjects', $config->terms['courses']);
        $this->assertContains('grades', $this->get_ids($config->items['learning']));
    }

    /**
     * Spaces with an overview start on the dashboard, and people who teach find what waits for a grade.
     */
    public function test_overviews(): void {
        $config = $this->build();
        $ids = $this->get_ids($config->items['teaching']);
        $this->assertSame(['dashboard', 'grading'], [reset($ids), end($ids)]);
        $this->assertSame(['deadlines', 'grades', 'courses', 'goal'], $config->cards);
        $this->assertSame([], $config->items['admin']);

        $this->setAdminUser();
        $this->assertSame('dashboard', $this->get_ids($this->build()->items['admin'])[0]);
        set_config('home', 0, 'theme_kenda');
        $this->assertNotContains('dashboard', $this->get_ids($this->build()->items['admin']));
    }

    /**
     * The preset also says how courses start, and which help there is in them.
     */
    public function test_courses(): void {
        $presets = new preset_manager();
        $presets->assign($presets->get_by_shortname('enterprise'));
        $config = $this->build();
        $this->assertSame(course_layout::PLAYLIST, $config->courselayout);
        $this->assertFalse($config->features['courseline']);
        $this->assertTrue($config->features['coursenext']);
        $this->assertTrue($config->features['quickadd']);

        $presets->assign($presets->get_by_shortname('university'));
        $config = $this->build();
        $this->assertSame(course_layout::SYLLABUS, $config->courselayout);
        $this->assertTrue($config->features['courseline']);
    }

    /**
     * The bar at the top has its own links with lists. Visitors see those without conditions.
     */
    public function test_menu(): void {
        $manager = new node_manager();
        $campus = $manager->save(new node(0, node::HEADER, 'Campus', 'https://example.com/', newtab: true));
        $manager->save(new node(0, node::HEADER, 'Map', '/map.php', parentid: $campus));
        $manager->save(new node(0, node::HEADER, 'Staff', '/staff.php', visibility: new visibility([], [], 'department', 'Law')));

        $config = $this->build();
        $this->assertSame(["node{$campus}"], $this->get_ids($config->menu));
        $this->assertTrue($config->menu[0]->newtab);
        $this->assertSame('Map', $config->menu[0]->children[0]->label);
        $this->assertNotContains("node{$campus}", $this->get_ids($config->items['learning']));
        $this->assertArrayNotHasKey(node::HEADER, $config->items);

        $this->setUser($this->getDataGenerator()->create_user(['department' => 'Law']));
        $this->assertCount(2, $this->build()->menu);
        $this->setGuestUser();
        $this->assertSame(["node{$campus}"], $this->get_ids($this->build()->menu));
    }

    /**
     * Links of the site follow the entries of the preset, and pins and the button to pin the page are there.
     */
    public function test_links_and_pins(): void {
        global $USER;

        $id = (new node_manager())->save(new node(0, 'learning', 'Library', '/library.php', 'i/star'));
        (new pin_manager())->toggle((int) $USER->id, '/course/view.php?id=' . SITEID, 'Home');
        $config = $this->build();

        $ids = $this->get_ids($config->items['learning']);
        $this->assertSame("node{$id}", end($ids));
        $this->assertSame('Home', $config->pins[0]->label);
        $this->assertSame(['inbox', 'pin'], $this->get_ids($config->tools));
        $this->assertSame('true', $config->tools[1]->attributes['aria-pressed']);
        $this->assertSame('Cells & more', $config->tools[1]->attributes['data-title']);
        $this->assertSame('false', $this->build($this->getDataGenerator()->create_course())->tools[1]->attributes['aria-pressed']);

        // This preset does not have the inbox.
        $presets = new preset_manager();
        $presets->assign($presets->get_by_shortname('enterprise'));
        $this->assertSame(['pin'], $this->get_ids($this->build()->tools));
    }

    /**
     * Guests keep the navigation of the theme. Without the plugin in the database, so does everybody.
     */
    public function test_nothing_to_add(): void {
        $this->setGuestUser();
        $config = $this->build();
        $this->assertSame([], $config->items);
        $this->assertSame([], $config->tools);

        unset_config('version', 'local_kenda');
        $base = new shell_config();
        $hook = new build_shell(new moodle_page(), $base);
        hook_callbacks::build_shell($hook);
        $this->assertSame($base, $hook->get_config());
    }
}
