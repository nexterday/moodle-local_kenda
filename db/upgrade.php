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

/**
 * Upgrade steps of the Kenda engine.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrades the plugin.
 *
 * A version that changes a file in presets/ needs a step that calls preset_manager::sync_builtin().
 *
 * @param int $oldversion The version that is installed.
 * @return bool
 */
function xmldb_local_kenda_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2026122300) {
        // Links can open in a new tab.
        $table = new xmldb_table('local_kenda_nav_nodes');
        $field = new xmldb_field('newtab', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'url');
        if (!$DB->get_manager()->field_exists($table, $field)) {
            $DB->get_manager()->add_field($table, $field);
        }

        // Presets do not open activities in the focus view any more.
        (new \local_kenda\local\preset_manager())->sync_builtin();

        upgrade_plugin_savepoint(true, 2026122300, 'local', 'kenda');
    }

    if ($oldversion < 2026122301) {
        // The cards of the dashboard have changed.
        (new \local_kenda\local\preset_manager())->sync_builtin();

        upgrade_plugin_savepoint(true, 2026122301, 'local', 'kenda');
    }

    if ($oldversion < 2026122302) {
        // Categories can change the look of their preset.
        $table = new xmldb_table('local_kenda_assignments');
        $field = new xmldb_field('lookjson', XMLDB_TYPE_TEXT, null, null, null, null, null, 'presetid');
        if (!$DB->get_manager()->field_exists($table, $field)) {
            $DB->get_manager()->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026122302, 'local', 'kenda');
    }

    return true;
}
