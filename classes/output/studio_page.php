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

use context_system;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core_user;
use local_kenda\local\preset_manager;
use local_kenda\local\simple_reach;
use local_kenda\local\studio\additions_section;
use local_kenda\local\studio\preview;
use local_kenda\local\studio\version;
use local_kenda\local\studio\version_manager;
use moodle_url;
use theme_kenda\output\warning;

/**
 * The Studio: a form for a part of the configuration, the draft, and the versions.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class studio_page implements renderable, templatable {
    /** @var string[] The pages of the Studio. */
    public const SECTIONS = ['look', 'start', 'additions', 'versions'];

    /**
     * Creates the page.
     *
     * @param version_manager $manager The draft and the versions.
     * @param string $section One of the SECTIONS.
     * @param string $form HTML of the form, empty for the versions.
     */
    public function __construct(
        /** @var version_manager The draft and the versions. */
        private readonly version_manager $manager,
        /** @var string One of the SECTIONS. */
        private readonly string $section,
        /** @var string HTML of the form. */
        private readonly string $form = '',
    ) {
    }

    /**
     * Does what a button on the page asks for.
     *
     * @param version_manager $manager The draft and the versions.
     * @param string $action publish, discard, restore, preview or endpreview.
     * @param int $id The version for "restore".
     * @param string $label Name of the version for "publish".
     * @param string $hash Hash of the draft that the person has seen.
     * @return string Message about the result.
     */
    public static function run_action(
        version_manager $manager,
        string $action,
        int $id = 0,
        string $label = '',
        string $hash = '',
    ): string {
        if ($action === 'preview' || $action === 'endpreview') {
            preview::set_active($action === 'preview');
            return $action === 'preview' ? '' : get_string('previewended', 'local_kenda');
        }

        require_capability('local/kenda:publish', context_system::instance());
        switch ($action) {
            case 'publish':
                $manager->publish(trim($label), $hash);
                break;
            case 'discard':
                $manager->discard_draft();
                break;
            case 'restore':
                $manager->restore($id);
                break;
            default:
                throw new \moodle_exception('invalidaction');
        }
        if ($action !== 'restore') {
            preview::set_active(false);
        }
        return get_string("done_{$action}", 'local_kenda');
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $CFG;

        $draft = $this->manager->get_draft();
        $canpublish = has_capability('local/kenda:publish', context_system::instance());
        $presets = new preset_manager();
        return [
            'url' => (new moodle_url('/local/kenda/studio.php', ['section' => $this->section]))->out(false),
            'sesskey' => sesskey(),
            'canpublish' => $canpublish,
            'othertheme' => $CFG->theme !== 'kenda',
            'draft' => $draft ? [
                'changes' => $this->manager->get_changes($draft),
                'hash' => $draft->get_hash(),
                'note' => self::get_note($draft),
                'warning' => $this->get_warning($draft),
            ] : false,
            'form' => $this->form,
            'sample' => $this->section === 'look'
                ? (new look_sample($presets->get_all(), $presets->get_site_preset()))->export_for_template($output) : false,
            'isversions' => $this->section === 'versions',
            'versions' => $this->section === 'versions'
                ? array_map(fn(version $version) => $this->export_version($version, $canpublish), $this->manager->get_versions())
                : [],
        ];
    }

    /**
     * Warns about a draft that switches Simple view on.
     *
     * @param version $draft The draft.
     * @return string HTML, empty if there is nothing to say.
     */
    private function get_warning(version $draft): string {
        $has = function (?version $draft): bool {
            $choice = $this->manager->get_section('additions', $draft)['simpleview'];
            return $choice === ''
                ? additions_section::get_defaults($this->manager->get_section('site', $draft))['simpleview'] : $choice === '1';
        };
        return $has($draft) && !$has(null)
            ? warning::render(
                warning::WARNING,
                get_string('simpleviewpreset', 'local_kenda', simple_reach::count_all()),
                'simpleview',
            ) : '';
    }

    /**
     * Returns the data of a version.
     *
     * @param version $version The version.
     * @param bool $canpublish Whether the person may go back to a version.
     * @return array
     */
    private function export_version(version $version, bool $canpublish): array {
        $iscurrent = $version->status === version::PUBLISHED;
        return [
            'id' => $version->id,
            'name' => $version->label === '' ? get_string('versionunnamed', 'local_kenda') : $version->label,
            'note' => self::get_note($version),
            'current' => $iscurrent,
            // The site may have been changed on other pages since the last version.
            'canrestore' => $canpublish && (!$iscurrent || version::compare($this->manager->read(), $version->data)),
        ];
    }

    /**
     * Returns who saved a version, and when.
     *
     * @param version $version The version.
     * @return string
     */
    public static function get_note(version $version): string {
        $date = userdate($version->timecreated, get_string('strftimedatetimeshort', 'langconfig'));
        $user = $version->userid ? core_user::get_user($version->userid) : false;
        return $user && !$user->deleted ? "{$date}, " . fullname($user) : $date;
    }
}
