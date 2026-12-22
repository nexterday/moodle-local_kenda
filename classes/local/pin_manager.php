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

use cache;
use moodle_url;
use stdClass;

/**
 * The pages that people pinned to their navigation.
 *
 * A pin is only a link. It never gives access to a page.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pin_manager {
    /** @var int Largest number of pins of a person. */
    public const LIMIT = 10;

    /** @var string Table with the pins. */
    private const TABLE = 'local_kenda_user_pins';

    /** @var cache The pins of each person. */
    private readonly cache $cache;

    /**
     * Creates the manager.
     */
    public function __construct() {
        $this->cache = cache::make('local_kenda', 'pins');
    }

    /**
     * Returns the pins of a person.
     *
     * @param int $userid The person.
     * @return string[] The titles by address, which is a page of this site from its root.
     */
    public function get(int $userid): array {
        global $DB;

        $pins = $this->cache->get($userid);
        if (!is_array($pins)) {
            $records = $DB->get_records(
                self::TABLE,
                ['userid' => $userid, 'itemtype' => 'pin'],
                'sortorder, id',
                'id, title, url',
            );
            $pins = array_column($records, 'title', 'url');
            $this->cache->set($userid, $pins);
        }
        return $pins;
    }

    /**
     * Pins a page, or removes its pin.
     *
     * @param int $userid The person.
     * @param string $url The page, from the root of this site.
     * @param string $title Its title as plain text.
     * @return bool Whether the page is pinned now.
     */
    public function toggle(int $userid, string $url, string $title): bool {
        global $DB;

        $pins = $this->get($userid);
        if (isset($pins[$url])) {
            $this->remove($userid, $url);
            return false;
        }

        if (count($pins) >= self::LIMIT) {
            throw new \moodle_exception('errorpinlimit', 'local_kenda', '', self::LIMIT);
        }
        $last = $DB->get_field(self::TABLE, 'MAX(sortorder)', ['userid' => $userid, 'itemtype' => 'pin']);
        $DB->insert_record(self::TABLE, (object) [
            'userid' => $userid,
            'itemtype' => 'pin',
            'title' => \core_text::substr($title, 0, 255),
            'url' => $url,
            'snoozeuntil' => 0,
            'sortorder' => (int) $last + 1,
        ]);
        $this->forget($userid);
        return true;
    }

    /**
     * Removes the pin of a page.
     *
     * @param int $userid The person.
     * @param string $url The page, from the root of this site.
     */
    public function remove(int $userid, string $url): void {
        global $DB;

        $compare = $DB->sql_compare_text('url', 1333) . ' = ' . $DB->sql_compare_text(':url', 1333);
        $DB->delete_records_select(
            self::TABLE,
            "userid = :userid AND itemtype = 'pin' AND {$compare}",
            ['userid' => $userid, 'url' => $url],
        );
        $this->forget($userid);
    }

    /**
     * Moves a pin up or down. Nothing happens at the ends of the list, or if the page is not pinned.
     *
     * @param int $userid The person.
     * @param string $url The page, from the root of this site.
     * @param int $step -1 for up, 1 for down.
     */
    public function move(int $userid, string $url, int $step): void {
        global $DB;

        $records = array_values($DB->get_records(
            self::TABLE,
            ['userid' => $userid, 'itemtype' => 'pin'],
            'sortorder, id',
            'id, url',
        ));
        $from = array_search($url, array_column($records, 'url'), true);
        if ($from === false || !isset($records[$from + $step])) {
            return;
        }

        [$records[$from], $records[$from + $step]] = [$records[$from + $step], $records[$from]];
        $transaction = $DB->start_delegated_transaction();
        foreach ($records as $index => $record) {
            $DB->set_field(self::TABLE, 'sortorder', $index + 1, ['id' => $record->id]);
        }
        $transaction->allow_commit();
        $this->forget($userid);
    }

    /**
     * Deletes everything that a person pinned or snoozed.
     *
     * @param int $userid The person.
     */
    public function delete_all(int $userid): void {
        global $DB;

        $DB->delete_records(self::TABLE, ['userid' => $userid]);
        $this->forget($userid);
    }

    /**
     * Returns the address under which a page is pinned.
     *
     * @param moodle_url $url The page.
     * @return string|null From the root of this site, or null if the page cannot be pinned.
     */
    public static function get_key(moodle_url $url): ?string {
        global $CFG;

        $url = new moodle_url($url);
        $url->remove_params('sesskey');
        $url->set_anchor(null);
        $address = $url->out(false);
        if (!str_starts_with($address, $CFG->wwwroot . '/')) {
            return null;
        }

        $key = substr($address, strlen($CFG->wwwroot));
        return strlen($key) <= 1333 && clean_param($key, PARAM_LOCALURL) === $key ? $key : null;
    }

    /**
     * Clears the cache of a person.
     *
     * @param int $userid The person.
     */
    private function forget(int $userid): void {
        $this->cache->delete($userid);
    }
}
