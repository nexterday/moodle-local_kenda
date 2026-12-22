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
use theme_kenda\local\tokens;

/**
 * A preset with a checked configuration.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preset {
    /**
     * Creates a preset.
     *
     * @param int $id Its id in the database, 0 if it is not there.
     * @param bool $builtin Whether it comes with the plugin.
     * @param array $config The complete configuration, see preset_schema.
     */
    public function __construct(
        /** @var int Id in the database. */
        public readonly int $id,
        /** @var bool Whether the preset comes with the plugin. */
        public readonly bool $builtin,
        /** @var array The complete configuration. */
        public readonly array $config,
    ) {
    }

    /**
     * Returns the technical name.
     *
     * @return string
     */
    public function get_shortname(): string {
        return $this->config['shortname'];
    }

    /**
     * Returns the name, ready for output.
     *
     * @return string HTML.
     */
    public function get_name(): string {
        return self::format_text($this->config['name']);
    }

    /**
     * Returns the kind of institution, ready for output.
     *
     * @return string HTML, empty if the preset does not say.
     */
    public function get_industry(): string {
        return self::format_text($this->config['industry']);
    }

    /**
     * Returns the word that this preset uses for something, ready for output.
     *
     * @param string $term One of preset_schema::TERMS.
     * @return string|null HTML, or null if the word of Moodle stays.
     */
    public function get_term(string $term): ?string {
        $text = $this->config['terminology'][$term] ?? null;
        return $text === null ? null : self::format_text($text);
    }

    /**
     * Returns colours and corners.
     *
     * @return tokens
     */
    public function get_tokens(): tokens {
        return new tokens(...$this->config['tokens']);
    }

    /**
     * Returns the preset as a file that can be imported on any site.
     *
     * Texts of presets that come with the plugin are written in the current language.
     *
     * @return string JSON.
     */
    public function export(): string {
        return json_encode(
            self::resolve($this->config),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ) . "\n";
    }

    /**
     * Replaces references to language strings by their text.
     *
     * @param array $config A part of the configuration.
     * @return array|string
     */
    private static function resolve(array $config): array|string {
        if (array_keys($config) === ['string']) {
            return get_string($config['string'], 'local_kenda');
        }
        return array_map(fn($value) => is_array($value) ? self::resolve($value) : $value, $config);
    }

    /**
     * Prepares a text for output.
     *
     * @param string|array $text The text or a reference to a language string.
     * @return string HTML.
     */
    public static function format_text(string|array $text): string {
        if (is_array($text)) {
            $text = self::resolve($text);
        }
        return format_string($text, true, ['context' => context_system::instance()]);
    }
}
