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

/**
 * Changes settings the way the site administration does: with an entry in the log of the configuration.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class config_log {
    /**
     * Changes a setting, if the value is new.
     *
     * @param string $plugin The plugin.
     * @param string $name Name of the setting.
     * @param string $value The value.
     */
    public static function set(string $plugin, string $name, string $value): void {
        $old = get_config($plugin, $name);
        if ($old !== $value) {
            set_config($name, $value, $plugin);
            add_to_config_log($name, $old === false ? null : $old, $value, $plugin);
        }
    }
}
