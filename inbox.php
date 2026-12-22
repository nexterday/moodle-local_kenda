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
 * Page with the inbox and the pinned pages of the current person.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_kenda\local\inbox;
use local_kenda\output\inbox_page;

require_once(__DIR__ . '/../../config.php');

$itemaction = optional_param('itemaction', '', PARAM_ALPHA);
$pinaction = optional_param('pinaction', '', PARAM_ALPHA);

require_login(null, false);
if (isguestuser()) {
    throw new moodle_exception('noguest');
}

$context = context_system::instance();
$title = get_string('inbox', 'local_kenda');
$PAGE->set_context($context);
$PAGE->set_url('/local/kenda/inbox.php');
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$page = new inbox_page(new inbox(), has_capability('local/kenda:managepins', $context));

if ($itemaction !== '' || $pinaction !== '') {
    require_sesskey();
    $message = $itemaction !== '' ? $page->run_action($itemaction, required_param('key', PARAM_ALPHANUM))
        : $page->run_pin_action($pinaction, required_param('pin', PARAM_LOCALURL));
    redirect($PAGE->url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_kenda/inbox_page', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
