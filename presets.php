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
 * Page to choose, import and export presets.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_kenda\form\category_form;
use local_kenda\form\import_form;
use local_kenda\local\preset_exception;
use local_kenda\local\preset_manager;
use local_kenda\output\presets_page;
use local_kenda\output\studio_tabs;
use theme_kenda\output\warning;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$action = optional_param('presetaction', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

admin_externalpage_setup('local_kenda_presets');

$manager = new preset_manager();

if ($action === 'export') {
    $preset = $manager->get($id);
    send_file($preset->export(), "kenda-{$preset->get_shortname()}.json", 0, 0, true, true, 'application/json');
}

if ($action !== '') {
    require_sesskey();
    $type = \core\output\notification::NOTIFY_SUCCESS;
    try {
        $message = presets_page::run_action($manager, $action, $id);
    } catch (preset_exception $e) {
        $message = $e->getMessage();
        $type = \core\output\notification::NOTIFY_ERROR;
    }
    redirect($PAGE->url, $message, null, $type);
}

$categoryform = new category_form($PAGE->url->out(false), ['presets' => $manager->get_all()]);
$data = $categoryform->get_data();
if ($data) {
    $preset = $manager->get((int) $data->presetid);
    $category = core_course_category::get((int) $data->categoryid);
    $manager->assign($preset, (int) $category->id);
    redirect($PAGE->url, get_string('presetappliedcategory', 'local_kenda', [
        'preset' => $preset->get_name(),
        'category' => $category->get_formatted_name(),
    ]), null, \core\output\notification::NOTIFY_SUCCESS);
}

$importform = new import_form($PAGE->url->out(false));
$data = $importform->get_data();
if ($data) {
    // The form has already checked the file.
    $preset = $manager->import($importform->get_file_content('presetfile'), !empty($data->replace));
    redirect(
        $PAGE->url,
        get_string('presetimported', 'local_kenda', $preset->get_name()),
        null,
        \core\output\notification::NOTIFY_SUCCESS,
    );
}

$page = new presets_page($manager, $PAGE->url, $categoryform, $importform);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('presets', 'local_kenda'));
echo $OUTPUT->render_from_template('local_kenda/studio_tabs', (new studio_tabs('presets'))->export_for_template($OUTPUT));
echo warning::render(warning::WARNING, get_string('livepresets', 'local_kenda'), 'live');
echo $OUTPUT->render_from_template('local_kenda/presets_page', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
