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

use local_kenda\local\node_manager;

/**
 * The links that the site added to the navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class navigation_section implements section {
    #[\Override]
    public function get_name(): string {
        return 'navigation';
    }

    #[\Override]
    public function read(): array {
        return (new node_manager())->export();
    }

    #[\Override]
    public function write(array $data): void {
        if ($data != $this->read()) {
            (new node_manager())->replace_all($data);
        }
    }
}
