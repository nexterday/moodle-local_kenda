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

namespace local_kenda\output;

use admin_root;
use admin_setting;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use local_kenda\local\changed_settings;
use moodle_url;

/**
 * Page with all settings that are not at their default. It does not show values, some of them are secret.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class changed_page implements renderable, templatable {
    /**
     * Creates the page.
     *
     * @param admin_root $root The site administration, with all settings.
     */
    public function __construct(
        /** @var admin_root The site administration. */
        private readonly admin_root $root,
    ) {
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $pages = [];
        $amount = 0;
        foreach (changed_settings::get_all($this->root) as ['page' => $page, 'settings' => $settings]) {
            $url = new moodle_url('/admin/settings.php', ['section' => $page->name]);
            $amount += count($settings);
            $pages[] = [
                'title' => (string) $page->visiblename,
                'url' => $url->out(false),
                'settings' => array_map(fn(admin_setting $setting) => [
                    'title' => strip_tags((string) $setting->visiblename),
                    'name' => $setting->name,
                    'url' => (new moodle_url($url, null, "admin-{$setting->name}"))->out(false),
                ], $settings),
            ];
        }
        return ['pages' => $pages, 'haspages' => (bool) $pages, 'amount' => $amount];
    }
}
