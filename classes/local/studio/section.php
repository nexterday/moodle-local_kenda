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

/**
 * A part of the configuration that is in every saved version.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface section {
    /**
     * Returns the technical name.
     *
     * @return string
     */
    public function get_name(): string;

    /**
     * Returns how it is now.
     *
     * @return array Only what can be stored as JSON.
     */
    public function read(): array;

    /**
     * Changes the site.
     *
     * @param array $data What read() returned at some time, or what somebody chose in the Studio.
     */
    public function write(array $data): void;
}
