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

use context_course;
use core\clock;
use core\di;
use core_calendar\local\api as calendar;
use core_calendar\local\event\entities\action_event_interface;
use core_date;
use core_message\api as messages;
use DateTimeImmutable;
use message_popup\api as popup;
use moodle_url;
use stdClass;

/**
 * What needs the attention of the current person: dates from the calendar and notifications that were not read yet.
 *
 * Both come from Moodle itself, so activities and plugins of all kinds are in it without knowing about Kenda.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class inbox {
    /** @var string[] How long an item can be snoozed. */
    public const CHOICES = ['hours', 'tomorrow', 'week'];

    /** @var int Largest number of dates, and of notifications. */
    private const LIMIT = 50;

    /** @var int How far to look back for things that are overdue, in days. */
    private const DAYS_BACK = 14;

    /** @var int How far to look ahead, in days. */
    private const DAYS_AHEAD = 30;

    /** @var int The time now. */
    public readonly int $now;

    /** @var inbox_item[]|null The items by their names, null if they were not read yet. */
    private ?array $items = null;

    /** @var int[]|null When snoozed items come back, by their names. */
    private ?array $snoozed = null;

    /**
     * Prepares the inbox of the current person.
     *
     * @param snooze_manager $snoozes The snoozed items.
     */
    public function __construct(
        /** @var snooze_manager The snoozed items. */
        private readonly snooze_manager $snoozes = new snooze_manager(),
    ) {
        $this->now = di::get(clock::class)->time();
    }

    /**
     * Returns all items, also those that are snoozed.
     *
     * @return inbox_item[] The items by their names.
     */
    public function get_items(): array {
        if ($this->items === null) {
            $this->items = [];
            foreach ([...$this->get_dates(), ...$this->get_news()] as $item) {
                $this->items[$item->get_key()] = $item;
            }
        }
        return $this->items;
    }

    /**
     * Returns when an item comes back.
     *
     * @param inbox_item $item The item.
     * @return int 0 if it is not snoozed.
     */
    public function get_snoozed_until(inbox_item $item): int {
        global $USER;

        $this->snoozed ??= $this->snoozes->get((int) $USER->id, $this->now);
        return $this->snoozed[$item->get_key()] ?? 0;
    }

    /**
     * Puts an item off until later.
     *
     * @param string $key Name of the item.
     * @param string $choice One of CHOICES.
     * @return int When it comes back.
     */
    public function snooze(string $key, string $choice): int {
        global $USER;

        $item = $this->get_item($key);
        $now = (new DateTimeImmutable("@{$this->now}"))->setTimezone(core_date::get_user_timezone_object());
        $until = match ($choice) {
            'hours' => $now->modify('+3 hours'),
            'tomorrow' => $now->modify('+1 day')->setTime(8, 0),
            'week' => $now->modify('+7 days')->setTime(8, 0),
            default => throw new \moodle_exception('invalidaction'),
        };
        $until = $item->limit_snooze($until->getTimestamp(), $this->now);
        $this->snoozes->snooze((int) $USER->id, $item, $until, $this->now);
        $this->snoozed = null;
        return $until;
    }

    /**
     * Brings a snoozed item back.
     *
     * @param string $key Name of the item.
     */
    public function wake(string $key): void {
        global $USER;

        $this->snoozes->wake((int) $USER->id, $key);
        $this->snoozed = null;
    }

    /**
     * Marks a notification as read. Dates go away by themselves when the work is done.
     *
     * @param string $key Name of the item.
     */
    public function finish(string $key): void {
        global $DB, $USER;

        $item = $this->get_item($key);
        if ($item->type !== inbox_item::NEWS) {
            throw new \moodle_exception('invalidaction');
        }
        $record = $DB->get_record('notifications', ['id' => $item->id, 'useridto' => $USER->id], '*', MUST_EXIST);
        messages::mark_notification_as_read($record);
        $this->wake($key);
        $this->items = null;
    }

    /**
     * Returns an item of the current person.
     *
     * @param string $key Name of the item.
     * @return inbox_item
     */
    private function get_item(string $key): inbox_item {
        return $this->get_items()[$key] ?? throw new \moodle_exception('errorinboxgone', 'local_kenda');
    }

    /**
     * Returns the dates, the first one first.
     *
     * @return inbox_item[]
     */
    private function get_dates(): array {
        global $CFG;

        // The calendar needs its constants, and a page that only saves something has not loaded them.
        require_once($CFG->dirroot . '/calendar/lib.php');
        $events = calendar::get_action_events_by_timesort(
            $this->now - self::DAYS_BACK * DAYSECS,
            $this->now + self::DAYS_AHEAD * DAYSECS,
            null,
            self::LIMIT,
            true,
        );
        return array_map($this->create_date(...), array_values($events));
    }

    /**
     * Creates the item of a date.
     *
     * @param action_event_interface $event The event.
     * @return inbox_item
     */
    private function create_date(action_event_interface $event): inbox_item {
        $courseid = (int) $event->get_course()?->get('id');
        $context = $courseid ? context_course::instance($courseid) : \context_system::instance();
        $details = [
            $courseid ? format_string($event->get_course()->get('fullname'), true, ['context' => $context]) : '',
            s($event->get_action()->get_name()),
        ];
        return new inbox_item(
            inbox_item::DATE,
            (int) $event->get_id(),
            format_string($event->get_name(), true, ['context' => $context]),
            implode(' &middot; ', array_filter($details, fn(string $detail) => $detail !== '')),
            $event->get_action()->get_url(),
            $event->get_times()->get_sort_time()->getTimestamp(),
        );
    }

    /**
     * Returns the notifications that were not read yet, the last one first.
     *
     * @return inbox_item[]
     */
    private function get_news(): array {
        $unread = array_filter(
            popup::get_popup_notifications(0, 'DESC', self::LIMIT),
            fn(stdClass $record) => $record->timeread === null,
        );
        // This page of Moodle marks the notification as read and opens what it is about.
        return array_map(fn(stdClass $record) => new inbox_item(
            inbox_item::NEWS,
            (int) $record->id,
            $this->get_subject($record) ?: get_string('notification', 'message'),
            userdate($record->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            new moodle_url('/message/output/popup/mark_notification_read.php', ['notificationid' => $record->id]),
            (int) $record->timecreated,
        ), array_values($unread));
    }

    /**
     * Returns the subject of a notification. Moodle stores some of them with entities, such as "A &amp; B".
     *
     * @param stdClass $record
     * @return string Escaped once.
     */
    private function get_subject(stdClass $record): string {
        return s(trim(html_entity_decode(strip_tags((string) $record->subject), ENT_QUOTES | ENT_HTML5)));
    }
}
