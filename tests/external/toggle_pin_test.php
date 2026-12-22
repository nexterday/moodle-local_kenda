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
use local_kenda\local\pin_manager;
use local_kenda\observer;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for pinned pages.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(toggle_pin::class)]
#[CoversClass(pin_manager::class)]
#[CoversClass(observer::class)]
final class toggle_pin_test extends \advanced_testcase {
    /**
     * Calls the service and cleans the result.
     *
     * @param string $url The page.
     * @param string $title Its title.
     * @return array
     */
    private function call(string $url, string $title = 'Page'): array {
        return external_api::clean_returnvalue(toggle_pin::execute_returns(), toggle_pin::execute($url, $title));
    }

    /**
     * People pin pages for themselves and remove the pins.
     */
    public function test_toggle(): void {
        $this->resetAfterTest();
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $manager = new pin_manager();

        $this->setUser($first);
        $result = $this->call('/mod/page/view.php?id=3&sesskey=abc', 'Cells & more');
        $this->assertTrue($result['pinned']);
        $this->assertSame('/mod/page/view.php?id=3', $result['url']);
        $this->assertSame('Cells &amp; more', $result['label']);
        $this->call('/my/', 'Start');
        $this->assertSame(
            ['/mod/page/view.php?id=3' => 'Cells & more', '/my/' => 'Start'],
            $manager->get((int) $first->id),
        );

        $this->setUser($second);
        $this->assertSame([], $manager->get((int) $second->id));
        $this->call('/my/', 'Start');

        $this->setUser($first);
        $this->assertFalse($this->call('/mod/page/view.php?id=3')['pinned']);
        $this->assertSame(['/my/' => 'Start'], $manager->get((int) $first->id));

        delete_user($first);
        $this->assertSame([], $manager->get((int) $first->id));
        $this->assertSame(['/my/' => 'Start'], $manager->get((int) $second->id));
    }

    /**
     * Addresses that cannot be pinned.
     *
     * @return array
     */
    public static function refused_provider(): array {
        return [
            'other site' => ['https://example.com/', 'Page'],
            'script' => ['javascript:alert(1)', 'Page'],
            'other host' => ['//example.com/', 'Page'],
            'no title' => ['/my/', ' '],
        ];
    }

    /**
     * Only pages of this site can be pinned, with a title.
     *
     * @param string $url The page.
     * @param string $title Its title.
     */
    #[DataProvider('refused_provider')]
    public function test_refused(string $url, string $title): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\invalid_parameter_exception::class);
        $this->call($url, $title);
    }

    /**
     * There is a limit, and guests cannot pin anything.
     */
    public function test_limits(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        for ($i = 1; $i <= pin_manager::LIMIT; $i++) {
            $this->call("/mod/page/view.php?id={$i}");
        }
        try {
            $this->call('/my/');
            $this->fail('No exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('errorpinlimit', $e->errorcode);
        }

        $this->setGuestUser();
        $this->expectException(\required_capability_exception::class);
        $this->call('/my/');
    }

    /**
     * Pages are recognised no matter how they were opened.
     */
    public function test_key(): void {
        $this->assertSame('/my/?a=1', pin_manager::get_key(new moodle_url('/my/', ['a' => 1, 'sesskey' => 'x'], 'top')));
        $this->assertNull(pin_manager::get_key(new moodle_url('https://example.com/my/')));
        $this->assertNull(pin_manager::get_key(new moodle_url('/my/', ['a' => str_repeat('x', 1400)])));
    }
}
