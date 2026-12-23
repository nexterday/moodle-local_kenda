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

use admin_root;
use admin_setting;
use admin_setting_check;
use admin_setting_configmulticheckbox;
use admin_settingpage;
use parentable_part_of_admin_tree;

/**
 * Finds the settings of the site that are not at their default.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class changed_settings {
    /** @var string[] Settings with a default that is random, so it is another one each time. */
    private const RANDOM = ['calendar_exportsalt'];

    /**
     * Returns the changed settings of a page.
     *
     * @param admin_settingpage $page The page.
     * @return admin_setting[]
     */
    public static function get_for_page(admin_settingpage $page): array {
        return array_values(array_filter((array) $page->settings, self::is_changed(...)));
    }

    /**
     * Returns all pages with changed settings that the person may open.
     *
     * @param admin_root $root The site administration, with all settings.
     * @return array[] Each with page and settings.
     */
    public static function get_all(admin_root $root): array {
        $found = [];
        $open = [$root];
        while ($open) {
            $part = array_shift($open);
            if (!$part->check_access()) {
                continue;
            }
            if ($part instanceof parentable_part_of_admin_tree) {
                // The order stays the one of the menu.
                array_unshift($open, ...array_values($part->get_children()));
            } else if ($part instanceof admin_settingpage && $settings = self::get_for_page($part)) {
                $found[] = ['page' => $part, 'settings' => $settings];
            }
        }
        return $found;
    }

    /**
     * Tells whether a setting has another value than its default.
     *
     * @param admin_setting $setting The setting.
     * @return bool False if it has no default, or was never saved.
     */
    public static function is_changed(admin_setting $setting): bool {
        // Checks of the system look like settings, but there is nothing to change.
        if ($setting->nosave || $setting instanceof admin_setting_check || in_array($setting->name, self::RANDOM, true)) {
            return false;
        }
        $default = $setting->get_defaultsetting();
        $value = $setting->get_setting();
        if ($default === null || $value === null || (is_array($value) && array_filter($value, 'is_array'))) {
            // Tables have no default that they could be compared with.
            return false;
        }
        if ($setting instanceof admin_setting_configmulticheckbox && is_array($value) && is_array($default)) {
            // Some defaults have 1 for each box, others its name. Only the keys count.
            [$value, $default] = [array_keys(array_filter($value)), array_keys(array_filter($default))];
        }
        return self::normalise($value) !== self::normalise($default);
    }

    /**
     * Brings a value into a form that can be compared. Settings are not strict about types and order.
     *
     * @param mixed $value The value.
     * @return string|array
     */
    private static function normalise(mixed $value): string|array {
        if (!is_array($value)) {
            $text = is_scalar($value) || $value instanceof \Stringable ? trim(str_replace("\r\n", "\n", (string) $value)) : '';
            // Many settings that are off have 0 as their value and nothing as their default, or the other way round.
            return $text === '0' ? '' : $text;
        }
        if (isset($value['v'], $value['u'])) {
            // A duration, as number and unit.
            return (string) ($value['v'] * $value['u']);
        }
        $clean = array_filter(array_map(self::normalise(...), $value), fn($part) => $part !== '' && $part !== []);
        if (array_is_list($value)) {
            $clean = array_values($clean);
            sort($clean);
        } else {
            ksort($clean);
        }
        return $clean;
    }
}
