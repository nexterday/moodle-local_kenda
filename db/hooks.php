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
 * Hook callbacks of the Kenda engine.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \theme_kenda\hook\site_tokens::class,
        'callback' => [\local_kenda\hook_callbacks::class, 'site_tokens'],
    ],
    [
        'hook' => \theme_kenda\hook\feature_defaults::class,
        'callback' => [\local_kenda\hook_callbacks::class, 'feature_defaults'],
    ],
    [
        'hook' => \theme_kenda\hook\build_shell::class,
        'callback' => [\local_kenda\hook_callbacks::class, 'build_shell'],
    ],
    [
        'hook' => \theme_kenda\hook\build_home::class,
        'callback' => [\local_kenda\hook_callbacks::class, 'build_home'],
    ],
    [
        'hook' => \theme_kenda\hook\build_logo::class,
        'callback' => [\local_kenda\hook_callbacks::class, 'build_logo'],
    ],
    [
        'hook' => \theme_kenda\hook\build_exam::class,
        'callback' => [\local_kenda\hook_callbacks::class, 'build_exam'],
    ],
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => [\local_kenda\hook_callbacks::class, 'before_standard_head_html_generation'],
    ],
];
