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
use local_kenda\local\course_pulse;
use local_kenda\local\grading_item;
use local_kenda\local\grading_queue;
use local_kenda\local\start_rules;
use local_kenda\local\teaching_courses;
use moodle_url;
use stdClass;
use theme_kenda\local\course_list;

/**
 * The overview for people who teach: what waits for a grade, whom to check on, where people stopped, and the courses.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class teaching_overview implements renderable, templatable {
    /** @var int Largest number of rows in a card. */
    private const ROWS = 5;

    /** @var int Largest number of courses to look at. */
    private const MAX_COURSES = 10;

    /** @var array[] What was found in the courses that are running. */
    private array $pulse = [];

    /** @var int The time now. */
    private readonly int $now;

    /**
     * Creates the overview.
     *
     * @param string[] $cards What to show.
     * @param stdClass[] $courses The courses that the person teaches, by id.
     */
    public function __construct(
        /** @var string[] What to show. */
        private readonly array $cards,
        /** @var stdClass[] The courses by id. */
        private readonly array $courses,
    ) {
        $this->now = di::get(clock::class)->time();
    }

    /**
     * Returns the data for the template local_kenda/overview.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        if (array_diff($this->cards, ['grading'])) {
            $running = teaching_courses::get_running($this->courses);
            $this->pulse = course_pulse::get(array_slice($running, 0, self::MAX_COURSES, true));
        }
        $data = [
            'title' => get_string('overviewteaching', 'local_kenda'),
            'button' => get_string('mycourses'),
            'url' => course_list::get_url()->out(false),
        ];
        $cards = [];
        foreach ($this->cards as $card) {
            if ($card === 'grading') {
                $items = (new grading_queue($this->courses))->get_items();
                $data = $this->export_headline($items) + $data;
                $cards[] = $this->export_grading($items);
            } else {
                $cards[] = match ($card) {
                    'atrisk' => $this->export_people(),
                    'stuck' => $this->export_stopped(),
                    default => $this->export_courses(),
                };
            }
        }
        return $data + ['cards' => array_values(array_filter($cards))];
    }

    /**
     * Returns the most important sentence, and the button.
     *
     * @param grading_item[] $items What waits for a grade.
     * @return array
     */
    private function export_headline(array $items): array {
        if (!$items) {
            return ['title' => get_string('gradingnothing', 'local_kenda')];
        }
        $amount = array_sum(array_column($items, 'amount'));
        return [
            'title' => get_string($amount === 1 ? 'gradingone' : 'gradingmany', 'local_kenda', $amount),
            'text' => get_string('gradingoldest', 'local_kenda', grading_page::format_wait($items[0]->oldest, $this->now)),
            'button' => get_string('gradingstart', 'local_kenda'),
            'url' => (new moodle_url('/local/kenda/grading.php', ['start' => 1]))->out(false),
        ];
    }

    /**
     * Returns the activities with work to grade. Without any, the headline has said everything.
     *
     * @param grading_item[] $items What waits for a grade.
     * @return array|null
     */
    private function export_grading(array $items): ?array {
        return $items ? [
            'name' => 'grading',
            'title' => get_string('grading', 'local_kenda'),
            'rows' => (new grading_page(new grading_queue($this->courses), array_slice($items, 0, self::ROWS)))->export_rows(),
            'allurl' => count($items) > self::ROWS ? (new moodle_url('/local/kenda/grading.php'))->out(false) : '',
        ] : null;
    }

    /**
     * Returns the people to check on.
     *
     * @return array
     */
    private function export_people(): array {
        $people = [];
        foreach ($this->pulse as $courseid => $data) {
            array_push($people, ...array_map(fn(array $person) => $person + ['courseid' => $courseid], $data['people']));
        }
        return [
            'name' => 'atrisk',
            'title' => get_string('people', 'local_kenda'),
            'intro' => get_string('people_desc', 'local_kenda'),
            'rows' => array_map(fn(array $person) => [
                'name' => s($person['name']),
                'note' => $this->get_course_name($person['courseid']),
                'detail' => implode(' ', $this->get_reasons($person)),
                'url' => (new moodle_url('/user/view.php', [
                    'id' => $person['id'],
                    'course' => $person['courseid'],
                ]))->out(false),
            ], course_pulse::sort_people($people)),
            'empty' => get_string('peoplenone', 'local_kenda'),
        ];
    }

    /**
     * Says why somebody is in the list.
     *
     * @param array $person The person.
     * @return string[]
     */
    private function get_reasons(array $person): array {
        $reasons = [];
        if ($person['access'] !== null) {
            $days = intdiv($this->now - $person['access'], DAYSECS);
            $reasons[] = $person['access']
                ? get_string('peoplequiet', 'local_kenda', $days) : get_string('peoplenever', 'local_kenda');
        }
        if ($person['missing']) {
            $reasons[] = get_string('peoplemissing', 'local_kenda', $person['missing']);
        }
        return $reasons;
    }

    /**
     * Returns the steps before which several people stopped.
     *
     * @return array
     */
    private function export_stopped(): array {
        $steps = [];
        foreach ($this->pulse as $courseid => $data) {
            foreach ($data['stopped'] as $cmid => $amount) {
                $cm = get_fast_modinfo($this->courses[$courseid])->cms[$cmid] ?? null;
                if ($cm?->uservisible) {
                    $steps[] = [
                        'hasnumber' => true,
                        'number' => $amount,
                        'name' => $cm->get_formatted_name(),
                        'note' => $this->get_course_name($courseid),
                        'detail' => '',
                        'url' => ($cm->url ?? new moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
                    ];
                }
            }
        }
        usort($steps, fn(array $a, array $b) => $b['number'] <=> $a['number']);
        return [
            'name' => 'stuck',
            'title' => get_string('stopped', 'local_kenda'),
            'intro' => get_string('stopped_desc', 'local_kenda', start_rules::get_number('stoppeddays')),
            'rows' => array_slice($steps, 0, self::ROWS),
            'empty' => get_string('stoppednone', 'local_kenda'),
        ];
    }

    /**
     * Returns the courses with the number of people who were there this week.
     *
     * @return array
     */
    private function export_courses(): array {
        $rows = [];
        foreach (array_slice($this->pulse, 0, self::ROWS, true) as $courseid => $data) {
            $hasnumbers = $data['active'] !== null && $data['total'];
            $rows[] = [
                'name' => $this->get_course_name($courseid),
                'note' => $hasnumbers ? get_string('coursesactive', 'local_kenda', $data) : '',
                'detail' => '',
                'url' => (new moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
                'hasmeter' => $hasnumbers,
                'percent' => $hasnumbers ? (int) floor(100 * $data['active'] / $data['total']) : 0,
            ];
        }
        return [
            'name' => 'coursehealth',
            'title' => get_string('courseswatch', 'local_kenda'),
            'rows' => $rows,
            'empty' => get_string('coursesnone', 'local_kenda'),
            'allurl' => count($this->courses) > count($rows) ? course_list::get_url()->out(false) : '',
        ];
    }

    /**
     * Returns the name of a course.
     *
     * @param int $courseid The course.
     * @return string HTML.
     */
    private function get_course_name(int $courseid): string {
        return format_string($this->courses[$courseid]->fullname, true, ['context' => context_course::instance($courseid)]);
    }
}
