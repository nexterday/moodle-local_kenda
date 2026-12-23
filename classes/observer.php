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

namespace local_kenda;

use core\event\base;
use core\event\course_category_deleted;
use core\event\user_deleted;
use local_kenda\local\grading_queue;
use local_kenda\local\pin_manager;
use local_kenda\local\preset_manager;
use local_kenda\local\studio\version_manager;

/**
 * Cleans up when something in Moodle is deleted.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * Forgets the preset of a deleted category.
     *
     * @param course_category_deleted $event The event.
     */
    public static function course_category_deleted(course_category_deleted $event): void {
        (new preset_manager())->unassign((int) $event->objectid);
        // Its logo is not public any longer.
        (new version_manager())->clean();
    }

    /**
     * Deletes the pins of a deleted person.
     *
     * @param user_deleted $event The event.
     */
    public static function user_deleted(user_deleted $event): void {
        (new pin_manager())->delete_all((int) $event->objectid);
    }

    /**
     * Counts again what waits for a grade, after the person who sees the number has graded something.
     *
     * @param base $event The event.
     */
    public static function work_graded(base $event): void {
        if ($event->userid > 0) {
            grading_queue::forget((int) $event->userid);
        }
    }
}
