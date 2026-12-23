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

namespace local_kenda\local;

use cache;
use core\check\check;
use core\check\manager;
use core\check\result;
use core_plugin_manager;
use moodle_url;

/**
 * What an administrator should look at: the status checks of Moodle and of plugins, and the state of plugins.
 *
 * Nothing here asks another server. Updates are those that Moodle has found itself.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class site_health {
    /** @var string[] Results that need a look, the worst first. */
    private const SERIOUS = [result::CRITICAL, result::ERROR, result::WARNING];

    /**
     * Returns what was found. It is kept for ten minutes in each language.
     *
     * @return array checks with name, summary, status and url; plugins with total, updates and missing.
     */
    public static function get(): array {
        $cache = cache::make('local_kenda', 'sitehealth');
        $data = $cache->get(current_language());
        if (!is_array($data)) {
            $data = ['checks' => self::get_checks(), 'plugins' => self::get_plugins()];
            $cache->set(current_language(), $data);
        }
        return $data;
    }

    /**
     * Runs the checks of the status report.
     *
     * @return array[] Those that need a look.
     */
    private static function get_checks(): array {
        $found = [];
        foreach (manager::get_checks('status') as $check) {
            try {
                $found[] = self::export_check($check);
            } catch (\Throwable $e) {
                debugging("The check {$check->get_ref()} failed: {$e->getMessage()}", DEBUG_DEVELOPER, $e->getTrace());
            }
        }
        $found = array_values(array_filter($found));
        $rank = array_flip(self::SERIOUS);
        usort($found, fn(array $a, array $b) => $rank[$a['status']] <=> $rank[$b['status']]);
        return $found;
    }

    /**
     * Runs a check.
     *
     * @param check $check The check.
     * @return array|null Null if everything is fine.
     */
    private static function export_check(check $check): ?array {
        $result = $check->get_result();
        if (!in_array($result->get_status(), self::SERIOUS, true)) {
            return null;
        }
        $link = $check->get_action_link()?->url;
        $url = $link ? new moodle_url($link) : new moodle_url('/report/status/index.php', ['detail' => $check->get_ref()]);
        return [
            'name' => $check->get_name(),
            'summary' => trim(html_entity_decode(strip_tags($result->get_summary()), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'status' => $result->get_status(),
            'url' => $url->out(false),
        ];
    }

    /**
     * Counts the plugins that are not part of Moodle.
     *
     * @return int[]
     */
    private static function get_plugins(): array {
        $counts = ['total' => 0, 'updates' => 0, 'missing' => 0];
        foreach (core_plugin_manager::instance()->get_plugins() as $plugins) {
            foreach ($plugins as $plugin) {
                $counts['total'] += (int) !$plugin->is_standard();
                $counts['updates'] += (int) (bool) $plugin->available_updates();
                $counts['missing'] += (int) ($plugin->get_status() === core_plugin_manager::PLUGIN_STATUS_MISSING);
            }
        }
        return $counts;
    }
}
