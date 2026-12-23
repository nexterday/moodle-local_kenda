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

use context_coursecat;
use context_system;
use local_kenda\event\preset_assigned;
use local_kenda\event\preset_deleted;
use local_kenda\event\preset_imported;
use local_kenda\event\preset_unassigned;
use local_kenda\observer;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for storing presets and choosing one.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(preset_manager::class)]
#[CoversClass(preset::class)]
#[CoversClass(observer::class)]
#[CoversClass(preset_assigned::class)]
#[CoversClass(preset_unassigned::class)]
#[CoversClass(preset_imported::class)]
#[CoversClass(preset_deleted::class)]
final class preset_manager_test extends \advanced_testcase {
    /** @var string A preset file. */
    private const FILE = '{"schema": 1, "shortname": "music", "name": "Music & arts", "terminology": {"courses": "Lessons"}}';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Returns whether the stylesheet has to be compiled again since the last call.
     *
     * The number is read from the database, because PHPUnit fixes the one in $CFG.
     *
     * @return bool
     */
    private function has_new_stylesheet(): bool {
        global $DB;

        $changed = (int) $DB->get_field('config', 'value', ['name' => 'themerev']) !== 1;
        $DB->set_field('config', 'value', 1, ['name' => 'themerev']);
        return $changed;
    }

    /**
     * After the installation the six presets are there, and University is used.
     */
    public function test_installation(): void {
        $manager = new preset_manager();
        $presets = $manager->get_all();

        $names = array_map(fn(preset $preset) => $preset->get_shortname(), array_values($presets));
        $this->assertEqualsCanonicalizing(['kids', 'school', 'university', 'training', 'enterprise', 'medical'], $names);
        $this->assertSame([], array_filter($presets, fn(preset $preset) => !$preset->builtin));

        $site = $manager->get_site_preset();
        $this->assertSame('university', $site->get_shortname());
        $this->assertSame('University', $site->get_name());
        $this->assertSame('Higher education', $site->get_industry());
        $this->assertSame('Instructor', $site->get_term('teacher'));
        $this->assertSame('#2563eb', $site->get_tokens()->primary);
        $this->assertFalse($manager->has_category_presets());
    }

    /**
     * A category uses its own preset, otherwise the one of the nearest category above it.
     */
    public function test_category(): void {
        $generator = $this->getDataGenerator();
        $top = $generator->create_category();
        $middle = $generator->create_category(['parent' => $top->id]);
        $bottom = $generator->create_category(['parent' => $middle->id]);
        $other = $generator->create_category();
        $manager = new preset_manager();
        $manager->assign($manager->get_by_shortname('enterprise'));
        $this->assertFalse($manager->has_category_presets());

        $manager->assign($manager->get_by_shortname('medical'), (int) $top->id);
        $this->assertTrue($manager->has_category_presets());
        $this->assertSame('medical', $manager->get_category_preset($bottom->path)->get_shortname());
        $this->assertNull($manager->get_category_preset($other->path));
        $this->assertNull($manager->get_category_preset(''));

        $manager->assign($manager->get_by_shortname('school'), (int) $middle->id);
        $this->assertSame('medical', $manager->get_category_preset($top->path)->get_shortname());
        $this->assertSame('school', $manager->get_category_preset($bottom->path)->get_shortname());

        // The site is not affected, and another manager sees the same.
        $this->assertSame('enterprise', (new preset_manager())->get_site_preset()->get_shortname());

        $manager->unassign((int) $middle->id);
        $this->assertSame('medical', $manager->get_category_preset($bottom->path)->get_shortname());
    }

    /**
     * There is one preset for each place, and the stylesheet is compiled again only if the site changes.
     */
    public function test_assign(): void {
        global $DB;

        $category = $this->getDataGenerator()->create_category();
        $manager = new preset_manager();
        $medical = $manager->get_by_shortname('medical');
        $this->has_new_stylesheet();

        $sink = $this->redirectEvents();
        $manager->assign($medical, (int) $category->id);
        $this->assertFalse($this->has_new_stylesheet());
        $manager->assign($manager->get_by_shortname('enterprise'));
        $manager->assign($medical);
        $this->assertTrue($this->has_new_stylesheet());
        $events = $sink->get_events();
        $sink->close();

        $this->assertSame(2, $DB->count_records('local_kenda_assignments'));
        $this->assertCount(3, $events);
        $this->assertInstanceOf(preset_assigned::class, $events[0]);
        $this->assertSame(context_coursecat::instance($category->id)->id, $events[0]->contextid);
        $this->assertSame(context_system::instance()->id, $events[2]->contextid);
        $this->assertEquals($medical->id, $events[2]->objectid);
        $this->assertStringContainsString("category with id '{$category->id}'", $events[0]->get_description());
        $this->assertStringContainsString('the site', $events[2]->get_description());
        $this->assertNotEmpty($events[0]->get_name());
        $this->assertNotNull($events[0]->get_url());
    }

    /**
     * A category that does not exist cannot get a preset.
     */
    public function test_assign_unknown_category(): void {
        $manager = new preset_manager();

        $this->expectException(\dml_missing_record_exception::class);
        $manager->assign($manager->get_site_preset(), 999999);
    }

    /**
     * The preset of the site cannot be taken away, and a category without one stays as it is.
     */
    public function test_unassign(): void {
        $category = $this->getDataGenerator()->create_category();
        $manager = new preset_manager();
        $manager->assign($manager->get_by_shortname('medical'));
        $manager->assign($manager->get_by_shortname('medical'), (int) $category->id);

        $sink = $this->redirectEvents();
        $manager->unassign(0);
        $manager->unassign(999999);
        $this->assertSame([], $sink->get_events());
        $this->assertSame('medical', $manager->get_site_preset()->get_shortname());

        $manager->unassign((int) $category->id);
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(preset_unassigned::class, $events[0]);
        $this->assertStringContainsString((string) $category->id, $events[0]->get_description());
    }

