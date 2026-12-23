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

use admin_settingpage;
use local_kenda\local\studio\additions_section;
use local_kenda\local\studio\preview;
use local_kenda\output\admin_hub;
use moodle_page;
use moodle_url;

/**
 * What comes between the header of a page and its content: a note about the preview, and help in the site administration.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page_additions {
    /** @var string How the types of pages with settings start. */
    private const SETTINGS = 'admin-setting-';

    /**
     * Creates the additions.
     *
     * @param moodle_page $page The page.
     */
    public function __construct(
        /** @var moodle_page The page. */
        private readonly moodle_page $page,
    ) {
    }

    /**
     * Returns the additions.
     *
     * @return string HTML.
     */
    public function get_html(): string {
        if (!isloggedin() || isguestuser()) {
            return '';
        }
        $html = preview::get_draft() ? $this->render('preview_note', [
            'url' => (new moodle_url('/local/kenda/studio.php'))->out(false),
            'sesskey' => sesskey(),
        ]) : '';

        $type = $this->page->pagetype;
        if (!str_starts_with($type, 'admin-') || !additions_section::has_admin_tools()) {
            return $html;
        }
        try {
            return $html . match (true) {
                $type === 'admin-search' => $this->get_hub(),
                str_starts_with($type, self::SETTINGS) => $this->get_filter(substr($type, strlen(self::SETTINGS))),
                default => '',
            };
        } catch (\Throwable $e) {
            // Settings of other plugins are read here. The page also works without this.
            debugging('The additions to the site administration do not work here: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return $html;
        }
    }

    /**
     * Returns the overview of the site administration.
     *
     * @return string HTML, empty for results of a search.
     */
    private function get_hub(): string {
        if ((string) $this->page->url->get_param('query') !== '') {
            return '';
        }
        $data = (new admin_hub(admin_get_root()))->export_for_template($this->page->get_renderer('core'));
        return $data['cards'] ? $this->render('admin_hub', $data) : '';
    }

    /**
     * Returns the button that leaves only the changed settings of a page.
     *
     * @param string $name Name of the page.
     * @return string HTML, empty if nothing was changed.
     */
    private function get_filter(string $name): string {
        $section = admin_get_root()->locate($name);
        if (!$section instanceof admin_settingpage || !$section->check_access()) {
            return '';
        }
        $changed = changed_settings::get_for_page($section);
        if (!$changed) {
            return '';
        }
        $this->page->requires->js_call_amd('local_kenda/changed', 'init');
        return $this->render('changed_filter', [
            'ids' => json_encode(array_map(fn(\admin_setting $setting) => "admin-{$setting->name}", $changed)),
            'amount' => count($changed),
        ]);
    }

    /**
     * Renders a template of this plugin.
     *
     * @param string $name Name of the template.
     * @param array $data The data.
     * @return string HTML.
     */
    private function render(string $name, array $data): string {
        return $this->page->get_renderer('core')->render_from_template("local_kenda/{$name}", $data);
    }
}
