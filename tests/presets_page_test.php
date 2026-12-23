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

use local_kenda\form\category_form;
use local_kenda\form\import_form;
use local_kenda\local\preset_exception;
use local_kenda\local\preset_manager;
use local_kenda\local\studio\version_manager;
use local_kenda\output\presets_page;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the page with the presets.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(presets_page::class)]
#[CoversClass(category_form::class)]
#[CoversClass(import_form::class)]
final class presets_page_test extends \advanced_testcase {
    /**
     * The page needs the capability for the whole site.
     *
     * @param string $role The role of the person in the system, or in a course for teachers.
     * @param bool $expected Whether the person can open the page.
     */
    #[DataProvider('access_provider')]
    public function test_access(string $role, bool $expected): void {
        global $CFG;

        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        if ($role === 'manager') {
            $this->getDataGenerator()->role_assign($role, $user->id);
        } else if ($role !== '') {
            $this->getDataGenerator()->enrol_user($user->id, $this->getDataGenerator()->create_course()->id, $role);
        }
        $this->setUser($user);

        $page = admin_get_root(true, false)->locate('local_kenda_presets');
        $this->assertSame($expected, $page && $page->check_access());
    }

    /**
     * Data for test_access().
     *
     * @return array
     */
    public static function access_provider(): array {
        return [
            'nobody in particular' => ['', false],
            'student' => ['student', false],
            'non-editing teacher' => ['teacher', false],
            'teacher' => ['editingteacher', false],
            'manager' => ['manager', true],
        ];
    }

