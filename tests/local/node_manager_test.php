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

use context_course;
use local_kenda\event\node_created;
use local_kenda\event\node_deleted;
use local_kenda\event\node_event;
use local_kenda\event\node_updated;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the links that a site adds to the navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(node_manager::class)]
#[CoversClass(node::class)]
#[CoversClass(visibility::class)]
#[CoversClass(user_facts::class)]
#[CoversClass(node_event::class)]
#[CoversClass(node_created::class)]
#[CoversClass(node_updated::class)]
#[CoversClass(node_deleted::class)]
final class node_manager_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Returns the texts of the links in a space that the current person sees.
     *
     * @param moodle_page $page The page.
     * @param string $space The space.
     * @return string[]
     */
    private function get_labels(moodle_page $page = new moodle_page(), string $space = 'learning'): array {
        $nodes = (new node_manager())->get_visible(new user_facts($page));
        return array_map(fn(node $node) => $node->label, $nodes[$space] ?? []);
    }

    /**
     * Links are saved, moved and deleted, and every change is logged.
     */
    public function test_changes(): void {
        $manager = new node_manager();
        $sink = $this->redirectEvents();
        $first = $manager->save(new node(0, 'learning', 'First', '/first.php'));
        $second = $manager->save(new node(0, 'learning', 'Second', '/second.php'));
        $third = $manager->save(new node(0, 'teaching', 'Third', 'https://example.com/', 'i/star'));
        $this->assertSame(['First', 'Second'], $this->get_labels());

        $manager->move($manager->get($first), 1);
        $this->assertSame(['Second', 'First'], $this->get_labels());
        $manager->move($manager->get($first), 1);
        $this->assertSame(['Second', 'First'], $this->get_labels());

        $manager->save(new node($third, 'learning', 'Third & last', '/third.php'));
        $this->assertSame(['Second', 'First', 'Third & last'], $this->get_labels());
        $this->assertSame('Third &amp; last', $manager->get($third)->get_label());

        $manager->delete($manager->get($second));
        $this->assertSame(['First', 'Third & last'], $this->get_labels());

        $events = $sink->get_events();
        $this->assertSame(
            [node_created::class, node_created::class, node_created::class, node_updated::class, node_updated::class,
                node_deleted::class],
            array_map(get_class(...), $events),
        );
        foreach ($events as $event) {
            $this->assertStringContainsString("'{$event->objectid}'", $event->get_description());
            $this->assertNotEmpty($event::get_name());
            $this->assertStringEndsWith('/local/kenda/navigation.php', $event->get_url()->out(false));
            $this->assertEventContextNotUsed($event);
        }
    }

    /**
     * Links in the bar at the top can have a list with one level.
     */
    public function test_lists(): void {
        $manager = new node_manager();
        $header = node::HEADER;
        $parents = fn() => array_column(array_map(fn(node $node) => [$node->label, $node->parentid], $manager->get_all()), 1, 0);
        $campus = $manager->save(new node(0, $header, 'Campus', '/campus.php'));
        $map = $manager->save(new node(0, $header, 'Map', '/map.php', parentid: $campus, newtab: true));
        $manager->save(new node(0, $header, 'Rooms', '/rooms.php', parentid: $campus));
        $help = $manager->save(new node(0, $header, 'Help', '/help.php'));
        $this->assertSame(['Campus' => 0, 'Map' => $campus, 'Rooms' => $campus, 'Help' => 0], $parents());
        $this->assertTrue($manager->get($map)->newtab);
        $this->assertSame([$campus, $help], array_keys($manager->get_parents()));

        // Links move among those of the same list.
        $manager->move($manager->get($map), 1);
        $this->assertSame(['Rooms', 'Map'], array_values(array_intersect($this->get_labels(space: $header), ['Map', 'Rooms'])));

        // Lists in lists, in spaces and below nothing do not exist.
        $manager->save(new node(0, $header, 'Deep', '/deep.php', parentid: $map));
        $manager->save(new node(0, 'learning', 'Space', '/space.php', parentid: $campus));
        $manager->save(new node($help, $header, 'Help', '/help.php', parentid: $help));
        $this->assertSame([0, 0, 0], [$parents()['Deep'], $parents()['Space'], $parents()['Help']]);

        // A hidden link hides its list.
        $nobody = new visibility([], [], 'department', 'Nobody');
        $manager->save(new node($campus, $header, 'Campus', '/campus.php', visibility: $nobody));
        $this->assertNotContains('Map', $this->get_labels(space: $header));
        $this->assertContains('Help', $this->get_labels(space: $header));

        // If the link goes away or into another list, its own links stay at the top.
        $manager->save(new node($campus, $header, 'Campus', '/campus.php', parentid: $help));
        $this->assertSame([$help, 0], [$parents()['Campus'], $parents()['Map']]);
        $manager->delete($manager->get($help));
        $this->assertSame(0, $parents()['Campus']);
    }

    /**
     * A link for a role is shown to everybody who has it somewhere, and follows a switched role.
     */
    public function test_roles(): void {
        global $DB;

        $roles = $DB->get_records_menu('role', null, '', 'shortname, id');
        $manager = new node_manager();
        $manager->save(new node(0, 'learning', 'Teachers', '/t.php', visibility: new visibility([(int) $roles['editingteacher']])));
        $manager->save(new node(0, 'learning', 'Students', '/s.php', visibility: new visibility([(int) $roles['student']])));
        $manager->save(new node(0, 'learning', 'All', '/a.php', visibility: new visibility([(int) $roles['user']])));

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->setUser($generator->create_and_enrol($course, 'student'));
        $this->assertSame(['Students', 'All'], $this->get_labels());
        $this->setUser($generator->create_and_enrol($course, 'editingteacher'));
        $this->assertSame(['Teachers', 'All'], $this->get_labels());

        role_switch((int) $roles['student'], context_course::instance($course->id));
        $page = new moodle_page();
        $page->set_course($course);
        $this->assertSame(['Students'], $this->get_labels($page));
        $this->assertSame(['Teachers', 'All'], $this->get_labels());
    }

    /**
     * Cohorts and profile fields, alone and together.
     */
    public function test_cohort_and_field(): void {
        global $DB, $USER;

        $generator = $this->getDataGenerator();
        $generator->create_custom_profile_field(['shortname' => 'campus', 'name' => 'Campus', 'datatype' => 'text']);
        $cohort = (int) $generator->create_cohort()->id;
        $manager = new node_manager();
        $manager->save(new node(0, 'learning', 'Cohort', '/c.php', visibility: new visibility([], [$cohort])));
        $manager->save(new node(0, 'learning', 'North', '/n.php', visibility: new visibility([], [], 'campus', 'north')));
        $manager->save(new node(0, 'learning', 'Law', '/l.php', visibility: new visibility([], [], 'department', 'Law')));
        $manager->save(new node(0, 'learning', 'Both', '/b.php', visibility: new visibility([], [$cohort], 'campus', 'North')));
        $manager->save(new node(0, 'learning', 'Gone', '/g.php', visibility: new visibility([], [], 'deleted', 'x')));

        $member = $generator->create_user(['profile_field_campus' => ' North ']);
        cohort_add_member($cohort, $member->id);
        $this->setUser($member);
        profile_load_custom_fields($USER);
        $this->assertSame(['Cohort', 'North', 'Both'], $this->get_labels());

        $this->setUser($generator->create_user(['department' => 'law']));
        $this->assertSame(['Law'], $this->get_labels());

        // Conditions that cannot be read hide the link.
        $DB->set_field('local_kenda_nav_nodes', 'visibilityjson', '{broken', ['label' => 'Law']);
        \cache::make('local_kenda', 'navigation')->purge();
        $this->assertSame([], $this->get_labels());
    }

    /**
     * Conditions survive the way to the database and back.
     */
    public function test_json(): void {
        $this->assertNull((new visibility())->to_json());
        $this->assertTrue(visibility::from_json(null)->is_for_everybody());
        $visibility = new visibility([3, 5], [7], 'campus', '0');
        $this->assertEquals($visibility, visibility::from_json($visibility->to_json()));
        $this->assertFalse($visibility->is_for_everybody());
        $this->assertNull(visibility::from_json('broken'));
    }

    /**
     * Pages do not need queries for the links once they are in the cache.
     */
    public function test_queries(): void {
        global $DB;

        (new node_manager())->save(new node(0, 'learning', 'One', '/one.php', visibility: new visibility([1], [1])));
        $this->get_labels();
        $reads = $DB->perf_get_reads();
        $this->get_labels();
        $this->assertSame($reads, $DB->perf_get_reads());
    }

    /**
     * The number of links is limited, and unknown spaces are refused.
     */
    public function test_limits(): void {
        global $DB;

        for ($i = 0; $i < node_manager::LIMIT; $i++) {
            $DB->insert_record('local_kenda_nav_nodes', ['space' => 'admin', 'label' => $i, 'url' => '/']);
        }
        try {
            (new node_manager())->save(new node(0, 'learning', 'Too many', '/'));
            $this->fail('No exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('errornodelimit', $e->errorcode);
        }
        $this->expectException(\core\exception\coding_exception::class);
        new node(0, 'nowhere', 'Label', '/');
    }
}
