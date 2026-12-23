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

use core\hook\output\before_standard_head_html_generation;
use html_writer;
use local_kenda\local\decks;
use local_kenda\local\logo_store;
use local_kenda\local\page_look;
use local_kenda\local\preset_manager;
use local_kenda\local\shell_provider;
use moodle_page;
use moodle_url;
use theme_kenda\hook\build_exam;
use theme_kenda\hook\build_home;
use theme_kenda\hook\build_logo;
use theme_kenda\hook\build_shell;
use theme_kenda\hook\feature_defaults;
use theme_kenda\hook\site_tokens;
use theme_kenda\local\exam_config;

/**
 * Connects the presets with the theme.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Gives the stylesheet the colours and corners of the site's preset.
     *
     * @param site_tokens $hook The hook.
     */
    public static function site_tokens(site_tokens $hook): void {
        if (self::is_ready()) {
            $hook->set_tokens((new preset_manager())->get_site_preset()->get_tokens());
        }
    }

    /**
     * Tells the theme which of its features the preset of the site has. What the site decided itself counts more.
     *
     * @param feature_defaults $hook The hook.
     */
    public static function feature_defaults(feature_defaults $hook): void {
        if (self::is_ready()) {
            // Presets that were saved with an earlier version do not have any.
            $hook->set_defaults((new preset_manager())->get_site_preset()->config['features'] ?? []);
        }
    }

    /**
     * Adds the colours and corners of a category that has its own preset to the page, and those of the draft in a preview.
     *
     * @param before_standard_head_html_generation $hook The hook.
     */
    public static function before_standard_head_html_generation(before_standard_head_html_generation $hook): void {
        $page = $hook->renderer->get_page();
        if (!self::is_ready() || !self::uses_kenda($page)) {
            return;
        }

        $css = page_look::for_page($page)->css;
        if ($css !== '') {
            $hook->add_html(html_writer::tag('style', $css));
        }
    }

    /**
     * Gives the page the logo of its category or of the site, if one was chosen in the Studio.
     *
     * @param build_logo $hook The hook.
     */
    public static function build_logo(build_logo $hook): void {
        if (self::is_ready()) {
            $logo = logo_store::get_url(page_look::for_page($hook->page)->logo);
            $hook->set_url($logo ?? $hook->get_url());
        }
    }

    /**
     * Fills the navigation of the theme.
     *
     * @param build_shell $hook The hook.
     */
    public static function build_shell(build_shell $hook): void {
        if (!self::is_ready()) {
            return;
        }
        $config = (new shell_provider($hook->page))->get_config($hook->get_config());
        $hook->set_config($config);
        if ($config->tools) {
            $hook->page->requires->js_call_amd('local_kenda/pins', 'init');
        }
    }

    /**
     * Gives the page around an exam the options of the preset.
     *
     * @param build_exam $hook The hook.
     */
    public static function build_exam(build_exam $hook): void {
        if (self::is_ready()) {
            $preset = (new preset_manager())->get_page_preset($hook->page);
            $hook->set_config(new exam_config($preset->config['exam']['calmtimer']));
        }
    }

    /**
     * Adds the overview to the dashboard of people who teach or manage. Its content is loaded after the page.
     *
     * @param build_home $hook The hook.
     */
    public static function build_home(build_home $hook): void {
        if (!self::is_ready() || !decks::has_overview($hook->space)) {
            return;
        }
        $link = $hook->space === 'admin'
            ? ['name' => get_string('administrationsite'), 'url' => new moodle_url('/admin/search.php')]
            : ['name' => get_string('grading', 'local_kenda'), 'url' => new moodle_url('/local/kenda/grading.php')];
        $hook->add_html($hook->page->get_renderer('core')->render_from_template('local_kenda/overview', [
            'args' => json_encode(['space' => $hook->space]),
            'contextid' => \context_system::instance()->id,
            'links' => [['name' => $link['name'], 'url' => $link['url']->out(false)]],
        ]));
    }

    /**
     * Tells whether the tables exist. Hooks already run while the plugin is being installed.
     *
     * @return bool
     */
    private static function is_ready(): bool {
        return !during_initial_install() && get_config('local_kenda', 'version');
    }

    /**
     * Tells whether a page is shown in Kenda or in a theme based on it.
     *
     * @param moodle_page $page The page.
     * @return bool
     */
    private static function uses_kenda(moodle_page $page): bool {
        return $page->theme->name === 'kenda' || in_array('kenda', $page->theme->parents, true);
    }
}