    /**
     * An uploaded file is checked in the form.
     *
     * @param string $fixture The file.
     * @param string|null $error Part of the expected message.
     */
    #[DataProvider('import_provider')]
    public function test_import_form(string $fixture, ?string $error): void {
        global $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => $fixture,
        ], __DIR__ . "/fixtures/{$fixture}");
        import_form::mock_submit(['presetfile' => $draftid, 'replace' => 0]);

        $form = new import_form();
        $this->assertSame($error === null, $form->is_validated());
        if ($error === null) {
            $this->assertStringContainsString('Music school', $form->get_file_content('presetfile'));
        } else {
            $this->assertStringContainsString($error, $form->render());
        }
    }

    /**
     * Data for test_import_form().
     *
     * @return array
     */
    public static function import_provider(): array {
        return [
            'preset' => ['music.json', null],
            'preset with a mistake' => ['broken.json', 'tokens.primary'],
        ];
    }

    /**
     * The page tells which preset is used where, and what can be done.
     */
    public function test_export_for_template(): void {
        global $OUTPUT;

        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category(['name' => 'Arts & crafts']);
        $manager = new preset_manager();
        $custom = $manager->import(file_get_contents(__DIR__ . '/fixtures/music.json'));
        $manager->assign($manager->get_by_shortname('medical'), (int) $category->id);

        $url = new moodle_url('/local/kenda/presets.php');
        $forms = [new category_form(null, ['presets' => $manager->get_all()]), new import_form()];
        $data = (new presets_page($manager, $url, ...$forms))->export_for_template($OUTPUT);

        $presets = array_column($data['presets'], null, 'name');
        $this->assertCount(7, $presets);
        $this->assertTrue($presets['University']['current']);
        $this->assertSame([], $presets['University']['switches']);
        $this->assertSame([
            'Switches off: Goal for the week',
            'Switches on: Simple view, Pictures beside the next step',
        ], $presets['Kids']['switches']);
        $this->assertFalse($presets['University']['candelete']);
        $this->assertFalse($presets['Music school']['current']);
        $this->assertTrue($presets['Music school']['candelete']);
        $this->assertSame('Arts &amp; crafts', $data['categories'][0]['name']);
        $this->assertSame('Medicine and labs', $data['categories'][0]['preset']);
        $this->assertFalse($data['settingswin']);

        // A corner radius of 0 is a setting as well.
        set_config('radius', '0', 'theme_kenda');
        $data = (new presets_page($manager, $url, ...$forms))->export_for_template($OUTPUT);
        $this->assertTrue($data['settingswin']);

        // The buttons do what they say.
        presets_page::run_action($manager, 'apply', $custom->id);
        $this->assertSame($custom->id, $manager->get_site_preset()->id);
        presets_page::run_action($manager, 'remove', (int) $category->id);
        $this->assertFalse($manager->has_category_presets());
        presets_page::run_action($manager, 'apply', $manager->get_by_shortname('university')->id);
        presets_page::run_action($manager, 'delete', $custom->id);
        $this->assertCount(6, $manager->get_all());
    }

    /**
     * Without the capability to publish, nothing on the page changes the look of the site.
     *
     * @param bool $canpublish Whether the person may publish.
     */
    #[DataProvider('publish_provider')]
    public function test_publish(bool $canpublish): void {
        global $OUTPUT, $USER;

        $this->resetAfterTest();
        $manager = new preset_manager();
        $file = __DIR__ . '/fixtures/music.json';
        $custom = $manager->import(file_get_contents($file));
        $context = \context_system::instance();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/kenda:managepresets', CAP_ALLOW, $roleid, $context);
        assign_capability('local/kenda:publish', $canpublish ? CAP_ALLOW : CAP_PREVENT, $roleid, $context);
        $user = $this->getDataGenerator()->create_user();
        role_assign($roleid, $user->id, $context);
        $this->setUser($user);

        $forms = [new category_form(null, ['presets' => $manager->get_all()]), new import_form()];
        $page = new presets_page($manager, new moodle_url('/local/kenda/presets.php'), ...$forms);
        $html = $OUTPUT->render_from_template('local_kenda/presets_page', $page->export_for_template($OUTPUT));
        $this->assertSame($canpublish, str_contains($html, 'value="apply"'));
        $this->assertSame(!$canpublish, str_contains($html, 'Only people who may publish'));

        // A file may replace a preset that the site does not use.
        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'music.json',
        ], $file);
        import_form::mock_submit(['presetfile' => $draftid, 'replace' => 1]);
        $this->assertTrue((new import_form())->is_validated());

        $manager->assign($custom);
        $form = new import_form();
        $this->assertFalse($form->is_validated());
        $this->assertSame($canpublish, str_contains($form->render(), 'would change at once here: the whole site'));
        import_form::mock_submit(['presetfile' => $draftid, 'replace' => 1, 'replaceused' => 1]);
        $this->assertSame($canpublish, (new import_form())->is_validated());
        import_form::mock_submit(['presetfile' => $draftid, 'replace' => 0]);
        $this->assertTrue((new import_form())->is_validated());

        if (!$canpublish) {
            $this->expectException(\required_capability_exception::class);
        }
        presets_page::run_action($manager, 'apply', $manager->get_by_shortname('medical')->id);
        $this->assertSame('medical', $manager->get_site_preset()->get_shortname());
    }

    /**
     * A category can take the permission away. Its look then stays.
     */
    public function test_remove_needs_category(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $manager = new preset_manager();
        $manager->assign($manager->get_by_shortname('medical'), (int) $category->id);
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/kenda:managepresets', CAP_ALLOW, $roleid, \context_system::instance());
        assign_capability('local/kenda:managepresets', CAP_PROHIBIT, $roleid, \context_coursecat::instance($category->id));
        $user = $this->getDataGenerator()->create_user();
        role_assign($roleid, $user->id, \context_system::instance());
        $this->setUser($user);

        $this->expectException(\required_capability_exception::class);
        presets_page::run_action($manager, 'remove', (int) $category->id);
    }

    /**
     * A preset that the draft uses is not deleted, and only those who may publish replace it.
     */
    public function test_preset_in_draft(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $manager = new preset_manager();
        $custom = $manager->import(file_get_contents(__DIR__ . '/fixtures/music.json'));
        $versions = new version_manager();
        $data = ['preset' => $custom->get_shortname()] + $versions->get_section('site', null);
        unset($data['config']);
        $versions->save_draft('site', $data, '');
        $this->assertTrue($versions->has_in_draft($custom->get_shortname()));
        $this->assertFalse($versions->has_in_draft('medical'));

        try {
            $manager->delete($custom);
            $this->fail('The preset was deleted');
        } catch (preset_exception $e) {
            $this->assertStringContainsString('still used', $e->getMessage());
        }
        $versions->discard_draft();
        $manager->delete($custom);
        $this->assertCount(6, $manager->get_all());
    }

    /**
     * Only a preset that switches Simple view on has a warning, with the number of people.
     */
    public function test_simple_view_warning(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        foreach ([[], [], ['suspended' => 1]] as $record) {
            $generator->enrol_user($generator->create_user($record)->id, $course->id);
        }
        $manager = new preset_manager();
        $output = $PAGE->get_renderer('core');
        $get = function () use ($manager, $output): array {
            $forms = [new category_form(null, ['presets' => $manager->get_all()]), new import_form()];
            $page = new presets_page($manager, new moodle_url('/local/kenda/presets.php'), ...$forms);
            return array_filter(array_column($page->export_for_template($output)['presets'], 'warning', 'name'));
        };
        $warnings = $get();
        $this->assertSame(['Kids'], array_keys($warnings));
        $this->assertStringContainsString('Warning:', $warnings['Kids']);
        $this->assertStringContainsString('up to 2 people', $warnings['Kids']);

        // The decision of the site counts more than the preset.
        set_config('simpleview', '0', 'theme_kenda');
        $this->assertSame([], $get());
    }

    /**
     * Data for test_publish().
     *
     * @return array
     */
    public static function publish_provider(): array {
        return ['may publish' => [true], 'may not publish' => [false]];
    }
}
