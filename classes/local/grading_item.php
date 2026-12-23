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
 * Work in one activity that waits for a grade.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class grading_item {
    /**
     * Creates the item.
     *
     * @param int $courseid The course.
     * @param int $cmid The activity.
     * @param int $amount Number of pieces of work.
     * @param int $oldest When the oldest one was handed in.
     * @param moodle_url $url The page for grading.
     */
    public function __construct(
        /** @var int The course. */
        public readonly int $courseid,
        /** @var int The activity. */
        public readonly int $cmid,
        /** @var int Number of pieces of work. */
        public readonly int $amount,
        /** @var int When the oldest one was handed in. */
        public readonly int $oldest,
        /** @var moodle_url The page for grading. */
        public readonly moodle_url $url,
    ) {
    }

    /**
     * Returns the item as plain data for the cache.
     *
     * @return array
     */
    public function to_array(): array {
        return [$this->courseid, $this->cmid, $this->amount, $this->oldest, $this->url->out(false)];
    }

    /**
     * Creates an item from the cache.
     *
     * @param array $data The data from to_array().
     * @return self
     */
    public static function from_array(array $data): self {
        [$courseid, $cmid, $amount, $oldest, $url] = $data;
        return new self($courseid, $cmid, $amount, $oldest, new moodle_url($url));
    }
}
