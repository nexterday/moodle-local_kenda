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
 * Web services of the Kenda engine.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_kenda_apply_preset' => [
        'classname' => \local_kenda\external\apply_preset::class,
        'description' => 'Uses a preset for the whole site or for a course category.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/kenda:managepresets, local/kenda:publish',
    ],
    'local_kenda_move_node' => [
        'classname' => \local_kenda\external\move_node::class,
        'description' => 'Moves a link that the site added to the navigation.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/kenda:managenavigation',
    ],
    'local_kenda_toggle_pin' => [
        'classname' => \local_kenda\external\toggle_pin::class,
        'description' => 'Pins a page to the navigation of the current person, or removes the pin.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/kenda:managepins',
    ],
];
