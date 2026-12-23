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

use dml_missing_record_exception;
use local_kenda\local\preset;
use local_kenda\local\preset_manager;

/**
 * How saved versions remember a preset: by its technical name, and with its content if somebody could delete or replace it.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_reference {
    /**
     * Describes a preset.
     *
     * @param preset $preset The preset.
     * @return array preset and config.
     */
    public static function describe(preset $preset): array {
        return ['preset' => $preset->get_shortname(), 'config' => $preset->builtin ? null : $preset->config];
    }

    /**
     * Finds a preset. One that was deleted or replaced since then comes back.
     *
     * @param array $data What describe() returned. Without config, the preset is used as it is now.
     * @return preset The preset of new sites if there is no such preset any more.
     */
    public static function resolve(array $data): preset {
        $manager = new preset_manager();
        try {
            $preset = $manager->get_by_shortname((string) ($data['preset'] ?? ''));
        } catch (dml_missing_record_exception) {
            $preset = null;
        }
        $config = $data['config'] ?? null;
        if (is_array($config) && !$preset?->builtin && $preset?->config != $config) {
            return $manager->import(json_encode($config, JSON_THROW_ON_ERROR), true);
        }
        return $preset ?? $manager->get_by_shortname(preset_manager::DEFAULT_PRESET);
    }
}
