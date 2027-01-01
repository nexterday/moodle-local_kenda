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

/**
 * What waits for a grade in all courses, and the way to the next piece of work.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_kenda\local\grading_queue;
use local_kenda\local\teaching_courses;
use local_kenda\output\grading_page;

require_once(__DIR__ . '/../../config.php');

$start = optional_param('start', false, PARAM_BOOL);
$cmid = optional_param('cmid', 0, PARAM_INT);

require_login(null, false);
if (isguestuser()) {
    throw new moodle_exception('noguest');
}

$title = get_string('grading', 'local_kenda');
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/kenda/grading.php');
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);

// People who may see this nowhere are refused.
// The list only has courses in which the person may see what waits, and activities that they may grade.
$queue = new grading_queue(teaching_courses::require_any());
if ($start || $cmid) {
    $url = $queue->get_start_url($cmid);
    // Somebody else can have graded it in the meantime.
    redirect($url ?? $PAGE->url, $url ? '' : get_string('gradinggone', 'local_kenda'));
}

$page = new grading_page($queue, $queue->get_items(true));
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_kenda/grading_page', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
