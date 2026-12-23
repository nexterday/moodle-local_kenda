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

use context_coursecat;
use local_kenda\local\look;
use local_kenda\local\preset_manager;

/**
 * The categories that have their own look.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class categories_section implements section {
    #[\Override]
    public function get_name(): string {
        return 'categories';
    }

    #[\Override]
    public function read(): array {
        $manager = new preset_manager();
        $looks = $manager->get_category_looks();
        $data = [];
        foreach (array_diff_key($manager->get_assignments(), [0 => true]) as $categoryid => $presetid) {
            $data[$categoryid] = preset_reference::describe($manager->get($presetid)) + $looks[$categoryid]->to_array();
        }
        return $data;
    }

    #[\Override]
    public function write(array $data): void {
        $now = $this->read();
        $manager = new preset_manager();
        foreach (array_keys(array_diff_key($now, $data)) as $categoryid) {
            $manager->unassign($categoryid);
        }
        foreach ($data as $categoryid => $category) {
            // The category may be gone since the version was saved.
            if ($category != ($now[$categoryid] ?? null) && context_coursecat::instance($categoryid, IGNORE_MISSING)) {
                $manager->assign(preset_reference::resolve($category), $categoryid, look::from_array($category));
            }
        }
    }
}
