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
 * Page with the links that the site added to the navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_kenda\local\node_manager;
use local_kenda\output\navigation_page;
use local_kenda\output\studio_tabs;
use theme_kenda\output\warning;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$action = optional_param('nodeaction', '', PARAM_ALPHA);

admin_externalpage_setup('local_kenda_navigation');

$manager = new node_manager();

if ($action !== '') {
    require_sesskey();
    $message = navigation_page::run_action($manager, $action, required_param('id', PARAM_INT));
    redirect($PAGE->url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

$page = new navigation_page($manager);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('navigation', 'local_kenda'));
echo $OUTPUT->render_from_template('local_kenda/studio_tabs', (new studio_tabs('navigation'))->export_for_template($OUTPUT));
echo warning::render(warning::WARNING, get_string('livenavigation', 'local_kenda'), 'live');
echo warning::render(warning::WARNING, get_string('nodenotlocked', 'local_kenda'), 'hidden');
echo $OUTPUT->render_from_template('local_kenda/navigation_page', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
