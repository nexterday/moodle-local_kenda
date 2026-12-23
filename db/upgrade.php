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

    if ($oldversion < 2026122304) {
        // Presets say which features of the theme are on.
        (new \local_kenda\local\preset_manager())->sync_builtin();

        // The draft and the versions have a switch for every feature, as the theme does now.
        $names = ['quiz', 'assign', 'forum', 'reader', 'course', 'form'];
        $first = ['home' => '1', 'weeklygoal' => '1', 'celebrate' => '1', 'simpleview' => '0'];
        foreach ($DB->get_records('local_kenda_drafts', null, '', 'id, snapshotjson') as $record) {
            $data = json_decode($record->snapshotjson, true);
            if (!isset($data['additions']['studios'])) {
                continue;
            }
            $additions = $data['additions'];
            $studios = explode(',', $additions['studios']);
            unset($additions['studios']);
            foreach ($names as $name) {
                $additions["studio_{$name}"] = in_array($name, $studios, true) ? '' : '0';
            }
            foreach ($first as $name => $default) {
                if (($additions[$name] ?? null) === $default) {
                    $additions[$name] = '';
                }
            }
            $data['additions'] = $additions;
            $DB->set_field('local_kenda_drafts', 'snapshotjson', json_encode($data), ['id' => $record->id]);
        }

        upgrade_plugin_savepoint(true, 2026122304, 'local', 'kenda');
    }

    if ($oldversion < 2026122305) {
        // Two presets have new names, and there are three more.
        $names = ['corporate' => 'enterprise', 'k12_bootcamp' => 'school'];
        $manager = new \local_kenda\local\preset_manager();
        foreach ($names as $old => $new) {
            $manager->rename_builtin($old, $new);
        }
        $manager->sync_builtin();

        // The draft and the versions remember presets by name. Those with a configuration are not from the plugin.
        foreach ($DB->get_records('local_kenda_drafts', null, '', 'id, snapshotjson') as $record) {
            $data = json_decode($record->snapshotjson, true);
            array_walk_recursive($data, function (&$value, $key) use ($names): void {
                if ($key === 'preset' && is_string($value)) {
                    $value = $names[$value] ?? $value;
                }
            });
            $DB->set_field('local_kenda_drafts', 'snapshotjson', json_encode($data), ['id' => $record->id]);
        }

        upgrade_plugin_savepoint(true, 2026122305, 'local', 'kenda');
    }

    if ($oldversion < 2026122309) {
        // The presets of the plugin have fewer words now.
        (new \local_kenda\local\preset_manager())->sync_builtin();
        upgrade_plugin_savepoint(true, 2026122309, 'local', 'kenda');
    }

    return true;
}
