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

namespace local_kenda\local\studio;

use context_user;
use local_kenda\event\version_published;
use local_kenda\local\config_log;
use local_kenda\local\logo_store;
use local_kenda\local\look;
use local_kenda\local\node;
use local_kenda\local\node_manager;
use local_kenda\local\preset_manager;
use local_kenda\local\simple_rules;
use local_kenda\local\visibility;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the draft and the versions of the configuration.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(version_manager::class)]
#[CoversClass(version::class)]
#[CoversClass(version_published::class)]
#[CoversClass(site_section::class)]
#[CoversClass(start_section::class)]
#[CoversClass(additions_section::class)]
#[CoversClass(categories_section::class)]
#[CoversClass(navigation_section::class)]
#[CoversClass(simple_section::class)]
#[CoversClass(preset_reference::class)]
#[CoversClass(studio_exception::class)]
#[CoversClass(config_log::class)]
#[CoversClass(logo_store::class)]
#[CoversClass(look::class)]
final class version_manager_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }


    /**
     * Changes the look of the site in the draft.
     *
     * @param array $data What to change.
     * @return version|null The draft.
     */
    private function change_look(array $data): ?version {
        $manager = new version_manager();
        $draft = $manager->get_draft();
        $old = $manager->get_section('site', $draft);
        unset($old['config']);
        return $manager->save_draft('site', $data + $old, $draft?->get_hash() ?? '');
    }

    /**
     * Creates a logo that is a day old.
     *
     * @param string $content Content of the file.
     * @param string[] $used Logos that are in use.
     * @return string The logo.
     */
    private function create_logo(string $content, array $used = []): string {
        global $USER;

        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'logo.png',
        ], $content);
        $logo = logo_store::save($draftid, '');
        // A logo that was just uploaded is never deleted.
        logo_store::delete_unused($used);
        $file = logo_store::get_file($logo);
        $this->assertNotNull($file);
        $file->set_timemodified(time() - DAYSECS);
        return $logo;
    }

    /**
     * A draft changes nothing on the site before it is published. What is the same as on the site needs no draft.
     */
    public function test_draft(): void {
        $manager = new version_manager();
        $this->assertNull($manager->get_draft());

        $draft = $this->change_look(['primary' => '#123456', 'preset' => 'medical']);
        $this->assertSame(['Preset', 'Brand colour'], $manager->get_changes($draft));
        $this->assertSame('', (string) get_config('theme_kenda', 'brandcolor'));
        $this->assertSame('university', (new preset_manager())->get_site_preset()->get_shortname());
        $this->assertSame([], $manager->get_versions());

        $start = ['quietdays' => 5] + $manager->get_section('start', $draft);
        $draft = $manager->save_draft('start', $start, $draft->get_hash());
        $this->assertCount(3, $manager->get_changes($draft));

        $draft = $this->change_look(['primary' => '', 'preset' => 'university']);
        $this->assertSame(['Days without a visit, from which a person is worth a look'], $manager->get_changes($draft));
        $this->assertNull($manager->save_draft('start', ['quietdays' => 10] + $start, $draft->get_hash()));
        $this->assertNull($manager->get_draft());
    }

    /**
     * Nobody overwrites what somebody else saved in the meantime.
     */
    public function test_conflict(): void {
        $this->change_look(['primary' => '#123456']);
        $manager = new version_manager();
        try {
            $manager->save_draft('site', ['primary' => '#654321'], '');
            $this->fail('The draft was overwritten');
        } catch (studio_exception $e) {
            $this->assertStringContainsString('Somebody else', $e->getMessage());
        }
        $this->assertSame('#123456', $manager->get_draft()->data['site']['primary']);

        // Nobody publishes what they have not seen.
        $seen = $manager->get_draft()->get_hash();
        $this->change_look(['primary' => '#222222']);
        try {
            $manager->publish('', $seen);
            $this->fail('The draft was published');
        } catch (studio_exception $e) {
            $this->assertStringContainsString('Somebody else', $e->getMessage());
        }
        $this->assertSame('', (string) get_config('theme_kenda', 'brandcolor'));
        $manager->discard_draft();
        $this->assertNull($manager->get_draft());
        $this->expectException(studio_exception::class);
        $manager->publish();
    }

    /**
     * Publishing changes the site, keeps the state from before as a version, and is in the logs.
     */
    public function test_publish_and_restore(): void {
        global $DB, $USER;

        $manager = new version_manager();
        $this->change_look(['primary' => '#123456', 'preset' => 'medical', 'radius' => '0', 'font' => 'serif']);
        $sink = $this->redirectEvents();
        $manager->publish('First');
        $events = array_values(array_filter($sink->get_events(), fn($event) => $event instanceof version_published));
        $sink->close();

        $this->assertNull($manager->get_draft());
        $this->assertSame('#123456', get_config('theme_kenda', 'brandcolor'));
        $this->assertSame('0', get_config('theme_kenda', 'radius'));
        $this->assertSame('medical', (new preset_manager())->get_site_preset()->get_shortname());
        $this->assertTrue($DB->record_exists('config_log', ['plugin' => 'theme_kenda', 'name' => 'brandcolor']));

        [$first, $before] = $manager->get_versions();
        $this->assertSame(['First', version::PUBLISHED, (int) $USER->id], [$first->label, $first->status, $first->userid]);
        $this->assertSame([version::ARCHIVED, 0], [$before->status, $before->userid]);
        $this->assertCount(1, $events);
        $this->assertEquals($first->id, $events[0]->objectid);
        $this->assertStringContainsString('published a new version', $events[0]->get_description());
        $this->assertStringContainsString('section=versions', $events[0]->get_url()->out(false));

        $manager->restore($before->id);
        $this->assertSame('', get_config('theme_kenda', 'brandcolor'));
        $this->assertSame('university', (new preset_manager())->get_site_preset()->get_shortname());
        // Nothing was changed elsewhere, so there is only the new version.
        $this->assertCount(3, $manager->get_versions());
        $this->assertStringStartsWith('Back to ', $manager->get_versions()[0]->label);
    }

    /**
     * A version has everything, also what other pages change at once. What is gone comes back.
     */
    public function test_everything_comes_back(): void {
        $generator = $this->getDataGenerator();
        [$first, $second, $third] = array_map(fn() => (int) $generator->create_category()->id, range(1, 3));
        $presets = new preset_manager();
        $nodes = new node_manager();
        $manager = new version_manager();

        $music = $presets->import('{"schema": 1, "shortname": "music", "name": "Music", "tokens": {"primary": "#111111"}}');
        $presets->assign($music, $first, new look(accent: '#222222', layout: 'plain'));
        $presets->assign($presets->get_by_shortname('medical'), $second);
        $parent = $nodes->save(new node(0, node::HEADER, 'Campus', '/a.php'));
        $nodes->save(new node(0, node::HEADER, 'Map', '/b.php', visibility: new visibility([5]), parentid: $parent, newtab: true));
        (new simple_rules([$first], []))->save();
        $manager->change('Full', fn() => null);
        $version = $manager->get_versions()[0];
        $state = $manager->read();

        $presets->unassign($first);
        $presets->delete($music);
        $presets->assign($presets->get_by_shortname('enterprise'), $third);
        \core_course_category::get($second)->delete_full(false);
        $nodes->delete($nodes->get($parent));
        (new simple_rules([], []))->save();

        $manager->restore($version->id);
        unset($state['categories'][$second]);
        $this->assertSame([], version::compare($state, $manager->read()));
        $this->assertSame('#111111', $presets->get_category_preset("/{$first}")->get_tokens()->primary);
        $this->assertSame('plain', $presets->get_category_look("/{$first}")->layout);
        $this->assertCount(2, $nodes->get_all());
        // What was changed on other pages is kept as a version before it is replaced.
        $this->assertCount(4, $manager->get_versions());
    }

    /**
     * If something goes wrong, nothing is changed.
     */
    public function test_failure(): void {
        $this->preventResetByRollback();
        $manager = new version_manager();
        try {
            $manager->change('Broken', function (): void {
                config_log::set('theme_kenda', 'brandcolor', '#123456');
                throw new \coding_exception('Broken');
            });
            $this->fail('There was no exception');
        } catch (\coding_exception $e) {
            $this->assertStringContainsString('Broken', $e->getMessage());
        }
        $this->assertSame('', (string) get_config('theme_kenda', 'brandcolor'));
        $this->assertSame([], $manager->get_versions());
    }

    /**
     * Only the last versions are kept, with their logos.
     */
    public function test_limit_and_logos(): void {
        $manager = new version_manager();
        $old = $this->create_logo('old');
        $this->change_look(['logo' => $old]);
        $this->assertNotNull(logo_store::get_file($old));
        $manager->publish();
        $this->assertStringContainsString('/local_kenda/logo/', logo_store::get_url($old)->out(false));

        $new = $this->create_logo('new', [$old]);
        $this->change_look(['logo' => $new]);
        $manager->publish();
        $this->assertNotNull(logo_store::get_file($old));

        foreach (range(1, version_manager::LIMIT) as $number) {
            $manager->change("Version {$number}", fn() => config_log::set('theme_kenda', 'radius', (string) $number));
        }
        $this->assertCount(version_manager::LIMIT, $manager->get_versions());
        $this->assertNull(logo_store::get_file($old));
        $this->assertNotNull(logo_store::get_file($new));

        $unused = $this->create_logo('unused', [$new]);
        $this->change_look(['logo' => $unused]);
        $manager->discard_draft();
        $this->assertNull(logo_store::get_file($unused));
        $this->assertNull(logo_store::get_url(''));
    }

    /**
     * Switches for the additions are settings of the theme, one is of this plugin.
     */
    public function test_additions(): void {
        $manager = new version_manager();
        $old = $manager->get_section('additions', null);
        $this->assertSame(['', '', '1'], [$old['home'], $old['studio_forum'], $old['admintools']]);

        $data = ['home' => '0', 'studio_forum' => '0', 'stagemodes' => '{"page":"off"}', 'admintools' => '0'] + $old;
        $manager->save_draft('additions', $data, '');
        $manager->publish();
        $this->assertSame('0', get_config('theme_kenda', 'home'));
        $this->assertFalse(\theme_kenda\local\studios::is_enabled('forum'));
        $this->assertFalse(\theme_kenda\local\stage_modes::has_button('page'));
        $this->assertFalse(additions_section::has_admin_tools());
        $this->assertSame([], version::compare(['additions' => $data], $manager->read()));
    }
}
