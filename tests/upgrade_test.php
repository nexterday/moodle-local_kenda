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

use local_kenda\local\preset_manager;
use PHPUnit\Framework\Attributes\CoversFunction;

/**
 * Tests for the upgrade steps.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversFunction('xmldb_local_kenda_upgrade')]
final class upgrade_test extends \advanced_testcase {
    /**
     * The presets that come with the plugin lose what has no effect any more, and the tables fit their description.
     */
    public function test_presets_and_table(): void {
        global $CFG, $DB;

        require_once("{$CFG->libdir}/upgradelib.php");
        require_once("{$CFG->dirroot}/local/kenda/db/upgrade.php");
        $this->resetAfterTest();
        $old = json_decode($DB->get_field('local_kenda_presets', 'configjson', ['shortname' => 'medical']), true);
        $old['stage'] = ['modules' => ['mod_quiz']];
        $DB->set_field('local_kenda_presets', 'configjson', json_encode($old), ['shortname' => 'medical']);
        $DB->get_manager()->drop_field(new \xmldb_table('local_kenda_assignments'), new \xmldb_field('lookjson'));
        set_config('version', 2026122207, 'local_kenda');

        $this->assertTrue(xmldb_local_kenda_upgrade(2026122207));
        $config = (new preset_manager())->get_by_shortname('medical')->config;
        $this->assertArrayNotHasKey('stage', $config);
        $errors = $DB->get_manager()->check_database_schema(
            $DB->get_manager()->get_install_xml_schema(),
            ['extratables' => false],
        );
        $this->assertSame([], $errors['local_kenda_nav_nodes'] ?? []);
        $this->assertSame([], $errors['local_kenda_assignments'] ?? []);
    }
}
