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

/**
 * A link was removed from the navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class node_deleted extends node_event {
    /** @var string This event deletes something. */
    protected const CRUD = 'd';

    #[\Override]
    public static function get_name() {
        return get_string('eventnodedeleted', 'local_kenda');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '{$this->userid}' removed the link with id '{$this->objectid}' from the Kenda navigation.";
    }
}
