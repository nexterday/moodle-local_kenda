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

namespace local_kenda\external;

use context_coursecat;
use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_kenda\local\preset_manager;
use local_kenda\local\studio\version_manager;

/**
 * Web service that uses a preset for the site or for a category.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class apply_preset extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'shortname' => new external_value(PARAM_ALPHANUMEXT, 'Technical name of the preset'),
            'categoryid' => new external_value(PARAM_INT, 'Course category, 0 for the whole site', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Uses the preset.
     *
     * @param string $shortname Technical name of the preset.
     * @param int $categoryid The category, 0 for the site.
     * @return array
     */
    public static function execute(string $shortname, int $categoryid = 0): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'shortname' => $shortname,
            'categoryid' => $categoryid,
        ]);

        $context = $params['categoryid'] ? context_coursecat::instance($params['categoryid']) : context_system::instance();
        self::validate_context($context);
        require_capability('local/kenda:managepresets', $context);
        if (!$params['categoryid']) {
            // The change shows at once for everybody.
            require_capability('local/kenda:publish', $context);
        }

        $manager = new preset_manager();
        $preset = $manager->get_by_shortname($params['shortname']);
        $assign = fn() => $manager->assign($preset, $params['categoryid']);
        if ($params['categoryid']) {
            $assign();
        } else {
            (new version_manager())->change(html_entity_decode($preset->get_name(), ENT_QUOTES, 'UTF-8'), $assign);
        }

        return ['presetid' => $preset->id, 'categoryid' => $params['categoryid']];
    }

    /**
     * Describes the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'presetid' => new external_value(PARAM_INT, 'Id of the preset'),
            'categoryid' => new external_value(PARAM_INT, 'The category it is used for, 0 for the whole site'),
        ]);
    }
}
