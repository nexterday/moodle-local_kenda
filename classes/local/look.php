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

use theme_kenda\local\tokens;

/**
 * What the site or a category changes about the look of its preset. Everything that is empty follows the preset.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class look {
    /**
     * Creates a look.
     *
     * @param string $primary Main colour.
     * @param string $accent Second colour.
     * @param string $radius Corner radius in pixels.
     * @param string $font One of tokens::FONTS.
     * @param string $layout How courses start, one of the constants of course_layout.
     * @param string $logo The image, see logo_store.
     */
    public function __construct(
        /** @var string Main colour. */
        public readonly string $primary = '',
        /** @var string Second colour. */
        public readonly string $accent = '',
        /** @var string Corner radius in pixels. */
        public readonly string $radius = '',
        /** @var string One of tokens::FONTS. */
        public readonly string $font = '',
        /** @var string How courses start. */
        public readonly string $layout = '',
        /** @var string The image, see logo_store. */
        public readonly string $logo = '',
    ) {
    }

    /**
     * Creates a look from stored data. What is not known is left out.
     *
     * @param array $data The data.
     * @return self
     */
    public static function from_array(array $data): self {
        $known = array_intersect_key($data, get_object_vars(new self()));
        return new self(...array_map('strval', array_filter($known, 'is_scalar')));
    }

    /**
     * Returns the data to store.
     *
     * @return string[]
     */
    public function to_array(): array {
        return get_object_vars($this);
    }

    /**
     * Tells whether anything differs from the preset.
     *
     * @return bool
     */
    public function has_any(): bool {
        return implode('', $this->to_array()) !== '';
    }

    /**
     * Returns the colours, corners and letters.
     *
     * @param tokens $base Those of the preset.
     * @return tokens
     */
    public function get_tokens(tokens $base): tokens {
        return tokens::from_settings((object) [
            'brandcolor' => $this->primary,
            'accentcolor' => $this->accent,
            'radius' => $this->radius,
            'font' => $this->font,
        ], $base);
    }
}
