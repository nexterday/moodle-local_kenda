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
 * Checks single values of a preset file. Every method throws a preset_exception that names the place.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preset_reader {
    /** @var int Largest number of entries in a list. */
    private const MAX_ENTRIES = 50;

    /**
     * Prepares the check.
     *
     * @param bool $builtin Whether the preset comes with the plugin. Only then texts can refer to language strings.
     */
    public function __construct(
        /** @var bool Whether the preset comes with the plugin. */
        private readonly bool $builtin = false,
    ) {
    }

    /**
     * Refuses settings that are not known.
     *
     * @param array $data The settings.
     * @param string[] $known Their possible names.
     * @param string $path Where they are.
     */
    public function check_keys(array $data, array $known, string $path = ''): void {
        foreach (array_keys($data) as $key) {
            if (!in_array((string) $key, $known, true)) {
                throw new preset_exception('errorpresetkey', ltrim("{$path}.{$key}", '.'));
            }
        }
    }

    /**
     * Returns a group of settings.
     *
     * @param array $data The preset.
     * @param string $name Name of the group.
     * @param string[] $known The possible names in it.
     * @return array
     */
    public function section(array $data, string $name, array $known): array {
        $section = $data[$name] ?? [];
        if (!is_array($section)) {
            throw new preset_exception('errorpresettype', $name);
        }
        $this->check_keys($section, $known, $name);
        return $section;
    }

    /**
     * Returns a list.
     *
     * @param array $data The section.
     * @param string $name Name of the list.
     * @param string $path Where the section is.
     * @return array
     */
    public function entries(array $data, string $name, string $path): array {
        $entries = $data[$name] ?? [];
        if (!is_array($entries) || !array_is_list($entries)) {
            throw new preset_exception('errorpresettype', "{$path}.{$name}");
        }
        if (count($entries) > self::MAX_ENTRIES) {
            throw new preset_exception('errorpresetlong', "{$path}.{$name}");
        }
        return $entries;
    }

    /**
     * Checks a value that has to be one of several.
     *
     * @param mixed $value The value.
     * @param string[] $known The possible values.
     * @param string $path Where it is.
     * @return string
     */
    public function choice(mixed $value, array $known, string $path): string {
        if (!in_array($value, $known, true)) {
            throw new preset_exception('errorpresetchoice', $path, is_string($value) ? $value : '');
        }
        return $value;
    }

    /**
     * Checks a list of values that have to be known. The order is kept.
     *
     * @param array $data The section.
     * @param string $name Name of the list.
     * @param string $path Where the section is.
     * @param string[] $known The possible values.
     * @param string[] $default The list to use if there is none.
     * @return string[]
     */
    public function choices(array $data, string $name, string $path, array $known, array $default): array {
        if (!isset($data[$name])) {
            return $default;
        }

        $values = [];
        foreach ($this->entries($data, $name, $path) as $value) {
            $values[] = $this->choice($value, $known, "{$path}.{$name}");
        }
        if (count(array_unique($values)) !== count($values)) {
            throw new preset_exception('errorpresetduplicate', "{$path}.{$name}");
        }
        return $values;
    }

    /**
     * Checks a group of switches.
     *
     * @param array $data The section.
     * @param string $name Name of the group.
     * @param string $path Where the section is.
     * @param bool[] $defaults The switches with their defaults.
     * @return bool[]
     */
    public function flags(array $data, string $name, string $path, array $defaults): array {
        $path = ltrim("{$path}.{$name}", '.');
        $flags = $data[$name] ?? [];
        if (!is_array($flags)) {
            throw new preset_exception('errorpresettype', $path);
        }
        $this->check_keys($flags, array_keys($defaults), $path);

        foreach ($flags as $flag => $value) {
            if (!is_bool($value)) {
                throw new preset_exception('errorpresettype', "{$path}.{$flag}");
            }
        }
        return array_merge($defaults, $flags);
    }

    /**
     * Checks a technical name.
     *
     * @param array $data The settings.
     * @param string $key The setting with the name.
     * @param int $maxlength Largest length.
     * @param string $path Where the settings are.
     * @return string
     */
    public function shortname(array $data, string $key, int $maxlength, string $path = ''): string {
        $name = $data[$key] ?? null;
        $path = ltrim("{$path}.{$key}", '.');
        if (!is_string($name) || !preg_match('/^[a-z][a-z0-9_]*$/D', $name)) {
            throw new preset_exception('errorpresetshortname', $path);
        }
        if (strlen($name) > $maxlength) {
            throw new preset_exception('errorpresetlong', $path);
        }
        return $name;
    }

    /**
     * Checks a text for people. HTML is removed, except for the tags of multi-language texts.
     *
     * @param mixed $text The text, or a reference to a language string in presets that come with the plugin.
     * @param string $path Where it is.
     * @return string|string[]
     */
    public function text(mixed $text, string $path): string|array {
        if ($this->builtin && is_array($text) && array_keys($text) === ['string']) {
            return $text;
        }
        if ($text !== null && !is_string($text)) {
            throw new preset_exception('errorpresettype', $path);
        }

        $text = trim(clean_param((string) $text, PARAM_TEXT));
        if ($text === '') {
            throw new preset_exception('errorpresetmissing', $path);
        }
        if (\core_text::strlen($text) > 255) {
            throw new preset_exception('errorpresetlong', $path);
        }
        return $text;
    }

    /**
     * Checks an address: a page of this site, from its root, or a complete web address.
     *
     * @param mixed $url The address.
     * @param string $path Where it is.
     * @return string
     */
    public function url(mixed $url, string $path): string {
        if (!is_string($url) || $url === '') {
            throw new preset_exception('errorpresetmissing', $path);
        }
        if (strlen($url) > 1333) {
            throw new preset_exception('errorpresetlong', $path);
        }

        $local = preg_match('~^/(?![/\\\\])~', $url) && clean_param($url, PARAM_LOCALURL) === $url;
        $external = preg_match('~^https?://~i', $url) && clean_param($url, PARAM_URL) === $url;
        if (!$local && !$external) {
            throw new preset_exception('errorpreseturl', $path);
        }
        return $url;
    }
}
