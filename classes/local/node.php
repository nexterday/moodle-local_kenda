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
use core\exception\coding_exception;
use moodle_url;
use stdClass;

/**
 * A link that the site added to the navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class node {
    /** @var string The menu in the bar at the top, after the custom menu of the site. */
    public const HEADER = 'header';

    /** @var string[] Where a link can be: in a space, or in the bar at the top. */
    public const PLACES = [...preset_schema::SPACES, self::HEADER];

    /** @var string[] Icons to choose from, with the names of their language strings. */
    public const ICONS = [
        'i/folder' => 'icon_folder',
        'i/home' => 'icon_home',
        'i/dashboard' => 'icon_dashboard',
        'i/course' => 'icon_course',
        'i/calendar' => 'icon_calendar',
        'i/grades' => 'icon_grades',
        'i/users' => 'icon_people',
        'i/badge' => 'icon_badge',
        'i/star' => 'icon_star',
        'i/location' => 'icon_place',
        'i/info' => 'icon_info',
        'i/search' => 'icon_search',
        'i/report' => 'icon_chart',
        'i/settings' => 'icon_settings',
    ];

    /**
     * Creates a link.
     *
     * @param int $id Id in the database, 0 for a new link.
     * @param string $space One of the PLACES.
     * @param string $label The text.
     * @param string $url A page of this site from its root, or a complete web address.
     * @param string $icon One of the ICONS.
     * @param visibility|null $visibility Who sees it. Null if that cannot be read, then nobody does.
     * @param int $sortorder Position in the space.
     * @param int $parentid The link in the bar at the top that has this one in its list, 0 for none.
     * @param bool $newtab Whether it opens in a new tab.
     */
    public function __construct(
        /** @var int Id in the database. */
        public readonly int $id,
        /** @var string The space it is in. */
        public readonly string $space,
        /** @var string The text. */
        public readonly string $label,
        /** @var string The address. */
        public readonly string $url,
        /** @var string The icon. */
        public readonly string $icon = 'i/folder',
        /** @var visibility|null Who sees it. */
        public readonly ?visibility $visibility = new visibility(),
        /** @var int Position in the space. */
        public readonly int $sortorder = 0,
        /** @var int The link that has this one in its list, 0 for none. */
        public readonly int $parentid = 0,
        /** @var bool Whether it opens in a new tab. */
        public readonly bool $newtab = false,
    ) {
        if (!in_array($space, self::PLACES, true)) {
            throw new coding_exception("Unknown space '{$space}'");
        }
    }

    /**
     * Creates a link from the database.
     *
     * @param stdClass $record The record.
     * @return self
     */
    public static function from_record(stdClass $record): self {
        return new self(
            (int) $record->id,
            $record->space,
            $record->label,
            $record->url,
            isset(self::ICONS[$record->icon]) ? $record->icon : 'i/folder',
            visibility::from_json($record->visibilityjson),
            (int) $record->sortorder,
            (int) $record->parentid,
            (bool) $record->newtab,
        );
    }

    /**
     * Returns the text, ready for output.
     *
     * @return string HTML.
     */
    public function get_label(): string {
        return format_string($this->label, true, ['context' => context_system::instance()]);
    }

    /**
     * Returns the address.
     *
     * @return moodle_url
     */
    public function get_url(): moodle_url {
        return new moodle_url($this->url);
    }
}
