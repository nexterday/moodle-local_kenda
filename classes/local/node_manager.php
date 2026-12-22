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
use context_system;
use local_kenda\event\node_created;
use local_kenda\event\node_deleted;
use local_kenda\event\node_updated;
use stdClass;

/**
 * Manages the links that the site added to the navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class node_manager {
    /** @var int Largest number of links, so that the navigation stays usable. */
    public const LIMIT = 100;

    /** @var string Table with the links. */
    private const TABLE = 'local_kenda_nav_nodes';

    /** @var cache The links as they are in the database. */
    private readonly cache $cache;

    /**
     * Creates the manager.
     */
    public function __construct() {
        $this->cache = cache::make('local_kenda', 'navigation');
    }

    /**
     * Returns all links.
     *
     * @return node[] By id, in the order of the navigation.
     */
    public function get_all(): array {
        global $DB;

        $records = $this->cache->get('nodes');
        if (!is_array($records)) {
            $records = array_map(
                fn(stdClass $record) => (array) $record,
                $DB->get_records(self::TABLE, null, 'space, sortorder, id'),
            );
            $this->cache->set('nodes', $records);
        }
        return array_map(fn(array $record) => node::from_record((object) $record), $records);
    }

    /**
     * Returns a link.
     *
     * @param int $id Its id.
     * @return node
     */
    public function get(int $id): node {
        global $DB;

        return node::from_record($DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST));
    }

    /**
     * Returns the links that a person sees.
     *
     * @param user_facts $facts What is known about the person.
     * @return node[][] By space.
     */
    public function get_visible(user_facts $facts): array {
        $nodes = [];
        foreach ($this->get_all() as $node) {
            if ($node->visibility?->is_met($facts)) {
                $nodes[$node->space][] = $node;
            }
        }
        return $nodes;
    }

    /**
     * Saves a link. A new one, and one that moves to another space, goes to the end.
     *
     * @param node $node The link.
     * @return int Its id.
     */
    public function save(node $node): int {
        global $DB;

        $record = (object) [
            'space' => $node->space,
            'label' => $node->label,
            'url' => $node->url,
            'icon' => $node->icon,
            'visibilityjson' => $node->visibility?->to_json(),
        ];

        $transaction = $DB->start_delegated_transaction();
        $old = $node->id ? $this->get($node->id) : null;
        if ($old?->space !== $node->space) {
            $last = $DB->get_field(self::TABLE, 'MAX(sortorder)', ['space' => $node->space]);
            $record->sortorder = (int) $last + 1;
        }
        if ($old) {
            $record->id = $node->id;
            $DB->update_record(self::TABLE, $record);
        } else {
            if ($DB->count_records(self::TABLE) >= self::LIMIT) {
                throw new \moodle_exception('errornodelimit', 'local_kenda', '', self::LIMIT);
            }
            $record->parentid = 0;
            $record->id = $DB->insert_record(self::TABLE, $record);
        }
        $transaction->allow_commit();
        $this->cache->purge();

        $this->trigger($old ? node_updated::class : node_created::class, (int) $record->id, $node);
        return (int) $record->id;
    }

    /**
     * Moves a link in its space.
     *
     * @param node $node The link.
     * @param int $direction -1 for up, 1 for down.
     */
    public function move(node $node, int $direction): void {
        global $DB;

        $ids = $DB->get_fieldset_select(self::TABLE, 'id', 'space = :space ORDER BY sortorder, id', ['space' => $node->space]);
        $ids = array_map('intval', $ids);
        $from = array_search($node->id, $ids, true);
        $to = $from + ($direction < 0 ? -1 : 1);
        if ($from === false || !isset($ids[$to])) {
            return;
        }

        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
        $transaction = $DB->start_delegated_transaction();
        foreach ($ids as $index => $id) {
            $DB->set_field(self::TABLE, 'sortorder', $index + 1, ['id' => $id]);
        }
        $transaction->allow_commit();
        $this->cache->purge();
        $this->trigger(node_updated::class, $node->id, $node);
    }

    /**
     * Deletes a link.
     *
     * @param node $node The link.
     */
    public function delete(node $node): void {
        global $DB;

        $DB->delete_records(self::TABLE, ['id' => $node->id]);
        $this->cache->purge();
        $this->trigger(node_deleted::class, $node->id, $node);
    }

    /**
     * Writes a change to the logs.
     *
     * @param string $event Class of the event.
     * @param int $id Id of the link.
     * @param node $node The link.
     */
    private function trigger(string $event, int $id, node $node): void {
        $event::create([
            'context' => context_system::instance(),
            'objectid' => $id,
            'other' => ['space' => $node->space],
        ])->trigger();
    }
}
