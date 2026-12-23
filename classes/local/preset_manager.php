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

use cache;
use context_coursecat;
use context_system;
use core_course_category;
use core_text;
use local_kenda\event\preset_assigned;
use local_kenda\event\preset_deleted;
use local_kenda\event\preset_imported;
use local_kenda\event\preset_unassigned;
use local_kenda\local\studio\version_manager;
use moodle_page;
use stdClass;

/**
 * Stores presets and knows which one is used where.
 *
 * The methods do not check capabilities, that is up to the page or web service that calls them.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_manager {
    /** @var string The preset of a site that has not chosen one. */
    public const DEFAULT_PRESET = 'university';

    /** @var string Table with the presets. */
    private const TABLE = 'local_kenda_presets';

    /** @var string Table that says where they are used. */
    private const TABLE_ASSIGNMENTS = 'local_kenda_assignments';

    /** @var string Cache key of the assignments. */
    private const CACHE_ASSIGNMENTS = 'assignments';

    /** @var string Cache key of the id of the default preset. */
    private const CACHE_DEFAULT = 'default';

    /** @var string Cache key of what categories change about their preset. */
    private const CACHE_LOOKS = 'looks';

    /** @var cache Presets and assignments. */
    private readonly cache $cache;

    /**
     * Creates the manager.
     */
    public function __construct() {
        $this->cache = cache::make('local_kenda', 'presets');
    }

    /**
     * Returns all presets, those that come with the plugin first.
     *
     * @return preset[] By id.
     */
    public function get_all(): array {
        global $DB;

        return array_map($this->create(...), $DB->get_records(self::TABLE, null, 'builtin DESC, name, id'));
    }

    /**
     * Returns a preset.
     *
     * @param int $id Its id.
     * @return preset
     */
    public function get(int $id): preset {
        global $DB;

        $data = $this->cache->get("preset_{$id}");
        if (!is_array($data)) {
            $preset = $this->create($DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST));
            $this->cache->set("preset_{$id}", ['builtin' => $preset->builtin, 'config' => $preset->config]);
            return $preset;
        }
        return new preset($id, $data['builtin'], $data['config']);
    }

    /**
     * Returns a preset by its technical name.
     *
     * @param string $shortname The name.
     * @return preset
     */
    public function get_by_shortname(string $shortname): preset {
        global $DB;

        return $this->create($DB->get_record(self::TABLE, ['shortname' => $shortname], '*', MUST_EXIST));
    }

    /**
     * Returns the preset of the site.
     *
     * @return preset
     */
    public function get_site_preset(): preset {
        $id = $this->get_assignments()[0] ?? $this->cache->get(self::CACHE_DEFAULT);
        if (!$id) {
            $id = $this->get_by_shortname(self::DEFAULT_PRESET)->id;
            $this->cache->set(self::CACHE_DEFAULT, $id);
        }
        return $this->get($id);
    }

    /**
     * Returns the preset of a category, if it or a category above it has its own.
     *
     * @param string $path The path of the category, such as /3/7.
     * @return preset|null Null if the preset of the site is used.
     */
    public function get_category_preset(string $path): ?preset {
        $categoryid = $this->find_category($path);
        return $categoryid ? $this->get($this->get_assignments()[$categoryid]) : null;
    }

    /**
     * Returns what a category changes about its preset.
     *
     * @param string $path The path of the category, such as /3/7.
     * @return look Empty if nothing is changed.
     */
    public function get_category_look(string $path): look {
        return $this->get_category_looks()[$this->find_category($path)] ?? new look();
    }

    /**
     * Returns what categories change about their presets.
     *
     * @return look[] By category id, for all categories that have a preset.
     */
    public function get_category_looks(): array {
        global $DB;

        $looks = $this->cache->get(self::CACHE_LOOKS);
        if (!is_array($looks)) {
            $records = $DB->get_records_select_menu(self::TABLE_ASSIGNMENTS, 'categoryid <> 0', [], '', 'categoryid, lookjson');
            $looks = array_map(fn(?string $json) => (array) json_decode((string) $json, true), $records);
            $this->cache->set(self::CACHE_LOOKS, $looks);
        }
        return array_map(look::from_array(...), $looks);
    }

    /**
     * Finds the category that decides about the look of a category: itself, or the nearest one above it with a preset.
     *
     * @param string $path The path of the category, such as /3/7.
     * @return int Its id, 0 if there is none.
     */
    private function find_category(string $path): int {
        $assignments = $this->get_assignments();
        foreach (array_reverse(explode('/', trim($path, '/'))) as $categoryid) {
            // The key 0 is the site.
            if ((int) $categoryid && isset($assignments[(int) $categoryid])) {
                return (int) $categoryid;
            }
        }
        return 0;
    }

    /**
     * Returns the preset for a page.
     *
     * @param moodle_page $page The page.
     * @return preset
     */
    public function get_page_preset(moodle_page $page): preset {
        // Reading the category of the page can need a query, so only do it on sites that use this.
        $path = $this->has_category_presets() ? ($page->category->path ?? '') : '';
        return ($path ? $this->get_category_preset($path) : null) ?? $this->get_site_preset();
    }

    /**
     * Tells whether any category has its own preset.
     *
     * @return bool
     */
    public function has_category_presets(): bool {
        return (bool) array_diff_key($this->get_assignments(), [0 => true]);
    }

    /**
     * Returns where presets were chosen.
     *
     * @return int[] Preset ids by category id, 0 is the site.
     */
    public function get_assignments(): array {
        global $DB;

        $assignments = $this->cache->get(self::CACHE_ASSIGNMENTS);
        if (!is_array($assignments)) {
            $records = $DB->get_records_menu(self::TABLE_ASSIGNMENTS, null, 'categoryid', 'categoryid, presetid');
            $assignments = array_map('intval', $records);
            $this->cache->set(self::CACHE_ASSIGNMENTS, $assignments);
        }
        return $assignments;
    }

    /**
     * Says where a preset is used, in words.
     *
     * @param preset $preset The preset.
     * @return string[] As HTML.
     */
    public function get_places(preset $preset): array {
        $places = $this->get_site_preset()->id === $preset->id ? [get_string('wholesite', 'local_kenda')] : [];
        foreach (array_keys(array_diff_key($this->get_assignments(), [0 => true]), $preset->id, true) as $categoryid) {
            $category = core_course_category::get($categoryid, IGNORE_MISSING, true);
            $places[] = $category ? $category->get_nested_name(false) : (string) $categoryid;
        }
        return $places;
    }

    /**
     * Uses a preset for the site or a category.
     *
     * @param preset $preset The preset.
     * @param int $categoryid The category, 0 for the site.
     * @param look $look What the category changes about the preset. The site has settings of the theme for that.
     */
    public function assign(preset $preset, int $categoryid = 0, look $look = new look()): void {
        global $DB;

        $context = $categoryid ? context_coursecat::instance($categoryid) : context_system::instance();
        $record = (object) [
            'categoryid' => $categoryid,
            'presetid' => $preset->id,
            'lookjson' => $categoryid && $look->has_any() ? json_encode($look->to_array()) : null,
            'timemodified' => time(),
        ];
        $id = $DB->get_field(self::TABLE_ASSIGNMENTS, 'id', ['categoryid' => $categoryid]);
        if ($id) {
            $record->id = $id;
            $DB->update_record(self::TABLE_ASSIGNMENTS, $record);
        } else {
            $DB->insert_record(self::TABLE_ASSIGNMENTS, $record);
        }

        $this->purge($categoryid === 0);
        preset_assigned::create([
            'context' => $context,
            'objectid' => $preset->id,
            'other' => ['shortname' => $preset->get_shortname(), 'categoryid' => $categoryid],
        ])->trigger();
    }

    /**
     * Lets a category use the preset of the site, or of a category above it, again.
     *
     * @param int $categoryid The category.
     */
    public function unassign(int $categoryid): void {
        global $DB;

        $presetid = $this->get_assignments()[$categoryid] ?? 0;
        if (!$categoryid || !$presetid) {
            return;
        }

        $DB->delete_records(self::TABLE_ASSIGNMENTS, ['categoryid' => $categoryid]);
        $this->purge();

        // The context is gone if the category was deleted.
        $context = context_coursecat::instance($categoryid, IGNORE_MISSING) ?: context_system::instance();
        preset_unassigned::create([
            'context' => $context,
            'objectid' => $presetid,
            'other' => ['categoryid' => $categoryid],
        ])->trigger();
    }

    /**
     * Adds a preset from a file.
     *
     * If the technical name is taken, the new preset gets another one, unless it should replace the old one. Presets that
     * come with the plugin are never replaced.
     *
     * @param string $json Content of the file.
     * @param bool $replace Whether to replace a preset with the same technical name.
     * @return preset
     * @throws preset_exception If the file cannot be used.
     */
    public function import(string $json, bool $replace = false): preset {
        global $DB;

        $config = (new preset_schema())->parse($json);
        $old = $DB->get_record(self::TABLE, ['shortname' => $config['shortname']]);
        $id = $replace && $old && !$old->builtin ? (int) $old->id : 0;
        if ($old && !$id) {
            $config['shortname'] = $this->get_free_shortname($config['shortname']);
        }

        $preset = $this->save(new preset($id, false, $config));
        $this->purge($id && $this->get_site_preset()->id === $id);
        preset_imported::create([
            'context' => context_system::instance(),
            'objectid' => $preset->id,
            'other' => ['shortname' => $preset->get_shortname(), 'replaced' => (bool) $id],
        ])->trigger();

        return $preset;
    }

    /**
     * Deletes a preset that is not used and does not come with the plugin.
     *
     * @param preset $preset The preset.
     * @throws preset_exception If it has to stay.
     */
    public function delete(preset $preset): void {
        global $DB;

        if ($preset->builtin) {
            throw new preset_exception('errorpresetbuiltin');
        }
        // Publishing a draft without its preset would give the site another one.
        if (
            $DB->record_exists(self::TABLE_ASSIGNMENTS, ['presetid' => $preset->id])
                || (new version_manager())->has_in_draft($preset->get_shortname())
        ) {
            throw new preset_exception('errorpresetinuse');
        }

        $DB->delete_records(self::TABLE, ['id' => $preset->id]);
        $this->purge();
        preset_deleted::create([
            'context' => context_system::instance(),
            'objectid' => $preset->id,
            'other' => ['shortname' => $preset->get_shortname()],
        ])->trigger();
    }

    /**
     * Adds or updates the presets that come with the plugin.
     */
    public function sync_builtin(): void {
        global $DB;

        foreach (glob(__DIR__ . '/../../presets/*.json') as $file) {
            $config = (new preset_schema(true))->parse(file_get_contents($file));
            $old = $DB->get_record(self::TABLE, ['shortname' => $config['shortname']]);
            if ($old && !$old->builtin) {
                // An imported preset had the name first. It keeps its place, but not the name.
                $custom = $this->create($old);
                $renamed = ['shortname' => $this->get_free_shortname($config['shortname'])] + $custom->config;
                $this->save(new preset($custom->id, false, $renamed));
                $old = false;
            }
            $this->save(new preset($old ? (int) $old->id : 0, true, $config));
        }
        $this->purge(true);
    }

    /**
     * Gives a preset that comes with the plugin another technical name. It is still used where it was.
     *
     * @param string $old The name until now.
     * @param string $new The name from now on, as in the file that sync_builtin() reads afterwards.
     */
    public function rename_builtin(string $old, string $new): void {
        global $DB;
        $record = $DB->get_record(self::TABLE, ['shortname' => $old, 'builtin' => 1]);
        if (!$record) {
            return;
        }
        $taken = $DB->get_record(self::TABLE, ['shortname' => $new]);
        if ($taken) {
            $custom = $this->create($taken);
            $this->save(new preset($custom->id, false, ['shortname' => $this->get_free_shortname($new)] + $custom->config));
        }
        $DB->set_field(self::TABLE, 'shortname', $new, ['id' => $record->id]);
        $this->purge();
    }

    /**
     * Writes a preset to the database.
     *
     * @param preset $preset The preset, with the id 0 if it is new.
     * @return preset The preset with its id.
     */
    private function save(preset $preset): preset {
        global $DB;

        $texts = json_decode($preset->export());
        $record = (object) [
            'shortname' => $preset->get_shortname(),
            'name' => core_text::substr($texts->name, 0, 255),
            'industry' => core_text::substr($texts->industry, 0, 255),
            'configjson' => json_encode($preset->config, JSON_THROW_ON_ERROR),
            'builtin' => (int) $preset->builtin,
            'timemodified' => time(),
        ];
        if ($preset->id) {
            $record->id = $preset->id;
            $DB->update_record(self::TABLE, $record);
            return $preset;
        }

        $record->timecreated = $record->timemodified;
        return new preset((int) $DB->insert_record(self::TABLE, $record), $preset->builtin, $preset->config);
    }

    /**
     * Creates a preset from its record. The configuration was checked before it was saved.
     *
     * @param stdClass $record The record.
     * @return preset
     */
    private function create(stdClass $record): preset {
        $config = json_decode($record->configjson, true, 16, JSON_THROW_ON_ERROR);
        return new preset((int) $record->id, (bool) $record->builtin, $config);
    }

    /**
     * Returns a technical name that is not taken.
     *
     * @param string $shortname The name to start with.
     * @return string
     */
    private function get_free_shortname(string $shortname): string {
        global $DB;

        for ($number = 2; $DB->record_exists(self::TABLE, ['shortname' => "{$shortname}_{$number}"]); $number++) {
            continue;
        }
        return "{$shortname}_{$number}";
    }

    /**
     * Forgets what is cached.
     *
     * @param bool $stylesheet Whether the stylesheet has to be compiled again, because the look of the site changed.
     */
    private function purge(bool $stylesheet = false): void {
        $this->cache->purge();
        if ($stylesheet) {
            theme_reset_all_caches();
        }
    }
}
