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

use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_value;
use local_kenda\local\node_manager;

/**
 * Web service to move a link of the navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class move_node extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'The link'),
            'beforeid' => new external_value(PARAM_INT, 'The link in the same list that comes after it, 0 for the end'),
        ]);
    }

    /**
     * Moves the link.
     *
     * @param int $id The link.
     * @param int $beforeid The link that comes after it.
     * @return int[]
     */
    public static function execute(int $id, int $beforeid): array {
        $params = self::validate_parameters(self::execute_parameters(), ['id' => $id, 'beforeid' => $beforeid]);
        $context = context_system::instance();
        self::validate_context($context);
        require_capability('local/kenda:managenavigation', $context);

        $manager = new node_manager();
        return $manager->move_before($manager->get($params['id']), $params['beforeid']);
    }

    /**
     * Describes the result.
     *
     * @return external_multiple_structure
     */
    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_value(PARAM_INT, 'A link'),
            'All links in the same place in their order, each followed by the links in its list',
        );
    }
}
