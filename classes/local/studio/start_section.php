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

namespace local_kenda\local\studio;

use local_kenda\local\preset_schema;
use local_kenda\local\start_rules;

/**
 * The start pages: their cards, and the numbers behind them.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class start_section implements draft_section {
    #[\Override]
    public function get_name(): string {
        return 'start';
    }

    #[\Override]
    public function get_labels(): array {
        $labels = [];
        foreach (preset_schema::SPACES as $space) {
            $labels[$space] = get_string("space_{$space}", 'theme_kenda');
        }
        foreach (array_keys(start_rules::NUMBERS) as $name) {
            $labels[$name] = get_string("number_{$name}", 'local_kenda');
        }
        return $labels;
    }

    #[\Override]
    public function read(): array {
        return self::export_rules(start_rules::load());
    }

    #[\Override]
    public function write(array $data): void {
        self::create_rules($data)->save();
    }

    /**
     * Returns the data to store.
     *
     * @param start_rules $rules The rules.
     * @return array
     */
    public static function export_rules(start_rules $rules): array {
        return $rules->cards + array_fill_keys(preset_schema::SPACES, null) + $rules->numbers;
    }

    /**
     * Returns the rules that stored data is about.
     *
     * @param array $data What read() returns.
     * @return start_rules
     */
    public static function create_rules(array $data): start_rules {
        return new start_rules($data, $data);
    }
}
