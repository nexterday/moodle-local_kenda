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
use core_external\external_single_structure;
use core_external\external_value;
use local_kenda\local\pin_manager;
use local_kenda\local\shell_provider;
use moodle_url;

/**
 * Web service to pin a page to one's own navigation, or to remove the pin.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class toggle_pin extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'url' => new external_value(PARAM_LOCALURL, 'The page, from the root of the site, such as /my/'),
            'title' => new external_value(PARAM_TEXT, 'Title of the page'),
        ]);
    }

    /**
     * Pins the page, or removes the pin.
     *
     * @param string $url The page.
     * @param string $title Its title.
     * @return array
     */
    public static function execute(string $url, string $title): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), ['url' => $url, 'title' => $title]);
        $context = context_system::instance();
        self::validate_context($context);
        require_capability('local/kenda:managepins', $context);

        $key = str_starts_with($params['url'], '/') ? pin_manager::get_key(new moodle_url($params['url'])) : null;
        $title = trim($params['title']);
        if ($key === null || $title === '') {
            throw new \invalid_parameter_exception('A page of this site and a title are needed');
        }

        $pinned = (new pin_manager())->toggle((int) $USER->id, $key, $title);
        $item = shell_provider::create_pin($key, $title);
        return ['pinned' => $pinned, 'url' => $key, 'link' => $item->url->out(false), 'label' => $item->label];
    }

    /**
     * Describes the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'pinned' => new external_value(PARAM_BOOL, 'Whether the page is pinned now'),
            'url' => new external_value(PARAM_LOCALURL, 'The page, from the root of the site'),
            'link' => new external_value(PARAM_URL, 'Complete address of the page'),
            'label' => new external_value(PARAM_RAW, 'Title of the page as HTML'),
        ]);
    }
}
