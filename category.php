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
 * The look of a category.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_kenda\form\look_form;
use local_kenda\local\look;
use local_kenda\local\preset_manager;
use local_kenda\local\studio\version_manager;
use local_kenda\output\look_sample;
use theme_kenda\output\warning;

require_once(__DIR__ . '/../../config.php');

$categoryid = required_param('categoryid', PARAM_INT);

require_login();
$category = core_course_category::get($categoryid);
$context = context_coursecat::instance($category->id);
require_capability('local/kenda:managepresets', $context);

$url = new moodle_url('/local/kenda/category.php', ['categoryid' => $category->id]);
$PAGE->set_url($url);
$PAGE->set_category_by_id($category->id);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('categorylook', 'local_kenda'));
$PAGE->set_heading($category->get_formatted_name());

$manager = new preset_manager();
$assigned = $manager->get_assignments()[$category->id] ?? 0;
$old = $assigned ? $manager->get_category_looks()[$category->id] : new look();

$form = new look_form($url->out(false), ['presets' => $manager->get_all(), 'iscategory' => true]);
$data = $form->get_look($old->logo);
if ($data) {
    if ($data['preset'] === '') {
        $manager->unassign((int) $category->id);
    } else {
        $manager->assign($manager->get_by_shortname($data['preset']), (int) $category->id, look::from_array($data));
    }
    (new version_manager())->clean();
    redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}
$form->set_look(['preset' => $assigned ? $manager->get($assigned)->get_shortname() : ''] + $old->to_array());

$default = $manager->get_category_preset($category->path) ?? $manager->get_site_preset();
$sample = new look_sample($manager->get_all(), $default);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('categorylook', 'local_kenda'));
echo warning::render(warning::WARNING, get_string('livecategory', 'local_kenda'), 'live');
echo $OUTPUT->render_from_template('local_kenda/category_page', [
    'form' => $form->render(),
    'sample' => $sample->export_for_template($OUTPUT),
]);
echo $OUTPUT->footer();
