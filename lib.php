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
use local_kenda\local\logo_store;
use local_kenda\local\teaching_courses;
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
    // People who teach nowhere are refused, before the session is closed.
    $courses = $space === 'teaching' ? teaching_courses::require_any() : [];

    // This can take a moment in many courses. Other pages of the same person do not have to wait for it.
    \core\session\manager::write_close();
    $cards = decks::get_cards($space);
    $overview = $space === 'admin' ? new admin_overview($cards) : new teaching_overview($cards, $courses);
    $output = $PAGE->get_renderer('core');
    return $output->render_from_template('local_kenda/overview_cards', $overview->export_for_template($output));
}

/**
 * Sends a logo. Everybody may see it, also on the login page.
 *
 * @param stdClass $course The course.
 * @param stdClass|null $cm The activity.
 * @param context $context The context.
 * @param string $filearea The file area.
 * @param array $args The item id and the name of the file.
 * @param bool $forcedownload Whether to download the file.
 * @param array $options More options.
 * @return bool False if there is no such file.
 */
function local_kenda_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []): bool {
    $file = $context instanceof context_system && $filearea === logo_store::AREA
        ? logo_store::get_file(implode('/', $args)) : null;
    if (!$file) {
        return false;
    }
    // A new image always gets a new address.
    send_stored_file($file, YEARSECS, 0, $forcedownload, ['cacheability' => 'public', 'immutable' => true] + $options);
}

/**
 * Adds the page for the look to the navigation of a category.
 *
 * @param navigation_node $navigation The navigation.
 * @param context $context The category.
 */
function local_kenda_extend_navigation_category_settings(navigation_node $navigation, context $context): void {
    if (has_capability('local/kenda:managepresets', $context)) {
        $navigation->add(
            get_string('categorylook', 'local_kenda'),
            new moodle_url('/local/kenda/category.php', ['categoryid' => $context->instanceid]),
            navigation_node::TYPE_SETTING,
            null,
            'local_kenda_category',
            new pix_icon('i/settings', ''),
        );
    }
}
