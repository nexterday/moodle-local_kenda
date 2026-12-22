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
use local_kenda\local\preset_manager;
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
        $this->assertCount(5, $presets);
        $this->assertTrue($presets['University']['current']);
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
        $this->assertCount(4, $manager->get_all());
    }
}
