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
use local_kenda\local\preset_manager;
use local_kenda\local\shell_provider;
use moodle_page;
use theme_kenda\hook\build_exam;
use theme_kenda\hook\build_shell;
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
     * Adds the colours and corners of a category that has its own preset to the page.
     *
     * @param before_standard_head_html_generation $hook The hook.
     */
    public static function before_standard_head_html_generation(before_standard_head_html_generation $hook): void {
        $page = $hook->renderer->get_page();
        if (!self::is_ready() || !self::uses_kenda($page)) {
            return;
        }

        $manager = new preset_manager();
        // Reading the category of the page can need a query, so only do it on sites that use this.
        $path = $manager->has_category_presets() ? ($page->category->path ?? '') : '';
        $preset = $path ? $manager->get_category_preset($path) : null;
        if ($preset) {
            $hook->add_html(html_writer::tag('style', $preset->get_tokens()->get_css()));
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
            $options = (new preset_manager())->get_page_preset($hook->page)->config['exam'];
            $hook->set_config(new exam_config($options['calmtimer'], $options['expandcanvas']));
        }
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
