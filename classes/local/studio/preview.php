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

use context_system;
use local_kenda\local\look;
use local_kenda\local\start_rules;

/**
 * Lets a person look at the whole site with the draft. Nobody else sees it, and it ends with the session.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preview {
    /**
     * Starts or ends the preview.
     *
     * @param bool $active Whether to start it.
     */
    public static function set_active(bool $active): void {
        global $SESSION;

        if ($active) {
            $SESSION->local_kenda_preview = true;
        } else {
            unset($SESSION->local_kenda_preview);
        }
    }

    /**
     * Returns the draft, if the person looks at it.
     *
     * @return version|null
     */
    public static function get_draft(): ?version {
        global $SESSION;

        if (empty($SESSION->local_kenda_preview) || !has_capability('local/kenda:managepresets', context_system::instance())) {
            return null;
        }
        return (new version_manager())->get_draft();
    }

    /**
     * Returns the look of the site in the draft.
     *
     * @return array|null preset and look. Null if there is no preview, or if the draft does not change the look.
     */
    public static function get_site(): ?array {
        $data = self::get_draft()?->data['site'] ?? null;
        return $data ? ['preset' => preset_reference::resolve($data), 'look' => look::from_array($data)] : null;
    }

    /**
     * Returns the rules for the start pages in the draft.
     *
     * @return start_rules|null Null if there is no preview, or if the draft does not change them.
     */
    public static function get_start(): ?start_rules {
        $data = self::get_draft()?->data['start'] ?? null;
        return $data ? start_section::create_rules($data) : null;
    }
}
