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

use context_coursecat;
use context_system;
use core_external\external_api;
use local_kenda\local\preset_manager;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the web service that uses a preset.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(apply_preset::class)]
final class apply_preset_test extends \advanced_testcase {
    /**
     * Calls the service and cleans the result.
     *
     * @param mixed ...$params The parameters.
     * @return array
     */
    private function call(mixed ...$params): array {
        return external_api::clean_returnvalue(apply_preset::execute_returns(), apply_preset::execute(...$params));
    }

    /**
     * An administrator chooses a preset for the site and for a category.
     */
    public function test_admin(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $manager = new preset_manager();

        $result = $this->call('medical');
        $this->assertSame(['presetid' => $manager->get_by_shortname('medical')->id, 'categoryid' => 0], $result);
        $this->assertSame('medical', $manager->get_site_preset()->get_shortname());

        $result = $this->call('enterprise', (int) $category->id);
        $this->assertSame((int) $category->id, $result['categoryid']);
        $this->assertSame('enterprise', $manager->get_category_preset($category->path)->get_shortname());
    }

    /**
     * What counts is the capability where the preset is used, also for a role of the site's own making.
     */
    public function test_role_in_category(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $own = $generator->create_category();
        $other = $generator->create_category();
        $roleid = $generator->create_role();
        assign_capability('local/kenda:managepresets', CAP_ALLOW, $roleid, context_system::instance());
        $user = $generator->create_user();
        role_assign($roleid, $user->id, context_coursecat::instance($own->id));
        $this->setUser($user);

        $this->assertSame((int) $own->id, $this->call('medical', (int) $own->id)['categoryid']);
        foreach ([(int) $other->id, 0] as $categoryid) {
            try {
                $this->call('medical', $categoryid);
                $this->fail('No exception');
            } catch (\required_capability_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }
    }

    /**
     * The preset of the site needs the capability to publish as well.
     */
    public function test_site_needs_publish(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $context = context_system::instance();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/kenda:managepresets', CAP_ALLOW, $roleid, $context);
        $user = $this->getDataGenerator()->create_user();
        role_assign($roleid, $user->id, $context);
        $this->setUser($user);

        $this->assertSame((int) $category->id, $this->call('medical', (int) $category->id)['categoryid']);
        try {
            $this->call('medical');
            $this->fail('No exception');
        } catch (\required_capability_exception $e) {
            $this->assertSame('university', (new preset_manager())->get_site_preset()->get_shortname());
        }

        assign_capability('local/kenda:publish', CAP_ALLOW, $roleid, $context);
        $this->assertSame(0, $this->call('medical')['categoryid']);
    }

    /**
     * Teachers cannot change the look of the site.
     */
    public function test_teacher(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));

        $this->expectException(\required_capability_exception::class);
        $this->call('medical');
    }

    /**
     * A preset that does not exist is an error.
     */
    public function test_unknown_preset(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->expectException(\dml_missing_record_exception::class);
        $this->call('unknown');
    }
}
