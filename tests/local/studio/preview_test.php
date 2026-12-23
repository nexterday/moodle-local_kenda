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

use context_system;
use local_kenda\hook_callbacks;
use local_kenda\local\decks;
use local_kenda\local\page_additions;
use local_kenda\local\page_look;
use local_kenda\local\preset_manager;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\hook\build_shell;

/**
 * Tests for the look at the site with the draft.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(preview::class)]
#[CoversClass(page_look::class)]
#[CoversClass(page_additions::class)]
final class preview_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }


    /**
     * Creates a page.
     *
     * @param string $layout The page layout.
     * @return moodle_page
     */
    private function create_page(string $layout = 'standard'): moodle_page {
        $page = new moodle_page();
        $page->set_context(context_system::instance());
        $page->set_url('/my/');
        $page->set_pagelayout($layout);
        return $page;
    }

    /**
     * Only the person who started the preview sees the draft, and exams stay as they are.
     */
    public function test_preview(): void {
        $manager = new version_manager();
        $site = ['preset' => 'medical', 'primary' => '#123456', 'font' => 'serif'] + $manager->get_section('site', null);
        unset($site['config']);
        $draft = $manager->save_draft('site', $site, '');
        $start = ['teaching' => ['stuck']] + $manager->get_section('start', $draft);
        $manager->save_draft('start', $start, $draft->get_hash());
        $this->assertSame('', page_look::for_page($this->create_page())->css);

        preview::set_active(true);
        $look = page_look::for_page($this->create_page());
        $this->assertSame('medical', $look->preset->get_shortname());
        $this->assertStringStartsWith(':root{--kenda-primary:#123456;', $look->css);
        $this->assertStringContainsString('font-family:Charter', $look->css);
        $this->assertSame(['stuck'], decks::get_cards('teaching'));
        $this->assertStringContainsString('You are looking at the draft', (new page_additions($this->create_page()))->get_html());
        $exam = page_look::for_page($this->create_page('secure'));
        $this->assertSame(['', 'university'], [$exam->css, $exam->preset->get_shortname()]);
        $this->assertSame('university', (new preset_manager())->get_site_preset()->get_shortname());

        $hook = new build_shell($this->create_page(), new \theme_kenda\local\shell_config());
        hook_callbacks::build_shell($hook);
        $this->assertStringContainsString('End the preview', $hook->get_config()->above);

        preview::set_active(false);
        $this->assertNull(preview::get_draft());
        $this->assertSame('', (new page_additions($this->create_page()))->get_html());
    }

    /**
     * Somebody without the capability never sees the draft, and without a draft there is no preview.
     */
    public function test_access(): void {
        preview::set_active(true);
        $this->assertNull(preview::get_draft());
        $this->assertNull(preview::get_site());

        $manager = new version_manager();
        $manager->save_draft('start', ['quietdays' => 5] + $manager->get_section('start', null), '');
        $this->assertNotNull(preview::get_start());
        $this->assertNull(preview::get_site());
        $this->setUser($this->getDataGenerator()->create_user());
        preview::set_active(true);
        $this->assertNull(preview::get_draft());
    }
}
