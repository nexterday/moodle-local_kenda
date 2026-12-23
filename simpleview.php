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
 * Page to choose where people get Simple view.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_kenda\form\simple_form;
use local_kenda\local\simple_reach;
use local_kenda\local\simple_rules;
use local_kenda\output\studio_tabs;
use theme_kenda\output\warning;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_kenda_simpleview');

$old = simple_rules::load();
$form = new simple_form($PAGE->url->out(false));
$form->set_rules($old);
$rules = $form->get_rules($old);
if ($rules) {
    $rules->save();
    redirect($PAGE->url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('simpleview', 'local_kenda'));
echo $OUTPUT->render_from_template('local_kenda/studio_tabs', (new studio_tabs('simple'))->export_for_template($OUTPUT));
echo html_writer::tag('p', get_string('simpleview_desc', 'local_kenda'));
echo warning::render(warning::WARNING, get_string('livesimple', 'local_kenda'), 'live');
if ($old->has_any()) {
    echo warning::render(
        warning::WARNING,
        get_string('simplereach', 'local_kenda', simple_reach::count($old)),
        'reach',
    );
}
$form->display();
echo $OUTPUT->footer();
