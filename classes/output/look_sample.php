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
use local_kenda\local\preset;
use theme_kenda\local\tokens;

/**
 * A small piece of a page beside the form for the look. It follows what is typed.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class look_sample implements renderable, templatable {
    /**
     * Creates the sample.
     *
     * @param preset[] $presets The presets to choose from.
     * @param preset $default The preset if none is chosen.
     */
    public function __construct(
        /** @var preset[] The presets to choose from. */
        private readonly array $presets,
        /** @var preset The preset if none is chosen. */
        private readonly preset $default,
    ) {
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $looks = ['' => self::export_preset($this->default)];
        foreach ($this->presets as $preset) {
            $looks[$preset->get_shortname()] = self::export_preset($preset);
        }
        return ['looks' => json_encode($looks), 'fonts' => json_encode(tokens::FONTS)];
    }

    /**
     * Returns what the sample shows of a preset.
     *
     * @param preset $preset The preset.
     * @return array
     */
    private static function export_preset(preset $preset): array {
        $tokens = $preset->get_tokens();
        return [
            'primary' => $tokens->primary,
            'accent' => $tokens->accent,
            'radius' => $tokens->radius,
            'font' => $tokens->font,
            'courses' => html_entity_decode($preset->get_term('courses') ?? get_string('mycourses'), ENT_QUOTES, 'UTF-8'),
        ];
    }
}
