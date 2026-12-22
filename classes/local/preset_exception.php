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

use moodle_exception;

/**
 * A preset cannot be read or changed. The message is written for the person who tried.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preset_exception extends moodle_exception {
    /**
     * Creates the exception.
     *
     * @param string $errorcode Identifier of the language string.
     * @param string $path The setting in the preset file, such as tokens.primary.
     * @param string|int $value The value the message is about.
     */
    public function __construct(string $errorcode, string $path = '', string|int $value = '') {
        parent::__construct($errorcode, 'local_kenda', '', (object) ['path' => $path, 'value' => $value]);
    }
}
