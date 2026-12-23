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
use core\di;
use core\hook\manager;
use local_kenda\hook\collect_grading;
use moodle_url;
use stdClass;

/**
 * Everything that waits for a grade of the current person, in all courses. What has waited longest comes first.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grading_queue {
    /** @var grading_source[] The activities that are known here, by module. */
    private readonly array $sources;

    /**
     * Creates the queue.
     *
     * @param stdClass[] $courses The courses that the person teaches, by id.
     */
    public function __construct(
        /** @var stdClass[] The courses by id. */
        private readonly array $courses,
    ) {
        $this->sources = ['assign' => new assign_source(), 'quiz' => new quiz_source()];
    }

    /**
     * Returns what waits.
     *
     * @param bool $fresh Whether to look again, and not use what was found a few minutes ago.
     * @return grading_item[]
     */
    public function get_items(bool $fresh = false): array {
        global $USER;

        $cache = cache::make('local_kenda', 'grading');
        $data = $fresh ? false : $cache->get((int) $USER->id);
        if (!is_array($data)) {
            $data = array_map(fn(grading_item $item) => $item->to_array(), $this->collect());
            $cache->set((int) $USER->id, $data);
        }
        // Roles can have changed since then.
        $items = array_map(grading_item::from_array(...), $data);
        return array_values(array_filter($items, $this->is_visible(...)));
    }

    /**
     * Tells whether the current person may still see an item.
     *
     * @param grading_item $item The item.
     * @return bool
     */
    private function is_visible(grading_item $item): bool {
        $cm = $this->get_cm($item);
        $source = $this->sources[$cm?->modname] ?? null;
        return $cm && ($source ? $source->can_grade($cm) : $cm->uservisible);
    }

    /**
     * Forgets what was found for a person.
     *
     * @param int $userid The person.
     */
    public static function forget(int $userid): void {
        cache::make('local_kenda', 'grading')->delete($userid);
    }

    /**
     * Returns the page where grading starts.
     *
     * @param int $cmid The activity, 0 for the one that has waited longest.
     * @return moodle_url|null Null if nothing waits there.
     */
    public function get_start_url(int $cmid = 0): ?moodle_url {
        $items = $this->get_items(true);
        if ($cmid) {
            $items = array_values(array_filter($items, fn(grading_item $item) => $item->cmid === $cmid));
        }
        if (!$items) {
            return null;
        }
        $cm = $this->get_cm($items[0]);
        $source = $this->sources[$cm->modname] ?? null;
        $groups = teaching_courses::get_groups($this->courses[$items[0]->courseid], $cm);
        return $source ? $source->get_start_url($cm, $groups) : $items[0]->url;
    }

    /**
     * Returns the activity of an item.
     *
     * @param grading_item $item The item.
     * @return \cm_info|null Null if the person does not teach the course, or if the activity is gone.
     */
    public function get_cm(grading_item $item): ?\cm_info {
        $course = $this->courses[$item->courseid] ?? null;
        return $course ? get_fast_modinfo($course)->cms[$item->cmid] ?? null : null;
    }

    /**
     * Looks into all activities.
     *
     * @return grading_item[]
     */
    private function collect(): array {
        if (!$this->courses) {
            return [];
        }
        $items = array_merge(...array_values(array_map(
            fn(grading_source $source) => $source->collect($this->courses),
            $this->sources,
        )));
        $hook = new collect_grading($this->courses);
        try {
            di::get(manager::class)->dispatch($hook);
        } catch (\Throwable $e) {
            debugging("A plugin could not say what waits for a grade: {$e->getMessage()}", DEBUG_DEVELOPER, $e->getTrace());
        }
        $items = [...$items, ...array_filter($hook->get_items(), fn(grading_item $item) => $item->amount > 0)];
        usort($items, fn(grading_item $a, grading_item $b) => [$a->oldest, $a->cmid] <=> [$b->oldest, $b->cmid]);
        return $items;
    }
}
