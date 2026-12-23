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

use context_system;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use moodle_url;

/**
 * Links between the pages of Kenda in the site administration.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class studio_tabs implements renderable, templatable {
    /** @var string[] The pages: address and capability. Those without a capability are for people who may choose presets. */
    private const PAGES = [
        'look' => ['/local/kenda/studio.php', 'local/kenda:managepresets'],
        'start' => ['/local/kenda/studio.php?section=start', 'local/kenda:managepresets'],
        'additions' => ['/local/kenda/studio.php?section=additions', 'local/kenda:managepresets'],
        'presets' => ['/local/kenda/presets.php', 'local/kenda:managepresets'],
        'navigation' => ['/local/kenda/navigation.php', 'local/kenda:managenavigation'],
        'simple' => ['/local/kenda/simpleview.php', 'local/kenda:managenavigation'],
        'versions' => ['/local/kenda/studio.php?section=versions', 'local/kenda:managepresets'],
    ];

    /**
     * Creates the links.
     *
     * @param string $current The page that is open.
     */
    public function __construct(
        /** @var string The page that is open. */
        private readonly string $current,
    ) {
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $tabs = [];
        foreach (self::PAGES as $name => [$url, $capability]) {
            if (has_capability($capability, context_system::instance())) {
                $tabs[] = [
                    'title' => get_string("tab_{$name}", 'local_kenda'),
                    'url' => (new moodle_url($url))->out(false),
                    'current' => $name === $this->current,
                ];
            }
        }
        return ['tabs' => $tabs];
    }
}
