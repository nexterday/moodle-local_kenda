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
use local_kenda\local\look;
use local_kenda\local\preset_manager;

/**
 * The look of the site: its preset, colours, corners, letters and logo.
 *
 * Colours, corners and letters are settings of the theme, so there is one place for them.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class site_section implements draft_section {
    /** @var string[] Names of the settings of the theme. */
    private const SETTINGS = ['primary' => 'brandcolor', 'accent' => 'accentcolor', 'radius' => 'radius', 'font' => 'font'];

    #[\Override]
    public function get_name(): string {
        return 'site';
    }

    #[\Override]
    public function get_labels(): array {
        return [
            'preset' => get_string('preset', 'local_kenda'),
            'primary' => get_string('brandcolor', 'theme_kenda'),
            'accent' => get_string('accentcolor', 'theme_kenda'),
            'radius' => get_string('radius', 'theme_kenda'),
            'font' => get_string('font', 'theme_kenda'),
            'logo' => get_string('logo', 'local_kenda'),
        ];
    }

    #[\Override]
    public function read(): array {
        $data = preset_reference::describe((new preset_manager())->get_site_preset());
        foreach (self::SETTINGS as $key => $name) {
            $data[$key] = (string) get_config('theme_kenda', $name);
        }
        return $data + ['logo' => (string) get_config('local_kenda', 'logo')];
    }

    #[\Override]
    public function write(array $data): void {
        $manager = new preset_manager();
        $preset = preset_reference::resolve($data);
        if ($preset->id !== $manager->get_site_preset()->id) {
            $manager->assign($preset);
        }
        $look = look::from_array($data);
        foreach (self::SETTINGS as $key => $name) {
            config_log::set('theme_kenda', $name, $look->$key);
        }
        config_log::set('local_kenda', 'logo', $look->logo);
    }
}
