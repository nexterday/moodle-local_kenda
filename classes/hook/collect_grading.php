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

namespace local_kenda\hook;

use local_kenda\local\grading_item;
use stdClass;

/**
 * Asks which work waits for a grade.
 *
 * Assignments and quizzes are known already. Plugins with other work that people grade can add it here. They have to check
 * that the current person may grade it, and that groups are respected.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows a plugin to add work that waits for a grade to the overview of the Kenda engine.')]
#[\core\attribute\tags('local_kenda', 'grade')]
final class collect_grading {
    /** @var grading_item[] What was added. */
    private array $items = [];

    /**
     * Creates the hook.
     *
     * @param stdClass[] $courses The courses that the current person teaches, by id.
     */
    public function __construct(
        /** @var stdClass[] The courses that the current person teaches, by id. */
        public readonly array $courses,
    ) {
    }

    /**
     * Adds work in one activity.
     *
     * @param grading_item $item The work.
     */
    public function add_item(grading_item $item): void {
        $this->items[] = $item;
    }

    /**
     * Returns what was added.
     *
     * @return grading_item[]
     */
    public function get_items(): array {
        return $this->items;
    }
}
