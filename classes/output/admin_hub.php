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
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core_admin\local\settings\linkable_settings_page;
use moodle_url;
use part_of_admin_tree;

/**
 * The places of the site administration that people need most, above the complete list.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_hub implements renderable, templatable {
    /** @var string[][] Pages by category of the site administration. Those that a site does not have are left out. */
    private const PAGES = [
        'users' => ['editusers', 'cohorts', 'defineroles', 'userpolicies'],
        'courses' => ['coursemgmt', 'restorecourse', 'coursesettings', 'activitychoosersettings'],
        'grades' => ['gradessettings', 'gradecategorysettings', 'scales', 'letters'],
        'modules' => ['pluginsoverview', 'managemodules', 'manageenrols', 'manageauths'],
        'appearance' => ['local_kenda_studio', 'local_kenda_navigation', 'themeselector', 'navigation'],
        'server' => ['environment', 'scheduledtasks', 'maintenancemode', 'purgecaches'],
    ];

    /**
     * Creates the overview.
     *
     * @param admin_root $root The site administration.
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
        $cards = [];
        foreach (self::PAGES as $name => $pages) {
            $category = $this->find($name);
            $links = array_filter(array_map($this->export_page(...), $pages));
            if ($category && $links) {
                $cards[] = [
                    'name' => $name,
                    'title' => (string) $category->visiblename,
                    'pages' => array_values($links),
                    'url' => (new moodle_url('/admin/category.php', ['category' => $name]))->out(false),
                ];
            }
        }
        $changed = $this->find('local_kenda_changed') ? (new moodle_url('/local/kenda/changed.php'))->out(false) : '';
        return ['cards' => $cards, 'changedurl' => $changed];
    }

    /**
     * Returns the link to a page.
     *
     * @param string $name Its name.
     * @return array|null Null if the person cannot open it.
     */
    private function export_page(string $name): ?array {
        $page = $this->find($name);
        return $page instanceof linkable_settings_page
            ? ['title' => (string) $page->visiblename, 'url' => $page->get_settings_page_url()->out(false)] : null;
    }

    /**
     * Finds a part of the site administration that the person can open.
     *
     * @param string $name Its name.
     * @return part_of_admin_tree|null
     */
    private function find(string $name): ?part_of_admin_tree {
        $part = $this->root->locate($name);
        return $part && $part->check_access() && !$part->is_hidden() ? $part : null;
    }
}
