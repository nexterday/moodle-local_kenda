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
 * Adds the pages of the Kenda engine to the site administration.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('appearance', new admin_externalpage(
    'local_kenda_studio',
    new lang_string('studio', 'local_kenda'),
    new moodle_url('/local/kenda/studio.php'),
    'local/kenda:managepresets',
));
$ADMIN->add('appearance', new admin_externalpage(
    'local_kenda_presets',
    new lang_string('presets', 'local_kenda'),
    new moodle_url('/local/kenda/presets.php'),
    'local/kenda:managepresets',
));
$ADMIN->add('appearance', new admin_externalpage(
    'local_kenda_navigation',
    new lang_string('navigation', 'local_kenda'),
    new moodle_url('/local/kenda/navigation.php'),
    'local/kenda:managenavigation',
));
$ADMIN->add('appearance', new admin_externalpage(
    'local_kenda_simpleview',
    new lang_string('simpleview', 'local_kenda'),
    new moodle_url('/local/kenda/simpleview.php'),
    'local/kenda:managenavigation',
));
$ADMIN->add('reports', new admin_externalpage(
    'local_kenda_changed',
    new lang_string('changedsettings', 'local_kenda'),
    new moodle_url('/local/kenda/changed.php'),
    'moodle/site:config',
));
