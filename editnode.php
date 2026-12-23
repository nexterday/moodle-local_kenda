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
 * Page to add or change a link in the navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_kenda\form\node_form;
use local_kenda\local\node_manager;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$id = optional_param('id', 0, PARAM_INT);

$listurl = new moodle_url('/local/kenda/navigation.php');
$url = new moodle_url('/local/kenda/editnode.php', $id ? ['id' => $id] : []);
admin_externalpage_setup('local_kenda_navigation', '', null, $url);

$manager = new node_manager();
$node = $id ? $manager->get($id) : null;
$form = new node_form($url->out(false), ['id' => $id]);

if ($form->is_cancelled()) {
    redirect($listurl);
}

$changed = $form->get_node($node);
if ($changed) {
    $manager->save($changed);
    redirect(
        $listurl,
        get_string('nodesaved', 'local_kenda', $changed->get_label()),
        null,
        \core\output\notification::NOTIFY_SUCCESS,
    );
}

if ($node && !$form->is_submitted()) {
    $form->set_node($node);
}

$title = get_string($node ? 'editnode' : 'addnode', 'local_kenda');
$PAGE->navbar->add($title);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$form->display();
echo $OUTPUT->footer();
