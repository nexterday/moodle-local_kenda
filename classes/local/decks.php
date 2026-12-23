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

use context_system;

/**
 * What the dashboard shows in each space, as the preset of the site says.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class decks {
    /** @var string[][] The cards that exist, by space. The next step always comes first for people who learn. */
    private const READY = [
        'learning' => ['deadlines', 'grades', 'courses', 'goal'],
        'teaching' => ['grading', 'atrisk', 'stuck', 'coursehealth'],
        'admin' => ['adminhub', 'plugins'],
    ];

    /**
     * Returns the cards for the current person.
     *
     * @param string $space The space.
     * @param preset|null $preset The preset, null for the one of the site.
     * @return string[] In the order of the preset.
     */
    public static function get_cards(string $space, ?preset $preset = null): array {
        if ($space === 'admin' && !has_capability('moodle/site:config', context_system::instance())) {
            return [];
        }
        $preset ??= (new preset_manager())->get_site_preset();
        $cards = preset_schema::clean_cards($space, $preset->config['decks'][$space] ?? []);
        return array_values(array_intersect($cards, self::READY[$space] ?? []));
    }

    /**
     * Tells whether the dashboard has an overview for a space.
     *
     * @param string $space The space, teaching or admin.
     * @param preset|null $preset The preset, null for the one of the site.
     * @return bool
     */
    public static function has_overview(string $space, ?preset $preset = null): bool {
        return get_config('theme_kenda', 'home') !== '0' && self::get_cards($space, $preset);
    }
}