    /**
     * Deleting a category or a person takes their data along.
     */
    public function test_deletion(): void {
        global $DB;

        $category = $this->getDataGenerator()->create_category();
        $user = $this->getDataGenerator()->create_user();
        $manager = new preset_manager();
        $manager->assign($manager->get_by_shortname('medical'), (int) $category->id);
        foreach ([$user->id, get_admin()->id] as $userid) {
            $DB->insert_record('local_kenda_user_pins', ['userid' => $userid, 'title' => 'Home', 'url' => '/my/']);
        }

        $category->delete_full(false);
        delete_user($user);

        $this->assertFalse((new preset_manager())->has_category_presets());
        $this->assertSame(1, $DB->count_records('local_kenda_user_pins'));
        $this->assertFalse($DB->record_exists('local_kenda_user_pins', ['userid' => $user->id]));
    }

    /**
     * Importing adds a preset without using it. Names that are taken get a number.
     */
    public function test_import(): void {
        $manager = new preset_manager();

        $sink = $this->redirectEvents();
        $first = $manager->import(self::FILE);
        $second = $manager->import(self::FILE);
        $third = $manager->import(self::FILE);
        $builtin = $manager->import(str_replace('music', 'medical', self::FILE), true);
        $events = $sink->get_events();

        $this->assertSame('music', $first->get_shortname());
        $this->assertSame('music_2', $second->get_shortname());
        $this->assertSame('music_3', $third->get_shortname());
        $this->assertSame('medical_2', $builtin->get_shortname());
        $this->assertCount(10, $manager->get_all());
        $this->assertSame('university', $manager->get_site_preset()->get_shortname());
        $this->assertSame('Medicine and labs', $manager->get_by_shortname('medical')->get_name());

        $this->assertFalse($first->builtin);
        $this->assertSame('Music &amp; arts', $first->get_name());
        $this->assertSame('Lessons', $first->get_term('courses'));
        $this->assertNull($first->get_term('teacher'));

        $this->assertCount(4, $events);
        $this->assertInstanceOf(preset_imported::class, $events[0]);
        $this->assertStringContainsString((string) $first->id, $events[0]->get_description());
    }

    /**
     * A replaced preset stays in use, with its new values.
     */
    public function test_import_replaces(): void {
        $manager = new preset_manager();
        $preset = $manager->import(self::FILE);
        $manager->assign($preset);
        $this->assertSame('Lessons', $manager->get_site_preset()->get_term('courses'));
        $this->has_new_stylesheet();

        $replaced = $manager->import(str_replace('Lessons', 'Classes', self::FILE), true);

        $this->assertSame($preset->id, $replaced->id);
        $this->assertSame('Classes', $manager->get_site_preset()->get_term('courses'));
        $this->assertTrue($this->has_new_stylesheet());
    }

    /**
     * Every preset survives export and import.
     */
    public function test_export(): void {
        $manager = new preset_manager();
        $manager->import(self::FILE);

        foreach ($manager->get_all() as $preset) {
            $copy = $manager->import($preset->export());
            $this->assertSame($preset->get_name(), $copy->get_name());
            $this->assertSame($preset->get_term('courses'), $copy->get_term('courses'));
            $this->assertEquals($preset->get_tokens(), $copy->get_tokens());
            $this->assertSame($preset->config['decks'], $copy->config['decks']);
            $this->assertSame(
                array_column($preset->config['navigation']['items'], 'url'),
                array_column($copy->config['navigation']['items'], 'url'),
            );
        }
    }

    /**
     * Only presets that nobody uses can be deleted.
     */
    public function test_delete(): void {
        $category = $this->getDataGenerator()->create_category();
        $manager = new preset_manager();
        $preset = $manager->import(self::FILE);
        $manager->assign($preset, (int) $category->id);
        try {
            $manager->delete($preset);
            $this->fail('No exception');
        } catch (preset_exception $e) {
            $this->assertSame('errorpresetinuse', $e->errorcode);
        }

        $manager->unassign((int) $category->id);
        $sink = $this->redirectEvents();
        $manager->delete($preset);
        $events = $sink->get_events();
        $this->assertCount(6, $manager->get_all());
        $this->assertCount(1, $events);
        $this->assertInstanceOf(preset_deleted::class, $events[0]);
        $this->assertStringContainsString((string) $preset->id, $events[0]->get_description());

        $this->expectExceptionMessage(get_string('errorpresetbuiltin', 'local_kenda'));
        $manager->delete($manager->get_by_shortname('university'));
    }

    /**
     * An upgrade restores the presets that come with the plugin and leaves the others alone.
     */
    public function test_sync(): void {
        global $DB;

        $manager = new preset_manager();
        $medical = $manager->get_by_shortname('medical');
        $manager->assign($medical);
        $custom = $manager->import(self::FILE);
        $DB->set_field('local_kenda_presets', 'configjson', '{"shortname": "medical"}', ['id' => $medical->id]);

        // An imported preset has the name of one that is new in this version.
        $enterprise = $manager->get_by_shortname('enterprise');
        $DB->set_field('local_kenda_presets', 'builtin', 0, ['id' => $enterprise->id]);

        $manager->sync_builtin();

        $this->assertEquals($medical, $manager->get_site_preset());
        $this->assertEquals($custom, $manager->get_by_shortname('music'));
        $this->assertSame($enterprise->id, $manager->get_by_shortname('enterprise_2')->id);
        $this->assertTrue($manager->get_by_shortname('enterprise')->builtin);
        $this->assertCount(8, $manager->get_all());
    }
}
