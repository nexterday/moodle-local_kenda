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

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the number of people who get Simple view.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(simple_reach::class)]
final class simple_reach_test extends \advanced_testcase {
    /**
     * Everybody counts once, and only with an account in use.
     */
    public function test_count(): void {
        global $CFG;

        require_once($CFG->dirroot . '/cohort/lib.php');
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $parent = $generator->create_category();
        $child = $generator->create_category(['parent' => $parent->id]);
        $courses = [
            $generator->create_course(['category' => $parent->id]),
            $generator->create_course(['category' => $child->id]),
            $generator->create_course(),
        ];
        $cohort = $generator->create_cohort();
        [$both, $below, $elsewhere, $suspended] = [
            $generator->create_user(), $generator->create_user(), $generator->create_user(),
            $generator->create_user(['suspended' => 1]),
        ];
        $generator->enrol_user($both->id, $courses[0]->id);
        $generator->enrol_user($both->id, $courses[1]->id);
        $generator->enrol_user($below->id, $courses[1]->id);
        $generator->enrol_user($elsewhere->id, $courses[2]->id);
        $generator->enrol_user($suspended->id, $courses[0]->id);
        cohort_add_member($cohort->id, $both->id);
        cohort_add_member($cohort->id, $elsewhere->id);

        $this->assertSame(3, simple_reach::count_all());
        $this->assertSame(0, simple_reach::count(new simple_rules()));
        $this->assertSame(2, simple_reach::count(new simple_rules([(int) $parent->id])));
        $this->assertSame(2, simple_reach::count(new simple_rules([(int) $child->id])));
        $this->assertSame(2, simple_reach::count(new simple_rules([], [(int) $cohort->id])));
        $this->assertSame(3, simple_reach::count(new simple_rules([(int) $parent->id], [(int) $cohort->id])));
    }
}
