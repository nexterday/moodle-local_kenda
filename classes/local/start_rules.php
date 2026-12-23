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

/**
 * What the start pages show, and from when on a course is worth a look.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class start_rules {
    /** @var int[][] What can be chosen for each number. The first one is the default. */
    public const NUMBERS = [
        // Days without a visit after which somebody is worth a look.
        'quietdays' => [10, 5, 7, 14, 21, 30],
        // Number of assignments that were not handed in.
        'missing' => [2, 3, 4, 5],
        // Number of people who stopped before a step. Smaller numbers would be about single people.
        'stoppedpeople' => [3, 5, 10, 20],
        // Days since the last step that somebody did.
        'stoppeddays' => [7, 3, 14, 21],
    ];

    /** @var string[][] The cards by space. A space that is missing follows the preset. */
    public readonly array $cards;

    /** @var int[] The numbers by name. */
    public readonly array $numbers;

    /**
     * Creates the rules. Numbers that cannot be chosen fall back to the default.
     *
     * @param array $cards Cards by space, null for those of the preset.
     * @param array $numbers Numbers by name.
     */
    public function __construct(array $cards = [], array $numbers = []) {
        $clean = [];
        foreach (preset_schema::SPACES as $space) {
            if (is_array($cards[$space] ?? null)) {
                $clean[$space] = preset_schema::clean_cards($space, array_filter($cards[$space], 'is_string'));
            }
        }
        $this->cards = $clean;
        $chosen = [];
        foreach (self::NUMBERS as $name => $choices) {
            $number = (int) ($numbers[$name] ?? 0);
            $chosen[$name] = in_array($number, $choices, true) ? $number : $choices[0];
        }
        $this->numbers = $chosen;
    }

    /**
     * Reads the rules of the site.
     *
     * @return self
     */
    public static function load(): self {
        $config = (array) get_config('local_kenda');
        return new self((array) json_decode($config['cards'] ?? '', true), $config);
    }

    /**
     * Saves the rules.
     */
    public function save(): void {
        config_log::set('local_kenda', 'cards', $this->cards ? json_encode($this->cards) : '');
        foreach ($this->numbers as $name => $number) {
            config_log::set('local_kenda', $name, (string) $number);
        }
    }

    /**
     * Returns one of the numbers of the site.
     *
     * @param string $name Its name.
     * @return int
     */
    public static function get_number(string $name): int {
        return self::load()->numbers[$name];
    }
}
