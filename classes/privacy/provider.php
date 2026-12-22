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

namespace local_kenda\privacy;

use context;
use context_system;
use context_user;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_kenda\local\pin_manager;

/**
 * Privacy information: pins belong to a person, saved versions remember who saved them.
 *
 * Saved versions are part of the configuration of the site. Deleting the data of a person only removes the name.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string Table with the saved versions. */
    private const DRAFTS = 'local_kenda_drafts';

    /** @var string Table with the pins. */
    private const PINS = 'local_kenda_user_pins';

    /**
     * Describes the data.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        foreach (
            [
                self::PINS => ['userid', 'itemtype', 'title', 'url', 'snoozeuntil'],
                self::DRAFTS => ['userid', 'label', 'status', 'timecreated'],
            ] as $table => $fields
        ) {
            $descriptions = [];
            foreach ($fields as $field) {
                $descriptions[$field] = "privacy:metadata:{$table}:{$field}";
            }
            $collection->add_database_table($table, $descriptions, "privacy:metadata:{$table}");
        }
        return $collection;
    }

    /**
     * Returns the contexts with data of a person.
     *
     * @param int $userid The person.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();
        if ($DB->record_exists(self::PINS, ['userid' => $userid])) {
            $contextlist->add_user_context($userid);
        }
        if ($DB->record_exists(self::DRAFTS, ['userid' => $userid])) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Returns the people with data in a context.
     *
     * @param userlist $userlist The list to add to.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context instanceof context_user) {
            $sql = 'SELECT userid FROM {' . self::PINS . '} WHERE userid = :userid';
            $userlist->add_from_sql('userid', $sql, ['userid' => $context->instanceid]);
        } else if ($context instanceof context_system) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {' . self::DRAFTS . '} WHERE userid <> 0', []);
        }
    }

    /**
     * Exports the data of a person.
     *
     * @param approved_contextlist $contextlist The contexts to export.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (self::is_own_context($context, $userid)) {
                self::export_pins($context, $userid);
            } else if ($context instanceof context_system) {
                self::export_drafts($context, $userid);
            }
        }
    }

    /**
     * Deletes the data of everybody in a context.
     *
     * @param context $context The context.
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        global $DB;

        if ($context instanceof context_user) {
            (new pin_manager())->delete_all((int) $context->instanceid);
        } else if ($context instanceof context_system) {
            $DB->set_field(self::DRAFTS, 'userid', 0);
        }
    }

    /**
     * Deletes the data of a person.
     *
     * @param approved_contextlist $contextlist The contexts to clean.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::delete_in_context($context, [$userid]);
        }
    }

    /**
     * Deletes the data of several people in a context.
     *
     * @param approved_userlist $userlist The people and the context.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        self::delete_in_context($userlist->get_context(), array_map('intval', $userlist->get_userids()));
    }

    /**
     * Deletes the data of people in a context.
     *
     * @param context $context The context.
     * @param int[] $userids The people.
     */
    private static function delete_in_context(context $context, array $userids): void {
        global $DB;

        foreach ($userids as $userid) {
            if (self::is_own_context($context, $userid)) {
                (new pin_manager())->delete_all($userid);
            } else if ($context instanceof context_system) {
                $DB->set_field(self::DRAFTS, 'userid', 0, ['userid' => $userid]);
            }
        }
    }

    /**
     * Tells whether a context is the one of a person.
     *
     * @param context $context The context.
     * @param int $userid The person.
     * @return bool
     */
    private static function is_own_context(context $context, int $userid): bool {
        return $context instanceof context_user && (int) $context->instanceid === $userid;
    }

    /**
     * Exports the pins of a person.
     *
     * @param context $context The context of the person.
     * @param int $userid The person.
     */
    private static function export_pins(context $context, int $userid): void {
        global $DB;

        $pins = [];
        foreach ($DB->get_records(self::PINS, ['userid' => $userid], 'itemtype, sortorder, id') as $pin) {
            $pins[] = (object) [
                'itemtype' => $pin->itemtype,
                'title' => format_string($pin->title, true, ['context' => $context]),
                'url' => $pin->url,
                'snoozeuntil' => $pin->snoozeuntil ? transform::datetime($pin->snoozeuntil) : null,
            ];
        }
        self::write($context, 'pins', $pins);
    }

    /**
     * Exports which versions a person saved.
     *
     * @param context $context The context of the site.
     * @param int $userid The person.
     */
    private static function export_drafts(context $context, int $userid): void {
        global $DB;

        $drafts = [];
        foreach ($DB->get_records(self::DRAFTS, ['userid' => $userid], 'timecreated, id') as $draft) {
            $drafts[] = (object) [
                'label' => format_string($draft->label, true, ['context' => $context]),
                'status' => $draft->status,
                'timecreated' => transform::datetime($draft->timecreated),
            ];
        }
        self::write($context, 'drafts', $drafts);
    }

    /**
     * Writes a list to the export if there is anything in it.
     *
     * @param context $context The context.
     * @param string $name Name of the list.
     * @param array $entries The entries.
     */
    private static function write(context $context, string $name, array $entries): void {
        if ($entries) {
            $path = [get_string('pluginname', 'local_kenda'), get_string("privacy:path:{$name}", 'local_kenda')];
            writer::with_context($context)->export_data($path, (object) [$name => $entries]);
        }
    }
}
