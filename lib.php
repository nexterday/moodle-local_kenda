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
 * Callbacks of the Kenda engine.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_kenda\local\decks;
use local_kenda\output\admin_overview;
use local_kenda\output\teaching_overview;

/**
 * Returns the overview at the top of the dashboard for people who teach or manage.
 *
 * @param array $args space, teaching or admin.
 * @return string HTML.
 */
function local_kenda_output_fragment_overview(array $args): string {
    global $PAGE;

    $space = clean_param($args['space'] ?? '', PARAM_ALPHA);
    if (!isloggedin() || isguestuser() || !in_array($space, ['teaching', 'admin'], true)) {
        throw new invalid_parameter_exception('There is no overview for this');
    }
    if ($space === 'admin') {
        require_capability('moodle/site:config', context_system::instance());
    }

    // This can take a moment in many courses. Other pages of the same person do not have to wait for it.
    \core\session\manager::write_close();
    $cards = decks::get_cards($space);
    $overview = $space === 'admin' ? new admin_overview($cards) : new teaching_overview($cards);
    $output = $PAGE->get_renderer('core');
    return $output->render_from_template('local_kenda/overview_cards', $overview->export_for_template($output));
}
