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
 * Inbox items that people put off until later.
 *
 * They are in the same table as the pins. The address of an item ends with # and its name.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class snooze_manager {
    /** @var int Largest number of snoozed items of a person. The inbox never has more items than that. */
    public const LIMIT = 100;

    /** @var string Table with the snoozed items. */
    private const TABLE = 'local_kenda_user_pins';

    /**
     * Returns the items that a person does not want to see now.
     *
     * @param int $userid The person.
     * @param int $now The time now.
     * @return int[] When they come back, by the name of the item.
     */
    public function get(int $userid, int $now): array {
        global $DB;

        $records = $DB->get_records_select(
            self::TABLE,
            "userid = :userid AND itemtype = 'snooze' AND snoozeuntil > :now",
            ['userid' => $userid, 'now' => $now],
            'id',
            'id, url, snoozeuntil',
        );
        $snoozed = [];
        foreach ($records as $record) {
            $snoozed[(string) parse_url($record->url, PHP_URL_FRAGMENT)] = (int) $record->snoozeuntil;
        }
        return $snoozed;
    }

    /**
     * Snoozes an item. What came back in the meantime is cleaned up.
     *
     * @param int $userid The person.
     * @param inbox_item $item The item.
     * @param int $until When it comes back.
     * @param int $now The time now.
     */
    public function snooze(int $userid, inbox_item $item, int $until, int $now): void {
        global $DB;

        $this->wake($userid, $item->get_key());
        $DB->delete_records_select(
            self::TABLE,
            "userid = :userid AND itemtype = 'snooze' AND snoozeuntil <= :now",
            ['userid' => $userid, 'now' => $now],
        );
        if ($DB->count_records(self::TABLE, ['userid' => $userid, 'itemtype' => 'snooze']) >= self::LIMIT) {
            throw new \moodle_exception('errorsnoozelimit', 'local_kenda', '', self::LIMIT);
        }

        $title = html_entity_decode(strip_tags($item->title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // The address is only for the person who reads an export of their data.
        $page = pin_manager::get_key($item->url) ?? '/local/kenda/inbox.php';
        $address = "{$page}#{$item->get_key()}";
        $DB->insert_record(self::TABLE, (object) [
            'userid' => $userid,
            'itemtype' => 'snooze',
            'title' => \core_text::substr($title, 0, 255),
            'url' => strlen($address) <= 1333 ? $address : "/local/kenda/inbox.php#{$item->get_key()}",
            'snoozeuntil' => $until,
            'sortorder' => 0,
        ]);
    }

    /**
     * Brings an item back.
     *
     * @param int $userid The person.
     * @param string $key Name of the item.
     */
    public function wake(int $userid, string $key): void {
        global $DB;

        foreach ($DB->get_records(self::TABLE, ['userid' => $userid, 'itemtype' => 'snooze'], '', 'id, url') as $record) {
            if (parse_url($record->url, PHP_URL_FRAGMENT) === $key) {
                $DB->delete_records(self::TABLE, ['id' => $record->id]);
            }
        }
    }
}
