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
 * The Studio: change the look, the start pages and the additions of Kenda in a draft, and go back to older versions.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_kenda\form\additions_form;
use local_kenda\form\look_form;
use local_kenda\form\start_form;
use local_kenda\local\preset_manager;
use local_kenda\local\studio\additions_section;
use local_kenda\local\studio\start_section;
use local_kenda\local\studio\studio_exception;
use local_kenda\local\studio\version_manager;
use local_kenda\output\studio_page;
use local_kenda\output\studio_tabs;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$section = optional_param('section', 'look', PARAM_ALPHA);
$action = optional_param('studioaction', '', PARAM_ALPHA);
if (!in_array($section, studio_page::SECTIONS, true)) {
    $section = 'look';
}

admin_externalpage_setup('local_kenda_studio', '', ['section' => $section], new moodle_url('/local/kenda/studio.php'));

$manager = new version_manager();

if ($action !== '') {
    require_sesskey();
    $type = \core\output\notification::NOTIFY_SUCCESS;
    try {
        $id = optional_param('id', 0, PARAM_INT);
        $label = optional_param('label', '', PARAM_TEXT);
        $message = studio_page::run_action($manager, $action, $id, $label, optional_param('hash', '', PARAM_ALPHANUM));
    } catch (studio_exception $e) {
        $message = $e->getMessage();
        $type = \core\output\notification::NOTIFY_ERROR;
    }
    redirect($action === 'preview' ? new moodle_url('/my/') : $PAGE->url, $message, null, $type);
}

$draft = $manager->get_draft();
$hash = $draft?->get_hash() ?? '';
$name = $section === 'look' ? 'site' : $section;
$data = null;
$form = null;
if ($section === 'look') {
    $form = new look_form($PAGE->url->out(false), ['presets' => (new preset_manager())->get_all(), 'iscategory' => false]);
    $old = $manager->get_section($name, $draft);
    $data = $form->get_look($old['logo']);
    $form->set_look($old, $hash);
} else if ($section === 'start') {
    $form = new start_form($PAGE->url->out(false));
    $rules = $form->get_rules();
    $data = $rules ? start_section::export_rules($rules) : null;
    $form->set_rules(start_section::create_rules($manager->get_section($name, $draft)), $hash);
} else if ($section === 'additions') {
    $defaults = additions_section::get_defaults($manager->get_section('site', $draft));
    $form = new additions_form($PAGE->url->out(false), ['defaults' => $defaults]);
    $old = $manager->get_section($name, $draft);
    $data = $form->get_additions($old);
    $form->set_additions($old, $hash);
}

if ($data) {
    $type = \core\output\notification::NOTIFY_SUCCESS;
    try {
        $saved = $manager->save_draft($name, $data, $form->get_hash());
        $message = get_string($saved ? 'draftsaved' : 'draftsame', 'local_kenda');
    } catch (studio_exception $e) {
        $message = $e->getMessage();
        $type = \core\output\notification::NOTIFY_ERROR;
    }
    redirect($PAGE->url, $message, null, $type);
}

$page = new studio_page($manager, $section, $form ? $form->render() : '');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('studio', 'local_kenda'));
echo $OUTPUT->render_from_template('local_kenda/studio_tabs', (new studio_tabs($section))->export_for_template($OUTPUT));
echo $OUTPUT->render_from_template('local_kenda/studio_page', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
