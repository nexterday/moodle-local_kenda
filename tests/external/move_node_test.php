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

namespace local_kenda\external;

use core_external\external_api;
use local_kenda\local\node;
use local_kenda\local\node_manager;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for moving links.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(move_node::class)]
#[CoversClass(node_manager::class)]
final class move_node_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }


    /**
     * A link moves among those beside it, and takes its list with it.
     */
    public function test_move(): void {
        $manager = new node_manager();
        $save = fn(string $label, int $parentid = 0): int
            => $manager->save(new node(0, node::HEADER, $label, '/a.php', parentid: $parentid));
        $first = $save('First');
        $second = $save('Second');
        [$inside, $last] = [$save('Inside', $second), $save('Last', $second)];
        $other = $manager->save(new node(0, 'learning', 'Other', '/a.php'));
        $move = fn(int $id, int $before): array
            => external_api::clean_returnvalue(move_node::execute_returns(), move_node::execute($id, $before));

        $this->assertSame([$second, $inside, $last, $first], $move($second, $first));
        $this->assertSame([$second, $last, $inside, $first], $move($last, $inside));
        $this->assertSame([$first, $second, $last, $inside], $move($second, 0));
        // A link from another place is no place to go.
        $this->assertSame([$second, $last, $inside, $first], $move($first, $other));
    }

    /**
     * It needs the capability.
     */
    public function test_access(): void {
        $id = (new node_manager())->save(new node(0, 'learning', 'Link', '/a.php'));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        move_node::execute($id, 0);
    }
}
