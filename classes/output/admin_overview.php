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

namespace local_kenda\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use local_kenda\local\site_health;
use moodle_url;

/**
 * The overview for administrators: what needs a look, and the state of the plugins.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_overview implements renderable, templatable {
    /** @var int Largest number of checks. */
    private const ROWS = 5;

    /**
     * Creates the overview.
     *
     * @param string[] $cards What to show.
     */
    public function __construct(
        /** @var string[] What to show. */
        private readonly array $cards,
    ) {
    }

    /**
     * Returns the data for the template local_kenda/overview.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        ['checks' => $checks, 'plugins' => $plugins] = site_health::get();
        $amount = count($checks);
        $hashub = in_array('adminhub', $this->cards, true);
        return [
            'title' => $hashub ? match ($amount) {
                0 => get_string('healthfine', 'local_kenda'),
                1 => get_string('healthone', 'local_kenda'),
                default => get_string('healthmany', 'local_kenda', $amount),
            } : get_string('administrationsite'),
            'button' => get_string($amount && $hashub ? 'healthreport' : 'healthadmin', 'local_kenda'),
            'url' => (new moodle_url($amount && $hashub ? '/report/status/index.php' : '/admin/search.php'))->out(false),
            'cards' => array_values(array_filter(array_map(fn(string $card) => match ($card) {
                'adminhub' => $this->export_checks($checks),
                'plugins' => $this->export_plugins($plugins),
                default => null,
            }, $this->cards))),
        ];
    }

    /**
     * Returns the checks that need a look. Without any, the headline has said everything.
     *
     * @param array[] $checks The checks.
     * @return array|null
     */
    private function export_checks(array $checks): ?array {
        return $checks ? [
            'name' => 'adminhub',
            'title' => get_string('health', 'local_kenda'),
            'rows' => array_map(fn(array $check) => [
                'name' => s($check['name']),
                'note' => s($check['summary']),
                'detail' => '',
                'url' => $check['url'],
            ], array_slice($checks, 0, self::ROWS)),
            'allurl' => count($checks) > self::ROWS ? (new moodle_url('/report/status/index.php'))->out(false) : '',
        ] : null;
    }

    /**
     * Returns the numbers of the plugins.
     *
     * @param int[] $plugins The numbers.
     * @return array
     */
    private function export_plugins(array $plugins): array {
        $rows = [];
        foreach (['updates', 'missing', 'total'] as $name) {
            // Only what has a number needs a look. The number of all plugins is there in any case.
            if ($plugins[$name] || $name === 'total') {
                $rows[] = [
                    'hasnumber' => true,
                    'number' => $plugins[$name],
                    'name' => get_string("plugins{$name}", 'local_kenda'),
                    'note' => '',
                    'detail' => '',
                    'url' => (new moodle_url('/admin/plugins.php'))->out(false),
                ];
            }
        }
        return ['name' => 'plugins', 'title' => get_string('plugins', 'admin'), 'rows' => $rows];
    }
}
