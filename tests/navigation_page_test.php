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

use context_system;
use local_kenda\form\node_form;
use local_kenda\local\node;
use local_kenda\local\node_manager;
use local_kenda\local\visibility;
use local_kenda\output\navigation_page;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the pages where links are managed.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(navigation_page::class)]
#[CoversClass(node_form::class)]
final class navigation_page_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Returns the errors that the form finds.
     *
     * @param array $data What was sent, on top of a link without mistakes.
     * @return string[] Names of the fields.
     */
    private function get_errors(array $data): array {
        $data += ['label' => 'Library', 'url' => '/library.php', 'space' => 'learning', 'field' => '', 'value' => ''];
        return array_keys((new node_form())->validation($data, []));
    }

    /**
     * The page lists the links by space, and its buttons work.
     */
    public function test_page(): void {
        global $PAGE;

        $output = $PAGE->get_renderer('core');
        $manager = new node_manager();
        $first = $manager->save(new node(0, 'learning', 'A & B', '/a.php'));
        $second = $manager->save(new node(0, 'learning', 'C', '/c.php', visibility: new visibility([5])));

        $data = (new navigation_page($manager))->export_for_template($output);
        [$learning, $teaching] = $data['spaces'];
        $this->assertSame(['A &amp; B', 'C'], array_column($learning['nodes'], 'label'));
        $this->assertSame([true, false], array_column($learning['nodes'], 'everybody'));
        $this->assertSame([false, true], array_column($learning['nodes'], 'canup'));
        $this->assertSame([true, false], array_column($learning['nodes'], 'candown'));
        $this->assertFalse($teaching['hasnodes']);

        $this->assertSame('', navigation_page::run_action($manager, 'up', $second));
        $this->assertSame([$second, $first], array_keys($manager->get_all()));
        $this->assertSame('A &amp; B was deleted.', navigation_page::run_action($manager, 'delete', $first));
        $this->expectException(\moodle_exception::class);
        navigation_page::run_action($manager, 'other', $second);
    }

    /**
     * The page shows the lists of the bar at the top, and the form keeps the place and the tab.
     */
    public function test_header(): void {
        global $PAGE;

        $manager = new node_manager();
        $campus = $manager->save(new node(0, node::HEADER, 'Campus', '/campus.php'));
        $manager->save(new node(0, node::HEADER, 'Help', '/help.php'));
        node_form::mock_submit([
            'id' => 0,
            'label' => 'Map',
            'url' => 'https://example.com/map',
            'space' => node::HEADER,
            'parentid' => $campus,
            'newtab' => 1,
            'icon' => 'i/star',
            'field' => '',
        ]);
        $manager->save((new node_form())->get_node());

        $spaces = (new navigation_page($manager))->export_for_template($PAGE->get_renderer('core'))['spaces'];
        $header = end($spaces);
        $this->assertSame('Bar at the top', $header['label']);
        $this->assertSame(['Campus', 'Map', 'Help'], array_column($header['nodes'], 'label'));
        $this->assertSame([false, true, false], array_column($header['nodes'], 'child'));
        $this->assertSame([false, true, false], array_column($header['nodes'], 'newtab'));
        $this->assertSame([true, false, false], array_column($header['nodes'], 'candown'));
    }

    /**
     * The form refuses addresses that are not safe, and incomplete conditions.
     */
    public function test_validation(): void {
        $this->assertSame([], $this->get_errors([]));
        $this->assertSame([], $this->get_errors(['url' => 'https://example.com/a?b=c']));
        $this->assertSame(['url'], $this->get_errors(['url' => 'javascript:alert(1)']));
        $this->assertSame(['url'], $this->get_errors(['url' => '//example.com']));
        $this->assertSame(['label'], $this->get_errors(['label' => ' ']));
        $this->assertSame(['value'], $this->get_errors(['field' => 'department']));
        $this->assertSame([], $this->get_errors(['field' => 'department', 'value' => '0']));
    }

    /**
     * A cohort that the person may not see stays in the conditions, or more people would see the link.
     */
    public function test_hidden_cohort(): void {
        $generator = $this->getDataGenerator();
        $hidden = (int) $generator->create_cohort(['visible' => 0])->id;
        $roleid = $generator->create_role();
        assign_capability('local/kenda:managenavigation', CAP_ALLOW, $roleid, context_system::instance());
        $user = $generator->create_user();
        role_assign($roleid, $user->id, context_system::instance());
        $this->setUser($user);

        $old = new node(7, 'learning', 'Library', '/library.php', visibility: new visibility([], [$hidden]));
        node_form::mock_submit([
            'id' => 7,
            'label' => 'New text',
            'url' => '/library.php',
            'space' => 'learning',
            'icon' => 'i/star',
            'field' => '',
        ]);
        $node = (new node_form())->get_node($old);
        $this->assertSame('New text', $node->label);
        $this->assertSame([$hidden], $node->visibility->cohorts);
    }
}
