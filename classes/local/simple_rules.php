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

use moodle_page;

/**
 * Where people who learn get Simple view: in the courses of some categories, and for the members of some cohorts.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class simple_rules {
    /**
     * Creates the rules.
     *
     * @param int[] $categories Ids of course categories. Those below them count as well.
     * @param int[] $cohorts Ids of cohorts.
     */
    public function __construct(
        /** @var int[] Ids of course categories. */
        public readonly array $categories = [],
        /** @var int[] Ids of cohorts. */
        public readonly array $cohorts = [],
    ) {
    }

    /**
     * Reads the rules of the site.
     *
     * @return self
     */
    public static function load(): self {
        $config = get_config('local_kenda');
        return new self(self::read($config->simplecategories ?? ''), self::read($config->simplecohorts ?? ''));
    }

    /**
     * Saves the rules, and adds the change to the log of the configuration.
     */
    public function save(): void {
        $old = self::load();
        foreach (['categories', 'cohorts'] as $name) {
            $before = implode(',', $old->$name);
            $after = implode(',', $this->$name);
            if ($before !== $after) {
                set_config("simple{$name}", $after, 'local_kenda');
                add_to_config_log("simple{$name}", $before, $after, 'local_kenda');
            }
        }
    }

    /**
     * Tells whether there are any rules.
     *
     * @return bool
     */
    public function has_any(): bool {
        return $this->categories || $this->cohorts;
    }

    /**
     * Tells whether a page is for Simple view. The theme decides whether the person is one who learns there.
     *
     * @param moodle_page $page The page.
     * @param user_facts $facts What is known about the person.
     * @return bool
     */
    public function apply_to(moodle_page $page, user_facts $facts): bool {
        if ($this->cohorts && array_intersect($this->cohorts, $facts->get_cohorts())) {
            return true;
        }
        if (!$this->categories) {
            return false;
        }
        if ((int) $page->course->id !== (int) SITEID) {
            return $this->has_category($page->category->path ?? '');
        }
        // Pages such as the dashboard follow if all courses do. Otherwise the navigation would be missing for the others.
        $paths = $facts->get_category_paths();
        return $paths && count(array_filter($paths, $this->has_category(...))) === count($paths);
    }

    /**
     * Tells whether a category, or one above it, is in the list.
     *
     * @param string $path Path of the category, such as /3/7.
     * @return bool
     */
    private function has_category(string $path): bool {
        return (bool) array_intersect($this->categories, array_map('intval', explode('/', trim($path, '/'))));
    }

    /**
     * Reads a list of ids.
     *
     * @param string $value Ids with commas between them.
     * @return int[]
     */
    private static function read(string $value): array {
        return array_values(array_filter(array_map('intval', explode(',', $value))));
    }
}
