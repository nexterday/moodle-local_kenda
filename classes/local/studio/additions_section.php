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
use local_kenda\local\preset_manager;
use theme_kenda\local\features;
use theme_kenda\local\stage_modes;

/**
 * What Kenda adds to Moodle, with a switch for each. Most of these are settings of the theme.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class additions_section implements draft_section {
    /** @var string The setting of this plugin for its additions to the site administration. */
    public const ADMINTOOLS = 'admintools';

    #[\Override]
    public function get_name(): string {
        return 'additions';
    }

    #[\Override]
    public function get_labels(): array {
        $labels = [];
        foreach ([...array_keys(features::DEFAULTS), 'courselayout'] as $name) {
            $labels[$name] = get_string($name, 'theme_kenda');
        }
        return $labels + [
            'stagemodes' => get_string('stage', 'theme_kenda'),
            self::ADMINTOOLS => get_string('admintools', 'local_kenda'),
        ];
    }

    #[\Override]
    public function read(): array {
        $data = [];
        foreach (array_keys(features::DEFAULTS) as $name) {
            $data[$name] = features::get_choice($name);
        }
        return $data + [
            'courselayout' => (string) get_config('theme_kenda', 'courselayout'),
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
     * Returns which features are on if the site has not decided it.
     *
     * @param array $site The section with the look of the site, which says what the preset is.
     * @return bool[] By name.
     */
    public static function get_defaults(array $site): array {
        try {
            // The draft can have another preset than the site, so what the site has beside it does not count.
            $config = (new preset_manager())->get_by_shortname($site['preset'])->config;
        } catch (\dml_missing_record_exception) {
            $config = $site['config'] ?? [];
        }
        return array_merge(features::DEFAULTS, array_intersect_key($config['features'] ?? [], features::DEFAULTS));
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
