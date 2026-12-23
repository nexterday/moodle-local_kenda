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

use context_course;
use core\clock;
use core\di;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use local_kenda\local\grading_item;
use local_kenda\local\grading_queue;
use moodle_url;

/**
 * Everything that waits for a grade, one activity after the other.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grading_page implements renderable, templatable {
    /** @var int The time now. */
    private readonly int $now;

    /**
     * Creates the page.
     *
     * @param grading_queue $queue The queue.
     * @param grading_item[] $items What to show of it.
     */
    public function __construct(
        /** @var grading_queue The queue. */
        private readonly grading_queue $queue,
        /** @var grading_item[] What to show of it. */
        private readonly array $items,
    ) {
        $this->now = di::get(clock::class)->time();
    }

    /**
     * Says how long something has waited.
     *
     * @param int $since When it was handed in.
     * @param int $now The time now.
     * @return string
     */
    public static function format_wait(int $since, int $now): string {
        $days = max(0, intdiv($now - $since, DAYSECS));
        return match ($days) {
            0 => get_string('waittoday', 'local_kenda'),
            1 => get_string('waitday', 'local_kenda'),
            default => get_string('waitdays', 'local_kenda', $days),
        };
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $amount = array_sum(array_column($this->items, 'amount'));
        return [
            'nothing' => !$this->items,
            'title' => get_string($amount === 1 ? 'gradingone' : 'gradingmany', 'local_kenda', $amount),
            'starturl' => (new moodle_url('/local/kenda/grading.php', ['start' => 1]))->out(false),
            'rows' => $this->export_rows(),
        ];
    }

    /**
     * Returns the activities.
     *
     * @return array[]
     */
    public function export_rows(): array {
        $rows = [];
        foreach ($this->items as $item) {
            $cm = $this->queue->get_cm($item);
            $context = context_course::instance($item->courseid);
            $rows[] = [
                'hasnumber' => true,
                'number' => $item->amount,
                'name' => $cm->get_formatted_name(),
                'note' => format_string($cm->get_course()->fullname, true, ['context' => $context]),
                'detail' => self::format_wait($item->oldest, $this->now),
                'url' => (new moodle_url('/local/kenda/grading.php', ['cmid' => $item->cmid]))->out(false),
            ];
        }
        return $rows;
    }
}
