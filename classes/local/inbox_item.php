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

use moodle_url;

/**
 * Something in the inbox: a date, or a notification that was not read yet.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class inbox_item {
    /** @var string Something that has to be done until a time. */
    public const DATE = 'date';

    /** @var string A notification. */
    public const NEWS = 'news';

    /**
     * Creates an item.
     *
     * @param string $type DATE or NEWS.
     * @param int $id Id of the event in the calendar or of the notification.
     * @param string $title The title as HTML.
     * @param string $detail What it belongs to, as HTML.
     * @param moodle_url $url Where to go.
     * @param int $time When it is due, or when the notification was sent.
     */
    public function __construct(
        /** @var string DATE or NEWS. */
        public readonly string $type,
        /** @var int Id of the event or of the notification. */
        public readonly int $id,
        /** @var string The title as HTML. */
        public readonly string $title,
        /** @var string What it belongs to, as HTML. */
        public readonly string $detail,
        /** @var moodle_url Where to go. */
        public readonly moodle_url $url,
        /** @var int When it is due, or when it was sent. */
        public readonly int $time,
    ) {
    }

    /**
     * Returns the name under which the item is snoozed.
     *
     * @return string
     */
    public function get_key(): string {
        return $this->type . $this->id;
    }

    /**
     * Returns the latest time until which the item may be snoozed. Nothing that is due sleeps through its last day.
     *
     * @param int $until When the person wants to see it again.
     * @param int $now The time now.
     * @return int
     */
    public function limit_snooze(int $until, int $now): int {
        if ($this->type !== self::DATE || $this->time <= $now) {
            return $until;
        }
        $lastday = $this->time - DAYSECS;
        return min($until, $lastday > $now ? $lastday : $this->time);
    }
}
