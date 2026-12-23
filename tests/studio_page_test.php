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

use local_kenda\form\additions_form;
use local_kenda\form\look_form;
use local_kenda\form\start_form;
use local_kenda\local\logo_store;
use local_kenda\local\preset_manager;
use local_kenda\local\start_rules;
use local_kenda\local\studio\additions_section;
use local_kenda\local\studio\version_manager;
use local_kenda\output\look_sample;
use local_kenda\output\studio_page;
use local_kenda\output\studio_tabs;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_kenda\local\features;

/**
 * Tests for the pages of the Studio.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(studio_page::class)]
#[CoversClass(studio_tabs::class)]
#[CoversClass(look_sample::class)]
#[CoversClass(look_form::class)]
#[CoversClass(start_form::class)]
#[CoversClass(additions_form::class)]
#[CoversClass(additions_section::class)]
#[CoversClass(start_rules::class)]
final class studio_page_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }


    /**
     * Creates a person with a role.
     *
     * @param string $role manager, designer (a role of the site's own making), editingteacher or student.
     */
    private function log_in(string $role): void {
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        if ($role === 'designer') {
            $roleid = $generator->create_role(['shortname' => 'designer']);
            assign_capability('local/kenda:managepresets', CAP_ALLOW, $roleid, \context_system::instance());
            $generator->role_assign($roleid, $user->id);
        } else if ($role === 'manager') {
            $generator->role_assign($role, $user->id);
        } else {
            $generator->enrol_user($user->id, $generator->create_course()->id, $role);
        }
        $this->setUser($user);
    }

    /**
     * Data for test_access().
     *
     * @return array
     */
    public static function access_provider(): array {
        $all = ['Look', 'Start pages', 'Additions', 'Presets', 'Navigation', 'Simple view', 'Versions'];
        return [
            'manager' => ['manager', $all, true],
            'own role' => ['designer', array_values(array_diff($all, ['Navigation', 'Simple view'])), false],
            'teacher' => ['editingteacher', [], false],
            'student' => ['student', [], false],
        ];
    }

    /**
     * People see the pages that they may open, and only some may publish.
     *
     * @param string $role The role.
     * @param string[] $tabs The pages.
     * @param bool $canpublish Whether the person may publish.
     */
    #[DataProvider('access_provider')]
    public function test_access(string $role, array $tabs, bool $canpublish): void {
        global $CFG, $PAGE;

        require_once($CFG->libdir . '/adminlib.php');
        $manager = new version_manager();
        $manager->save_draft('start', ['missing' => 3] + $manager->get_section('start', null), '');
        $this->log_in($role);
        $output = $PAGE->get_renderer('core');

        $page = admin_get_root(true, false)->locate('local_kenda_studio');
        $this->assertSame((bool) $tabs, $page && $page->check_access());
        $this->assertSame($tabs, array_column((new studio_tabs('look'))->export_for_template($output)['tabs'], 'title'));
        $data = (new studio_page($manager, 'versions'))->export_for_template($output);
        $this->assertSame($canpublish, $data['canpublish']);
        $this->assertCount(1, $data['draft']['changes']);

        if (!$canpublish) {
            $this->expectException(\required_capability_exception::class);
        }
        $this->assertStringContainsString('published', studio_page::run_action(
            $manager,
            'publish',
            0,
            ' Mine ',
            $data['draft']['hash'],
        ));
        [$version] = (new studio_page($manager, 'versions'))->export_for_template($output)['versions'];
        $this->assertSame(['Mine', true, false], [$version['name'], $version['current'], $version['canrestore']]);
        set_config('home', '0', 'theme_kenda');
        [$version] = (new studio_page($manager, 'versions'))->export_for_template($output)['versions'];
        $this->assertTrue($version['canrestore']);
    }

    /**
     * A draft that switches Simple view on has a warning, others have none.
     */
    public function test_simple_view_warning(): void {
        global $PAGE;

        $output = $PAGE->get_renderer('core');
        $manager = new version_manager();
        $save = function (string $section, array $data) use ($manager, $output): string {
            $draft = $manager->get_draft();
            $manager->save_draft($section, $data + $manager->get_section($section, $draft), $draft?->get_hash() ?? '');
            return (new studio_page($manager, 'look'))->export_for_template($output)['draft']['warning'];
        };
        $this->assertSame('', $save('site', ['preset' => 'medical']));
        $this->assertStringContainsString('Simple view', $save('site', ['preset' => 'kids']));
        $this->assertSame('', $save('additions', ['simpleview' => '0']));
        $this->assertStringContainsString('Simple view', $save('additions', ['simpleview' => '1']));
    }

    /**
     * The form for the start pages names the roles that see how others are doing.
     */
    public function test_telemetry_roles(): void {
        start_form::mock_submit([]);
        $html = (new start_form())->render();
        $this->assertStringContainsString('Roles that see this in their courses', $html);
        $this->assertStringContainsString('Non-editing teacher', $html);
        $this->assertStringNotContainsString('Student', $html);
    }

    /**
     * An action that does not exist is refused.
     */
    public function test_unknown_action(): void {
        $this->expectException(\moodle_exception::class);
        studio_page::run_action(new version_manager(), 'other');
    }

    /**
     * The name of a preset is a text in both forms, whatever a file has in it.
     */
    public function test_name_of_preset_is_text(): void {
        $manager = new preset_manager();
        $manager->import(json_encode([
            'schema' => 1, 'shortname' => 'evil',
            'name' => '&lt;/option&gt;&lt;/select&gt;&lt;img src=x onerror=alert(1)&gt;',
        ]));
        $custom = ['presets' => $manager->get_all(), 'iscategory' => false];
        foreach ([new look_form(null, $custom), new \local_kenda\form\category_form(null, $custom)] as $form) {
            $html = $form->render();
            $this->assertStringNotContainsString('<img src=x', $html);
            $this->assertStringContainsString('onerror=alert(1)', $html);
        }
    }

    /**
     * A logo that is too large is refused, also if the browser did not check it.
     */
    public function test_large_logo(): void {
        global $USER;

        $custom = ['presets' => (new preset_manager())->get_all(), 'iscategory' => false];
        foreach ([logo_store::MAX_BYTES => true, logo_store::MAX_BYTES + 1 => false] as $size => $expected) {
            $draftid = file_get_unused_draft_itemid();
            get_file_storage()->create_file_from_string([
                'contextid' => \context_user::instance($USER->id)->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftid,
                'filepath' => '/',
                'filename' => 'logo.png',
            ], str_repeat('a', $size));
            look_form::mock_submit([
                'preset' => 'medical', 'primary' => '', 'accent' => '', 'radius' => '', 'font' => '', 'hash' => '',
                'logo' => $draftid,
            ]);
            $this->assertSame($expected, (new look_form(null, $custom))->is_validated());
        }
    }

    /**
     * The form for the look accepts colours only.
     */
    public function test_look_form(): void {
        $custom = ['presets' => (new preset_manager())->get_all(), 'iscategory' => false];
        $data = ['preset' => 'medical', 'accent' => '', 'radius' => '8', 'font' => 'clear', 'hash' => ''];
        look_form::mock_submit(['primary' => 'red; }'] + $data);
        $form = new look_form(null, $custom);
        $this->assertNull($form->get_look(''));
        $this->assertStringContainsString('Enter a colour', $form->render());

        look_form::mock_submit(['primary' => '#123456', 'logo' => file_get_unused_draft_itemid()] + $data);
        $look = (new look_form(null, $custom))->get_look('');
        unset($data['hash']);
        $this->assertEquals(['primary' => '#123456', 'logo' => ''] + $data, $look);

        $form = new look_form(null, ['iscategory' => true] + $custom);
        $form->set_look(['preset' => '']);
        $html = $form->render();
        $this->assertStringContainsString('Layout of the course page', $html);
        $this->assertStringNotContainsString('name="font"', $html);
    }

    /**
     * The sample knows the look of every preset.
     */
    public function test_sample(): void {
        global $PAGE;

        $presets = new preset_manager();
        $sample = new look_sample($presets->get_all(), $presets->get_by_shortname('medical'));
        $looks = json_decode($sample->export_for_template($PAGE->get_renderer('core'))['looks'], true);
        $this->assertSame(['#0f766e', 'Rotations and labs'], [$looks['']['primary'], $looks['medical']['courses']]);
        $this->assertCount(7, $looks);
    }

    /**
     * Cards can be chosen for each space. Without a choice, they are those of the preset.
     */
    public function test_start_form(): void {
        $sent = [
            'own_learning' => 0, 'own_teaching' => 1, 'teaching_0' => 'stuck', 'teaching_1' => '', 'teaching_2' => 'grading',
            'teaching_3' => 'stuck', 'own_admin' => 1, 'quietdays' => 14, 'missing' => 4, 'stoppedpeople' => 5,
            'stoppeddays' => 21, 'hash' => 'abc',
        ];
        start_form::mock_submit($sent);
        $form = new start_form();
        $rules = $form->get_rules();
        $this->assertSame(['teaching' => ['stuck', 'grading'], 'admin' => []], $rules->cards);
        $this->assertSame([14, 4, 5, 21], array_values($rules->numbers));
        $this->assertSame('abc', $form->get_hash());

        $rules->save();
        $this->assertEquals($rules, start_rules::load());
        $this->assertSame(['stuck', 'grading'], local\decks::get_cards('teaching'));
        $this->assertSame([], local\decks::get_cards('admin'));
        $this->assertSame(['deadlines', 'grades', 'courses', 'goal'], local\decks::get_cards('learning'));
        $this->assertSame(14, start_rules::get_number('quietdays'));
        set_config('quietdays', '999', 'local_kenda');
        $this->assertSame(10, start_rules::get_number('quietdays'));
    }

    /**
     * The form for the additions keeps what it cannot show.
     */
    public function test_additions_form(): void {
        global $DB;

        $DB->set_field('modules', 'visible', 0, ['name' => 'wiki']);
        // This preset has Simple view for everybody, and no weekly goal.
        $defaults = ['simpleview' => true, 'weeklygoal' => false] + features::DEFAULTS;
        $names = array_keys($defaults);
        $old = ['home' => '1', 'notices' => '0', 'stagemodes' => '{"wiki":"off","book":"off"}'] + array_fill_keys($names, '');
        additions_form::mock_submit([
            'weeklygoal' => 0, 'simpleview' => 0, 'studio_assign' => 0, 'notices' => 1, 'admintools' => 1,
            'courselayout' => 'plain', 'modules' => ['page'], 'hash' => '',
        ] + array_fill_keys($names, 1));
        $data = (new additions_form(null, ['defaults' => $defaults]))->get_additions($old);
        // What nobody touched stays as it was, and what is as in the preset again follows it.
        $changed = ['home' => '1', 'simpleview' => '0', 'studio_assign' => '0', 'pictures' => '1'];
        $this->assertEquals($changed + [
            'admintools' => '1', 'courselayout' => 'plain', 'stagemodes' => '{"page":"off","wiki":"off"}',
        ] + array_fill_keys($names, ''), $data);

        additions_form::mock_submit([]);
        $form = new additions_form(null, ['defaults' => $defaults]);
        $form->set_additions($data, 'abc');
        $html = $form->render();
        $this->assertStringContainsString('value="abc"', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="celebrate"[^>]*\bchecked/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="weeklygoal"[^>]*\bchecked/', $html);
    }

    /**
     * The features follow the preset of the site, or the one in the draft, until the site decides something else.
     */
    public function test_features_of_preset(): void {
        $manager = new preset_manager();
        $config = json_encode([
            'schema' => 1, 'shortname' => 'quiet', 'name' => 'Quiet', 'features' => ['celebrate' => false, 'simpleview' => true],
        ]);
        $preset = $manager->import($config);
        $this->assertTrue(features::is_enabled('celebrate'));
        $this->assertFalse(additions_section::get_defaults(['preset' => 'quiet', 'config' => null])['celebrate']);
        $this->assertSame(features::DEFAULTS, additions_section::get_defaults(['preset' => 'gone', 'config' => null]));

        $manager->assign($preset);
        $this->assertFalse(features::is_enabled('celebrate'));
        $this->assertTrue(features::is_enabled('simpleview'));
        $this->assertTrue(features::is_enabled('home'));

        set_config('celebrate', '1', 'theme_kenda');
        $this->assertTrue(features::is_enabled('celebrate'));
    }
}
