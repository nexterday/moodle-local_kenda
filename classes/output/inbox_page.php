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

namespace local_kenda\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use local_kenda\local\inbox;
use local_kenda\local\inbox_item;
use local_kenda\local\pin_manager;
use local_kenda\local\shell_provider;

/**
 * Page with the inbox and the pinned pages of the current person.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class inbox_page implements renderable, templatable {
    /** @var string[] The parts of the inbox in their order. */
    private const SECTIONS = ['overdue', 'soon', 'later', 'news', 'snoozed'];

    /**
     * Creates the page.
     *
     * @param inbox $inbox The inbox.
     * @param bool $canchange Whether the person may snooze items and change pins.
     */
    public function __construct(
        /** @var inbox The inbox. */
        private readonly inbox $inbox,
        /** @var bool Whether the person may snooze items and change pins. */
        private readonly bool $canchange,
    ) {
    }

    /**
     * Does what a button for an item asks for.
     *
     * @param string $action done, wake, or one of the choices for snoozing.
     * @param string $key Name of the item.
     * @return string Message about the result as HTML.
     */
    public function run_action(string $action, string $key): string {
        if ($action === 'done') {
            $this->inbox->finish($key);
            return get_string('inboxmarkedread', 'local_kenda');
        }

        $this->require_change();
        if ($action === 'wake') {
            $this->inbox->wake($key);
            return get_string('inboxwoken', 'local_kenda');
        }
        return get_string('inboxsnoozed', 'local_kenda', $this->format_time($this->inbox->snooze($key, $action)));
    }

    /**
     * Does what a button for a pinned page asks for.
     *
     * @param string $action up, down or remove.
     * @param string $url The page, from the root of this site.
     * @return string Message about the result as HTML, empty if there is nothing to say.
     */
    public function run_pin_action(string $action, string $url): string {
        global $USER;

        $this->require_change();
        $manager = new pin_manager();
        if ($action === 'remove') {
            $manager->remove((int) $USER->id, $url);
            return get_string('pinremoved', 'local_kenda');
        }
        if ($action === 'up' || $action === 'down') {
            $manager->move((int) $USER->id, $url, $action === 'up' ? -1 : 1);
            return '';
        }
        throw new \moodle_exception('invalidaction');
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $sections = array_fill_keys(self::SECTIONS, []);
        foreach ($this->inbox->get_items() as $item) {
            $sections[$this->get_section($item)][] = $this->export_item($item);
        }
        $filled = array_filter($sections);
        $pins = $this->export_pins();

        return [
            'sesskey' => sesskey(),
            'nothing' => !array_diff_key($filled, ['snoozed' => true]),
            'sections' => array_map(fn(string $name, array $items) => [
                'name' => $name,
                'label' => get_string("inbox_{$name}", 'local_kenda'),
                'items' => $items,
            ], array_keys($filled), $filled),
            'pins' => $pins,
            'haspins' => (bool) $pins,
        ];
    }

    /**
     * Returns the part of the inbox that an item belongs to.
     *
     * @param inbox_item $item The item.
     * @return string One of SECTIONS.
     */
    private function get_section(inbox_item $item): string {
        return match (true) {
            $this->inbox->get_snoozed_until($item) > 0 => 'snoozed',
            $item->type === inbox_item::NEWS => 'news',
            $item->time < $this->inbox->now => 'overdue',
            $item->time < $this->inbox->now + WEEKSECS => 'soon',
            default => 'later',
        };
    }

    /**
     * Returns the data of an item.
     *
     * @param inbox_item $item The item.
     * @return array
     */
    private function export_item(inbox_item $item): array {
        $until = $this->inbox->get_snoozed_until($item);
        $isnews = $item->type === inbox_item::NEWS;
        return [
            'key' => $item->get_key(),
            'title' => $item->title,
            'detail' => $item->detail,
            'url' => $item->url->out(false),
            'due' => $isnews ? '' : $this->format_time($item->time),
            'back' => $until ? get_string('inboxback', 'local_kenda', $this->format_time($until)) : '',
            'candone' => $isnews,
            'canwake' => $until && $this->canchange,
            'choices' => $until || !$this->canchange ? [] : array_map(fn(string $choice) => [
                'name' => $choice,
                'label' => get_string("snooze_{$choice}", 'local_kenda'),
            ], inbox::CHOICES),
            'cansnooze' => !$until && $this->canchange,
        ];
    }

    /**
     * Returns the data of the pinned pages.
     *
     * @return array[]
     */
    private function export_pins(): array {
        global $USER;

        $pins = $this->canchange ? (new pin_manager())->get((int) $USER->id) : [];
        $last = count($pins) - 1;
        $data = [];
        foreach ($pins as $url => $title) {
            $index = count($data);
            $pin = shell_provider::create_pin($url, $title, $index);
            $data[] = [
                'label' => $pin->label,
                'url' => $pin->url->out(false),
                'key' => $url,
                'canup' => $index > 0,
                'candown' => $index < $last,
            ];
        }
        return $data;
    }

    /**
     * Returns a time in the language and the time zone of the person.
     *
     * @param int $time The time.
     * @return string
     */
    private function format_time(int $time): string {
        return userdate($time, get_string('strftimedaydatetime', 'langconfig'));
    }

    /**
     * Refuses changes by people who may not make any.
     */
    private function require_change(): void {
        require_capability('local/kenda:managepins', \context_system::instance());
    }
}
