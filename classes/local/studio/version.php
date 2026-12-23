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

use stdClass;

/**
 * A draft or a version of the configuration.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class version {
    /** @var string The changes that nobody has published yet. There is one at most. */
    public const DRAFT = 'draft';

    /** @var string The version that was published last. */
    public const PUBLISHED = 'published';

    /** @var string A version from before. */
    public const ARCHIVED = 'archived';

    /**
     * Creates a version.
     *
     * @param int $id Its id.
     * @param int $userid Who saved it, 0 if that is not known.
     * @param string $label Its name.
     * @param string $status DRAFT, PUBLISHED or ARCHIVED.
     * @param int $timecreated When it was saved.
     * @param array[] $data The configuration by section.
     */
    public function __construct(
        /** @var int Its id. */
        public readonly int $id,
        /** @var int Who saved it. */
        public readonly int $userid,
        /** @var string Its name. */
        public readonly string $label,
        /** @var string DRAFT, PUBLISHED or ARCHIVED. */
        public readonly string $status,
        /** @var int When it was saved. */
        public readonly int $timecreated,
        /** @var array[] The configuration by section. */
        public readonly array $data,
    ) {
    }

    /**
     * Creates a version from its record.
     *
     * @param stdClass $record The record.
     * @return self
     */
    public static function from_record(stdClass $record): self {
        return new self(
            (int) $record->id,
            (int) $record->userid,
            $record->label,
            $record->status,
            (int) $record->timecreated,
            array_filter((array) json_decode($record->snapshotjson, true), 'is_array'),
        );
    }

    /**
     * Returns a value that changes with the content.
     *
     * @return string
     */
    public function get_hash(): string {
        return sha1(json_encode($this->data));
    }

    /**
     * Returns the sections in which two configurations differ. What only one of them knows does not count.
     *
     * @param array[] $first A configuration.
     * @param array[] $second Another one.
     * @return string[]
     */
    public static function compare(array $first, array $second): array {
        $shared = array_intersect_key($first, $second);
        return array_keys(array_filter(
            $shared,
            fn(array $data, string $name) => self::sort($data) !== self::sort($second[$name]),
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    /**
     * Sorts data by its keys, so that their order does not matter. Lists stay as they are.
     *
     * @param array $data The data.
     * @return array
     */
    private static function sort(array $data): array {
        if (!array_is_list($data)) {
            ksort($data);
        }
        return array_map(fn($value) => is_array($value) ? self::sort($value) : $value, $data);
    }
}
