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

use context_coursecat;
use context_system;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core_course_category;
use local_kenda\form\category_form;
use local_kenda\form\import_form;
use local_kenda\local\preset;
use local_kenda\local\preset_manager;
use local_kenda\local\simple_reach;
use local_kenda\local\studio\version_manager;
use moodle_url;
use theme_kenda\local\features;
use theme_kenda\output\warning;

/**
 * Page to choose, import and export presets.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class presets_page implements renderable, templatable {
    /** @var int|null Number of people who can get Simple view, if it was counted. */
    private ?int $people = null;

    /**
     * Creates the page.
     *
     * @param preset_manager $manager The presets.
     * @param moodle_url $url Address of the page.
     * @param category_form $categoryform Form to choose a preset for a category.
     * @param import_form $importform Form to import a preset.
     */
    public function __construct(
        /** @var preset_manager The presets. */
        private readonly preset_manager $manager,
        /** @var moodle_url Address of the page. */
        private readonly moodle_url $url,
        /** @var category_form Form to choose a preset for a category. */
        private readonly category_form $categoryform,
        /** @var import_form Form to import a preset. */
        private readonly import_form $importform,
    ) {
    }

    /**
     * Does what a button on the page asks for.
     *
     * @param preset_manager $manager The presets.
     * @param string $action apply, delete or remove.
     * @param int $id The preset, or the category for "remove".
     * @return string Message about the result, as HTML.
     */
    public static function run_action(preset_manager $manager, string $action, int $id): string {
        if ($action === 'remove') {
            // The context is gone if the category was deleted.
            $context = context_coursecat::instance($id, IGNORE_MISSING) ?: context_system::instance();
            require_capability('local/kenda:managepresets', $context);
            $manager->unassign($id);
            return get_string('presetremoved', 'local_kenda', self::get_category_name($id));
        }

        $preset = $manager->get($id);
        if ($action === 'apply') {
            require_capability('local/kenda:publish', context_system::instance());
            (new version_manager())->change(
                html_entity_decode($preset->get_name(), ENT_QUOTES, 'UTF-8'),
                fn() => $manager->assign($preset),
            );
            return get_string('presetapplied', 'local_kenda', $preset->get_name());
        }
        if ($action === 'delete') {
            $manager->delete($preset);
            return get_string('presetdeleted', 'local_kenda', $preset->get_name());
        }
        throw new \moodle_exception('invalidaction');
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $presets = $this->manager->get_all();
        $assignments = $this->manager->get_assignments();
        $siteid = $this->manager->get_site_preset()->id;

        $categories = [];
        foreach ($assignments as $categoryid => $presetid) {
            if ($categoryid) {
                $categories[] = [
                    'id' => $categoryid,
                    'name' => self::get_category_name($categoryid),
                    'preset' => $presets[$presetid]->get_name(),
                    'url' => (new moodle_url('/local/kenda/category.php', ['categoryid' => $categoryid]))->out(false),
                ];
            }
        }

        return [
            'url' => $this->url->out(false),
            'canpublish' => has_capability('local/kenda:publish', context_system::instance()),
            'sesskey' => sesskey(),
            'presets' => array_values(array_map(
                fn(preset $preset) => $this->export_preset($preset, $siteid, $assignments),
                $presets,
            )),
            'categories' => $categories,
            'hascategories' => (bool) $categories,
            'categoryform' => $this->categoryform->render(),
            'importform' => $this->importform->render(),
            'settingswin' => $this->has_theme_settings(),
            'settingsurl' => (new moodle_url('/admin/settings.php', ['section' => 'themesettingkenda']))->out(false),
        ];
    }

    /**
     * Returns the data of one preset.
     *
     * @param preset $preset The preset.
     * @param int $siteid Id of the preset of the site.
     * @param int[] $assignments Where presets were chosen.
     * @return array
     */
    private function export_preset(preset $preset, int $siteid, array $assignments): array {
        $tokens = $preset->get_tokens();
        return [
            'id' => $preset->id,
            'name' => $preset->get_name(),
            'industry' => $preset->get_industry(),
            'primary' => $tokens->primary,
            'accent' => $tokens->accent,
            'radius' => $tokens->radius,
            'builtin' => $preset->builtin,
            'switches' => self::get_switches($preset),
            'warning' => $this->get_warning($preset),
            'current' => $preset->id === $siteid,
            'candelete' => !$preset->builtin && !in_array($preset->id, $assignments, true),
            'exporturl' => (new moodle_url($this->url, ['presetaction' => 'export', 'id' => $preset->id]))->out(false),
        ];
    }

    /**
     * Returns which features a preset switches on or off on a site that has not decided it.
     *
     * @param preset $preset The preset.
     * @return string[]
     */
    private static function get_switches(preset $preset): array {
        $names = [];
        // Presets that were saved with an earlier version do not have any.
        foreach (array_intersect_key($preset->config['features'] ?? [], features::DEFAULTS) as $name => $enabled) {
            if ($enabled !== features::DEFAULTS[$name]) {
                $names[$enabled ? 'presetswitcheson' : 'presetswitchesoff'][] = get_string($name, 'theme_kenda');
            }
        }
        ksort($names);
        return array_values(array_map(
            fn(string $string, array $list) => get_string($string, 'local_kenda', implode(', ', $list)),
            array_keys($names),
            $names,
        ));
    }

    /**
     * Warns about a preset that switches Simple view on.
     *
     * @param preset $preset The preset.
     * @return string HTML, empty if there is nothing to say.
     */
    private function get_warning(preset $preset): string {
        // What the site decided itself counts more than the preset.
        if (empty($preset->config['features']['simpleview']) || features::get_choice('simpleview') !== '') {
            return '';
        }
        $this->people ??= simple_reach::count_all();
        return warning::render(warning::WARNING, get_string('simpleviewpreset', 'local_kenda', $this->people), 'simpleview');
    }

    /**
     * Tells whether the theme has its own colours, corners or letters.
     *
     * @return bool
     */
    private function has_theme_settings(): bool {
        $settings = get_config('theme_kenda');
        foreach (['brandcolor', 'accentcolor', 'radius', 'font'] as $name) {
            if (($settings->$name ?? '') !== '') {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns the name of a category with the categories above it.
     *
     * @param int $categoryid The category.
     * @return string HTML.
     */
    private static function get_category_name(int $categoryid): string {
        $category = core_course_category::get($categoryid, IGNORE_MISSING, true);
        return $category ? $category->get_nested_name(false) : (string) $categoryid;
    }
}
