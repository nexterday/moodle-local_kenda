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
use core\clock;
use core\di;
use moodle_url;
use stored_file;

/**
 * Keeps the logos of the site, of categories and of saved versions.
 *
 * A logo is known by its place, such as "123/logo.png". A new image always gets a new place, so that versions keep theirs, and
 * pages know the address without looking for the file.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class logo_store {
    /** @var string The file area. */
    public const AREA = 'logo';

    /** @var int Largest size of a logo in bytes. Every page loads it. */
    public const MAX_BYTES = 1024 * 1024;

    /** @var array Options for the field in forms. */
    public const OPTIONS = ['subdirs' => 0, 'maxfiles' => 1, 'maxbytes' => self::MAX_BYTES, 'accepted_types' => ['web_image']];

    /** @var int How long a logo is kept that nothing uses, because somebody may be saving it right now. */
    private const GRACE = HOURSECS;

    /**
     * Copies a logo to the files of a form.
     *
     * @param string $logo The logo, empty for none.
     * @return int The item id for the form.
     */
    public static function prepare(string $logo): int {
        $draftid = file_get_submitted_draft_itemid('logo');
        $itemid = $logo === '' ? null : (int) $logo;
        file_prepare_draft_area($draftid, self::get_context_id(), 'local_kenda', self::AREA, $itemid, self::OPTIONS);
        return (int) $draftid;
    }

    /**
     * Saves the logo from a form.
     *
     * @param int $draftid The item id from the form.
     * @param string $old The logo before the change.
     * @return string The logo, empty for none.
     */
    public static function save(int $draftid, string $old): string {
        $storage = get_file_storage();
        $file = self::get_draft_file($draftid);
        if (!$file) {
            return '';
        }
        $before = self::get_file($old);
        if ($before && $before->get_contenthash() === $file->get_contenthash()) {
            return $old;
        }

        do {
            $itemid = random_int(1, 999999999);
        } while (!$storage->is_area_empty(self::get_context_id(), 'local_kenda', self::AREA, $itemid));
        file_save_draft_area_files($draftid, self::get_context_id(), 'local_kenda', self::AREA, $itemid, self::OPTIONS);
        $logo = "{$itemid}/{$file->get_filename()}";
        // The copy would have the time of the upload.
        self::get_file($logo)?->set_timemodified(di::get(clock::class)->time());
        return $logo;
    }

    /**
     * Tells whether the image in a form is too large. The browser checks it as well, but can be told not to.
     *
     * @param int $draftid Id of the files of the form.
     * @return bool
     */
    public static function is_too_large(int $draftid): bool {
        return self::get_draft_file($draftid)?->get_filesize() > self::MAX_BYTES;
    }

    /**
     * Returns the image that is in a form.
     *
     * @param int $draftid Id of the files of the form.
     * @return stored_file|null
     */
    private static function get_draft_file(int $draftid): ?stored_file {
        global $USER;

        $contextid = \context_user::instance($USER->id)->id;
        $files = get_file_storage()->get_area_files($contextid, 'user', 'draft', $draftid, 'id', false);
        return reset($files) ?: null;
    }

    /**
     * Returns the address of a logo.
     *
     * @param string $logo The logo.
     * @return moodle_url|null Null if there is none.
     */
    public static function get_url(string $logo): ?moodle_url {
        [$itemid, $name] = explode('/', $logo, 2) + ['', ''];
        return $name === '' ? null
            : moodle_url::make_pluginfile_url(self::get_context_id(), 'local_kenda', self::AREA, (int) $itemid, '/', $name);
    }

    /**
     * Returns the file of a logo.
     *
     * @param string $logo The logo.
     * @return stored_file|null
     */
    public static function get_file(string $logo): ?stored_file {
        [$itemid, $name] = explode('/', $logo, 2) + ['', ''];
        $file = get_file_storage()->get_file(self::get_context_id(), 'local_kenda', self::AREA, (int) $itemid, '/', $name);
        return $file && !$file->is_directory() ? $file : null;
    }

    /**
     * Deletes all logos but some.
     *
     * @param string[] $used The logos to keep.
     */
    public static function delete_unused(array $used): void {
        $before = di::get(clock::class)->time() - self::GRACE;
        $keep = array_flip(array_map('intval', array_filter($used)));
        foreach (get_file_storage()->get_area_files(self::get_context_id(), 'local_kenda', self::AREA) as $file) {
            if (!isset($keep[(int) $file->get_itemid()]) && $file->get_timemodified() < $before) {
                $file->delete();
            }
        }
    }

    /**
     * Returns the id of the context that has the files.
     *
     * @return int
     */
    private static function get_context_id(): int {
        return (int) context_system::instance()->id;
    }
}
