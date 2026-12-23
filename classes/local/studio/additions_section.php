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

use local_kenda\local\config_log;
use theme_kenda\local\stage_modes;
use theme_kenda\local\studios;

/**
 * What Kenda adds to Moodle, with a switch for each. Most of these are settings of the theme.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class additions_section implements draft_section {
    /** @var string[] Settings that are on or off, with their defaults. */
    public const SWITCHES = ['home' => '1', 'weeklygoal' => '1', 'celebrate' => '1', 'simpleview' => '0'];

    /** @var string The setting of this plugin for its additions to the site administration. */
    public const ADMINTOOLS = 'admintools';

    #[\Override]
    public function get_name(): string {
        return 'additions';
    }

    #[\Override]
    public function get_labels(): array {
        $labels = [];
        foreach ([...array_keys(self::SWITCHES), 'courselayout', 'studios'] as $name) {
            $labels[$name] = get_string($name, 'theme_kenda');
        }
        return $labels + [
            'stagemodes' => get_string('stage', 'theme_kenda'),
            self::ADMINTOOLS => get_string('admintools', 'local_kenda'),
        ];
    }

    #[\Override]
    public function read(): array {
        $config = (array) get_config('theme_kenda');
        $data = [];
        foreach (self::SWITCHES as $name => $default) {
            $data[$name] = $config[$name] ?? $default;
        }
        $enabled = array_filter(studios::ALL, studios::is_enabled(...));
        return $data + [
            'courselayout' => $config['courselayout'] ?? '',
            'studios' => implode(',', $enabled),
            'stagemodes' => self::encode_modes(array_keys(stage_modes::get_settings())),
            self::ADMINTOOLS => self::has_admin_tools() ? '1' : '0',
        ];
    }

    #[\Override]
    public function write(array $data): void {
        foreach (array_intersect_key($data, $this->read()) as $name => $value) {
            config_log::set($name === self::ADMINTOOLS ? 'local_kenda' : 'theme_kenda', $name, (string) $value);
        }
    }

    /**
     * Tells whether the site administration gets the additions of this plugin.
     *
     * @return bool
     */
    public static function has_admin_tools(): bool {
        return get_config('local_kenda', self::ADMINTOOLS) !== '0';
    }

    /**
     * Returns the setting for the focus view.
     *
     * @param string[] $modules Activities without the button.
     * @return string
     */
    public static function encode_modes(array $modules): string {
        sort($modules);
        return $modules ? json_encode(array_fill_keys($modules, stage_modes::OFF)) : '';
    }
}
