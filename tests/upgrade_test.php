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
use local_kenda\local\preset_schema;
use local_kenda\local\studio\version_manager;
use PHPUnit\Framework\Attributes\CoversFunction;
use theme_kenda\local\features;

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

    /**
     * Presets with a new name are still used where they were, and versions find them.
     */
    public function test_names(): void {
        global $CFG, $DB;
        require_once("{$CFG->libdir}/upgradelib.php");
        require_once("{$CFG->dirroot}/local/kenda/db/upgrade.php");
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $manager = new preset_manager();
        // As it was before, with a preset from a file that already has one of the new names.
        $DB->set_field('local_kenda_presets', 'shortname', 'corporate', ['shortname' => 'enterprise']);
        $DB->set_field('local_kenda_presets', 'shortname', 'k12_bootcamp', ['shortname' => 'school']);
        $custom = $manager->import('{"schema": 1, "shortname": "school", "name": "Our school"}');
        $company = $manager->get_by_shortname('corporate');
        $school = $manager->get_by_shortname('k12_bootcamp');
        $versions = new version_manager();
        $versions->change('Old', function () use ($manager, $company, $school, $category): void {
            $manager->assign($company);
            $manager->assign($school, (int) $category->id);
        });
        [$version] = $versions->get_versions();

        // Presets had more words, which nothing showed.
        $config = json_encode(['terminology' => ['course' => 'Training']] + $company->config);
        $DB->set_field('local_kenda_presets', 'configjson', $config, ['id' => $company->id]);

        set_config('version', 2026122304, 'local_kenda');
        $this->assertTrue(xmldb_local_kenda_upgrade(2026122304));

        $manager = new preset_manager();
        $this->assertSame('enterprise', $manager->get_site_preset()->get_shortname());
        $this->assertSame($company->id, $manager->get_site_preset()->id);
        $this->assertSame(preset_schema::TERMS, array_keys($manager->get_site_preset()->config['terminology']));
        $this->assertSame('school', $manager->get_category_preset($category->path)->get_shortname());
        $this->assertSame('Our school', $manager->get($custom->id)->get_name());
        $this->assertCount(7, $manager->get_all());

        $manager->assign($manager->get_by_shortname('medical'));
        $versions->restore($version->id);
        $this->assertSame('enterprise', (new preset_manager())->get_site_preset()->get_shortname());
    }

    /**
     * Versions from before every feature had a switch can still be published.
     */
    public function test_versions(): void {
        global $CFG, $DB;

        require_once("{$CFG->libdir}/upgradelib.php");
        require_once("{$CFG->dirroot}/local/kenda/db/upgrade.php");
        $this->resetAfterTest();
        $manager = new version_manager();
        $manager->change('Old', fn() => null);
        [$version] = $manager->get_versions();
        $data = $version->data;
        $names = array_keys(features::DEFAULTS);
        $data['additions'] = array_diff_key($data['additions'], array_flip($names)) + [
            'home' => '1', 'weeklygoal' => '0', 'celebrate' => '1', 'simpleview' => '1',
            'studios' => 'quiz,assign,reader,course,form',
        ];
        $DB->set_field('local_kenda_drafts', 'snapshotjson', json_encode($data), ['id' => $version->id]);
        set_config('version', 2026122303, 'local_kenda');

        $this->assertTrue(xmldb_local_kenda_upgrade(2026122303));
        $manager->restore($version->id);
        $enabled = array_combine($names, array_map(features::is_enabled(...), $names));
        $this->assertSame(
            ['weeklygoal' => false, 'simpleview' => true, 'studio_forum' => false],
            array_diff_assoc($enabled, features::DEFAULTS),
        );
        $this->assertSame('', features::get_choice('home'));
        $this->assertArrayNotHasKey('studios', $manager->get_versions()[0]->data['additions']);
    }
}
