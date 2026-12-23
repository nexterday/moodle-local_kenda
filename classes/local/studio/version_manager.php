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

use cache;
use cache_helper;
use context_system;
use core\clock;
use core\di;
use core\lock\lock_config;
use core_text;
use local_kenda\event\version_published;
use local_kenda\local\logo_store;

/**
 * Keeps the draft of the configuration and the versions to go back to.
 *
 * The draft only has the sections that somebody changed in the Studio. A version has everything, also what other pages change
 * at once, such as the links in the navigation. The methods do not check capabilities, that is up to the page that calls them.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class version_manager {
    /** @var int Number of versions that are kept. */
    public const LIMIT = 10;

    /** @var string The table. */
    private const TABLE = 'local_kenda_drafts';

    /** @var section[] The parts of the configuration by name. */
    private readonly array $sections;

    /**
     * Creates the manager.
     *
     * @param section[]|null $sections The parts of the configuration, null for all of them.
     */
    public function __construct(?array $sections = null) {
        $sections ??= [
            new site_section(),
            new categories_section(),
            new navigation_section(),
            new simple_section(),
            new start_section(),
            new additions_section(),
        ];
        $this->sections = array_combine(array_map(fn(section $section) => $section->get_name(), $sections), $sections);
    }

    /**
     * Returns the draft.
     *
     * @return version|null Null if there is none.
     */
    public function get_draft(): ?version {
        global $DB;

        $records = $DB->get_records(self::TABLE, ['status' => version::DRAFT], 'id DESC', '*', 0, 1);
        return $records ? version::from_record(reset($records)) : null;
    }

    /**
     * Returns the versions, the newest first.
     *
     * @return version[]
     */
    public function get_versions(): array {
        global $DB;

        $records = $DB->get_records_select(self::TABLE, 'status <> ?', [version::DRAFT], 'timecreated DESC, id DESC');
        return array_values(array_map(version::from_record(...), $records));
    }

    /**
     * Returns the configuration of the site as it is now.
     *
     * @return array[] By section.
     */
    public function read(): array {
        return array_map(fn(section $section) => $section->read(), $this->sections);
    }

    /**
     * Returns a section as the draft has it, or as it is now.
     *
     * @param string $name Name of the section.
     * @param version|null $draft The draft.
     * @return array
     */
    public function get_section(string $name, ?version $draft): array {
        return ($draft->data[$name] ?? []) + $this->sections[$name]->read();
    }

    /**
     * Returns what would change if the draft was published.
     *
     * @param version $draft The draft.
     * @return string[] Names of settings, as text.
     */
    public function get_changes(version $draft): array {
        $changes = [];
        foreach ($this->sections as $name => $section) {
            if (!$section instanceof draft_section || !isset($draft->data[$name])) {
                continue;
            }
            $now = $section->read();
            foreach ($section->get_labels() as $key => $label) {
                if (array_key_exists($key, $draft->data[$name]) && $draft->data[$name][$key] !== $now[$key]) {
                    $changes[] = $label;
                }
            }
        }
        return $changes;
    }

    /**
     * Saves a section in the draft. If nothing differs from the site any more, the draft is gone.
     *
     * @param string $name Name of the section.
     * @param array $data The section.
     * @param string $hash Hash of the draft that the person has seen, empty if there was none.
     * @return version|null The draft.
     * @throws studio_exception If somebody else changed the draft in the meantime.
     */
    public function save_draft(string $name, array $data, string $hash): ?version {
        return $this->with_lock(function () use ($name, $data, $hash): ?version {
            global $DB, $USER;

            $draft = $this->get_draft();
            if (($draft?->get_hash() ?? '') !== $hash) {
                throw new studio_exception('errordraftchanged');
            }
            if (!($this->sections[$name] ?? null) instanceof draft_section) {
                throw new \coding_exception("There are no drafts of '{$name}'");
            }
            $record = (object) [
                'userid' => $USER->id,
                'label' => '',
                'status' => version::DRAFT,
                'snapshotjson' => json_encode([$name => $data] + ($draft->data ?? []), JSON_THROW_ON_ERROR),
                'timecreated' => di::get(clock::class)->time(),
            ];
            if ($draft) {
                $DB->update_record(self::TABLE, ['id' => $draft->id] + (array) $record);
            } else {
                $DB->insert_record(self::TABLE, $record);
            }
            $draft = $this->get_draft();
            if (!$this->get_changes($draft)) {
                $this->delete_draft();
                $draft = null;
            }
            $this->clean_up();
            return $draft;
        });
    }

    /**
     * Throws the draft away.
     */
    public function discard_draft(): void {
        $this->with_lock(function (): void {
            $this->delete_draft();
            $this->clean_up();
        });
    }

    /**
     * Publishes the draft.
     *
     * @param string $label Name of the version, may be empty.
     * @param string|null $hash Hash of the draft that the person has seen, null if that does not matter.
     */
    public function publish(string $label = '', ?string $hash = null): void {
        $this->change($label, function () use ($hash): void {
            $draft = $this->get_draft() ?? throw new studio_exception('errornodraft');
            if ($hash !== null && $draft->get_hash() !== $hash) {
                throw new studio_exception('errordraftchanged');
            }
            $this->write($draft->data);
            $this->delete_draft();
        });
    }

    /**
     * Goes back to a version. The draft stays.
     *
     * @param int $id Its id.
     */
    public function restore(int $id): void {
        global $DB;

        $version = version::from_record($DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST));
        if ($version->status === version::DRAFT) {
            throw new studio_exception('errornoversion');
        }
        $date = userdate($version->timecreated, get_string('strftimedatetimeshort', 'langconfig'));
        $this->change(get_string('versionrestored', 'local_kenda', $date), fn() => $this->write($version->data), true);
    }

    /**
     * Changes the site and saves the result as a version.
     *
     * If the site has changed since the last version, it is saved before as well. So nothing gets lost that was changed
     * somewhere else.
     *
     * @param string $label Name of the version.
     * @param callable $change Makes the change.
     * @param bool $isrestored Whether the change goes back to an older version.
     */
    public function change(string $label, callable $change, bool $isrestored = false): void {
        $this->with_lock(function () use ($label, $change, $isrestored): void {
            global $DB, $USER;

            $transaction = $DB->start_delegated_transaction();
            try {
                $before = $this->read();
                $last = $this->get_versions()[0] ?? null;
                if (!$last || version::compare($before, $last->data)) {
                    $this->insert(get_string('versionkept', 'local_kenda'), 0, $before);
                }
                $change();
                $id = $this->insert($label, (int) $USER->id, $this->read());
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                $this->forget_caches();
                if (!$transaction->is_disposed()) {
                    $transaction->rollback($e);
                }
                throw $e;
            }

            $this->forget_caches();
            theme_reset_all_caches();
            $this->clean_up();
            version_published::create([
                'context' => context_system::instance(),
                'objectid' => $id,
                'other' => ['restored' => $isrestored],
            ])->trigger();
        });
    }

    /**
     * Tells whether the draft wants to use a preset.
     *
     * @param string $shortname The technical name of the preset.
     * @return bool
     */
    public function has_in_draft(string $shortname): bool {
        return ($this->get_draft()?->data['site']['preset'] ?? null) === $shortname;
    }

    /**
     * Deletes what nothing uses any more. If somebody is saving right now, the next one who saves does it.
     */
    public function clean(): void {
        try {
            $this->with_lock($this->clean_up(...));
        } catch (studio_exception) {
            return;
        }
    }

    /**
     * Deletes the oldest versions, and the logos that nothing uses any more.
     */
    private function clean_up(): void {
        global $DB;

        $versions = $this->get_versions();
        $old = array_map(fn(version $version) => $version->id, array_slice($versions, self::LIMIT));
        $DB->delete_records_list(self::TABLE, 'id', $old);

        $used = [];
        $all = array_map(fn(version $version) => $version->data, [
            ...array_slice($versions, 0, self::LIMIT),
            ...array_filter([$this->get_draft()]),
        ]);
        array_walk_recursive($all, function ($value, $key) use (&$used): void {
            if ($key === 'logo') {
                $used[] = (string) $value;
            }
        });
        $now = $this->read();
        array_push($used, $now['site']['logo'] ?? '', ...array_column($now['categories'] ?? [], 'logo'));
        logo_store::delete_unused($used);
    }

    /**
     * Changes the site.
     *
     * @param array[] $data The configuration by section. Sections that are missing stay as they are.
     */
    private function write(array $data): void {
        foreach (array_intersect_key($this->sections, $data) as $name => $section) {
            $section->write($data[$name]);
        }
    }

    /**
     * Saves a version that is in use now.
     *
     * @param string $label Its name.
     * @param int $userid Who saved it.
     * @param array[] $data The configuration.
     * @return int Its id.
     */
    private function insert(string $label, int $userid, array $data): int {
        global $DB;

        $DB->set_field(self::TABLE, 'status', version::ARCHIVED, ['status' => version::PUBLISHED]);
        return (int) $DB->insert_record(self::TABLE, (object) [
            'userid' => $userid,
            'label' => core_text::substr($label, 0, 255),
            'snapshotjson' => json_encode($data, JSON_THROW_ON_ERROR),
            'status' => version::PUBLISHED,
            'timecreated' => di::get(clock::class)->time(),
        ]);
    }

    /**
     * Deletes the draft.
     */
    private function delete_draft(): void {
        global $DB;

        $DB->delete_records(self::TABLE, ['status' => version::DRAFT]);
    }

    /**
     * Forgets what is cached about the configuration.
     */
    private function forget_caches(): void {
        foreach (['presets', 'navigation', 'pulse'] as $name) {
            cache::make('local_kenda', $name)->purge();
        }
        cache_helper::invalidate_by_definition('core', 'config', [], ['theme_kenda', 'local_kenda']);
    }

    /**
     * Does something while nobody else changes the draft or the versions.
     *
     * @param callable $do What to do.
     * @return mixed What it returns.
     */
    private function with_lock(callable $do): mixed {
        $lock = lock_config::get_lock_factory('local_kenda')->get_lock('studio', 10);
        if (!$lock) {
            throw new studio_exception('errorstudiobusy');
        }
        try {
            return $do();
        } finally {
            $lock->release();
        }
    }
}
