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

namespace local_kenda\event;

use core\event\base;
use core\exception\coding_exception;
use moodle_url;

/**
 * Something happened to a link in the navigation.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *
 *      - string space: The space of the link.
 * }
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class node_event extends base {
    /** @var string c, u or d. */
    protected const CRUD = 'u';

    #[\Override]
    protected function init() {
        $this->data['crud'] = static::CRUD;
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_kenda_nav_nodes';
    }

    #[\Override]
    public function get_url() {
        return new moodle_url('/local/kenda/navigation.php');
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['space'])) {
            throw new coding_exception("The 'space' value must be set in other.");
        }
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'local_kenda_nav_nodes', 'restore' => self::NOT_MAPPED];
    }

    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
