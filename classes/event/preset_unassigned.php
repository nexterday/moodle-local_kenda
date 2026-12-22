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

use coding_exception;
use core\event\base;
use moodle_url;

/**
 * A category uses the preset of the site again.
 *
 * @property-read array $other {
 *     Extra information about the event.
 *
 *     - int categoryid: the category, 0 for the site
 * }
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_unassigned extends base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_kenda_presets';
    }

    #[\Override]
    public static function get_name() {
        return get_string('eventpresetunassigned', 'local_kenda');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '{$this->userid}' removed the Kenda preset with id '{$this->objectid}' from the course "
            . "category with id '{$this->other['categoryid']}'.";
    }

    #[\Override]
    public function get_url() {
        return new moodle_url('/local/kenda/presets.php');
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        foreach (['categoryid'] as $key) {
            if (!isset($this->other[$key])) {
                throw new coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }
}
