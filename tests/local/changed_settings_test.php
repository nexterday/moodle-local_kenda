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

use admin_setting;
use admin_setting_configcheckbox;
use admin_setting_configduration;
use admin_setting_configmulticheckbox;
use admin_setting_configmultiselect;
use admin_setting_configtext;
use admin_setting_configtextarea;
use admin_setting_heading;
use context_system;
use local_kenda\output\admin_hub;
use local_kenda\output\changed_page;
use moodle_page;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the additions to the site administration.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(changed_settings::class)]
#[CoversClass(changed_page::class)]
#[CoversClass(admin_hub::class)]
#[CoversClass(page_additions::class)]
final class changed_settings_test extends \advanced_testcase {
    #[\Override]
    public static function setUpBeforeClass(): void {
        global $CFG;

        require_once($CFG->libdir . '/adminlib.php');
        parent::setUpBeforeClass();
    }

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }


    /**
     * Creates a page of the site administration.
     *
     * @param string $type Type of the page.
     * @param moodle_url $url The address.
     * @return string What Kenda adds.
     */
    private function get_additions(string $type, moodle_url $url): string {
        $page = new moodle_page();
        $page->set_context(context_system::instance());
        $page->set_url($url);
        $page->set_pagetype($type);
        return (new page_additions($page))->get_html();
    }

    /**
     * Settings are compared with their default, whatever type the value has.
     */
    public function test_comparison(): void {
        $choices = ['a' => 'A', 'b' => 'B'];
        $number = 0;
        $create = function (string $class, mixed $default, ...$more) use (&$number): admin_setting {
            $number++;
            return new $class("local_kenda/test{$number}", 'Test', '', $default, ...$more);
        };
        $cases = [
            [$create(admin_setting_configtext::class, 5), '5', '6'],
            [$create(admin_setting_configtextarea::class, "a\nb"), "a\r\nb\r\n", 'a'],
            [$create(admin_setting_configcheckbox::class, ''), '0', '1'],
            [$create(admin_setting_configtext::class, new \lang_string('yes')), 'Yes', 'No'],
            [$create(admin_setting_configmulticheckbox::class, ['a' => 1, 'b' => 0], $choices), 'a', 'a,b'],
            [$create(admin_setting_configmulticheckbox::class, $choices, $choices), 'b,a', 'b'],
            [$create(admin_setting_configmultiselect::class, ['b', 'a'], $choices), 'a,b', 'a'],
            [$create(admin_setting_configduration::class, HOURSECS), (string) HOURSECS, '60'],
        ];
        foreach ($cases as [$setting, $same, $other]) {
            $this->assertFalse(changed_settings::is_changed($setting), $setting->name);
            set_config($setting->name, $same, 'local_kenda');
            $this->assertFalse(changed_settings::is_changed($setting), "{$setting->name}: {$same}");
            set_config($setting->name, $other, 'local_kenda');
            $this->assertTrue(changed_settings::is_changed($setting), "{$setting->name}: {$other}");
        }
        $this->assertFalse(changed_settings::is_changed(new admin_setting_heading('local_kenda/heading', 'A', 'B')));
        $this->assertFalse(changed_settings::is_changed($create(admin_setting_configtext::class, null)));
    }

    /**
     * Pages with changed settings have the button, and the list has them all.
     */
    public function test_changed_settings(): void {
        global $PAGE;

        $url = new moodle_url('/admin/settings.php', ['section' => 'themesettingkenda']);
        $this->assertStringNotContainsString('data-ids', $this->get_additions('admin-setting-themesettingkenda', $url));
        set_config('brandcolor', '#123456', 'theme_kenda');
        admin_get_root(true);
        $html = $this->get_additions('admin-setting-themesettingkenda', $url);
        $this->assertStringContainsString('data-ids="[&quot;admin-brandcolor&quot;', $html);

        $data = (new changed_page(admin_get_root()))->export_for_template($PAGE->get_renderer('core'));
        $page = array_values(array_filter($data['pages'], fn(array $page) => str_contains($page['url'], 'themesettingkenda')))[0];
        $this->assertContains('Brand colour', array_column($page['settings'], 'title'));
        $this->assertStringEndsWith('#admin-brandcolor', $page['settings'][0]['url']);
        $this->assertStringNotContainsString('#123456', json_encode($data));

        set_config('admintools', '0', 'local_kenda');
        $this->assertSame('', $this->get_additions('admin-setting-themesettingkenda', $url));
    }

    /**
     * The overview of the site administration only has what the person can open.
     */
    public function test_hub(): void {
        global $PAGE;

        $output = $PAGE->get_renderer('core');
        $cards = (new admin_hub(admin_get_root(true)))->export_for_template($output)['cards'];
        $this->assertSame(['users', 'courses', 'grades', 'modules', 'appearance', 'server'], array_column($cards, 'name'));
        foreach ($cards as $card) {
            $this->assertGreaterThan(1, count($card['pages']), $card['name']);
        }
        $search = new moodle_url('/admin/search.php');
        $this->assertStringContainsString('data-hub="users"', $this->get_additions('admin-search', $search));
        $search->param('query', 'theme');
        $this->assertSame('', $this->get_additions('admin-search', $search));
        $this->assertSame('', $this->get_additions('admin-index', new moodle_url('/admin/index.php')));

        $manager = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $manager->id);
        $this->setUser($manager);
        $data = (new admin_hub(admin_get_root(true)))->export_for_template($output);
        $this->assertContains('users', array_column($data['cards'], 'name'));
        $this->assertNotContains('server', array_column($data['cards'], 'name'));
        $this->assertSame('', $data['changedurl']);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame([], (new admin_hub(admin_get_root(true)))->export_for_template($output)['cards']);
    }
}
