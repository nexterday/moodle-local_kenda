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
        $visible = array_filter($this->get_all(), fn(node $node) => (bool) $node->visibility?->is_met($facts));
        return $this->group($visible);
    }

    /**
     * Returns the links that visitors see: only those that have no conditions.
     *
     * @return node[][] By space.
     */
    public function get_public(): array {
        return $this->group(array_filter($this->get_all(), fn(node $node) => (bool) $node->visibility?->is_for_everybody()));
    }

    /**
     * Returns the links that can have others in their list.
     *
     * @return node[] By id.
     */
    public function get_parents(): array {
        return array_filter($this->get_all(), fn(node $node) => $node->space === node::HEADER && !$node->parentid);
    }

    /**
     * Groups links by their space. Nobody sees a link if the one above it is hidden.
     *
     * @param node[] $nodes The links by id.
     * @return node[][]
     */
    private function group(array $nodes): array {
        $groups = [];
        foreach ($nodes as $node) {
            if (!$node->parentid || isset($nodes[$node->parentid])) {
                $groups[$node->space][] = $node;
            }
        }
        return $groups;
    }

    /**
     * Saves a link. A new one, and one that moves to another space or list, goes to the end.
     *
     * There is one level of lists. If a link with a list goes into another one, its own links stay at the top.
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
            'parentid' => $this->get_parent_id($node),
            'newtab' => (int) $node->newtab,
        ];

        $transaction = $DB->start_delegated_transaction();
        $old = $node->id ? $this->get($node->id) : null;
        if ($old?->space !== $node->space || $old->parentid !== $record->parentid) {
            $last = $DB->get_field(self::TABLE, 'MAX(sortorder)', ['space' => $node->space]);
            $record->sortorder = (int) $last + 1;
        }
        if ($old) {
            $record->id = $node->id;
            $DB->update_record(self::TABLE, $record);
            if ($node->space !== node::HEADER || $record->parentid) {
                $this->release_children($node->id);
            }
        } else {
            if ($DB->count_records(self::TABLE) >= self::LIMIT) {
                throw new \moodle_exception('errornodelimit', 'local_kenda', '', self::LIMIT);
            }
            $record->id = $DB->insert_record(self::TABLE, $record);
        }
        $transaction->allow_commit();
        $this->cache->purge();

        $this->trigger($old ? node_updated::class : node_created::class, (int) $record->id, $node);
        return (int) $record->id;
    }

    /**
     * Returns the link above a link, if it can have a list.
     *
     * @param node $node The link.
     * @return int Its id, 0 if there is none.
     */
    private function get_parent_id(node $node): int {
        $canhave = $node->space === node::HEADER && $node->parentid !== $node->id;
        return $canhave && isset($this->get_parents()[$node->parentid]) ? $node->parentid : 0;
    }

    /**
     * Moves the links in the list of a link to the top level.
     *
     * @param int $id The link with the list.
     */
    private function release_children(int $id): void {
        global $DB;

        $DB->set_field(self::TABLE, 'parentid', 0, ['parentid' => $id]);
    }

    /**
     * Moves a link in its space, or in the list it belongs to.
     *
     * @param node $node The link.
     * @param int $direction -1 for up, 1 for down.
     */
    public function move(node $node, int $direction): void {
        global $DB;

        $select = 'space = :space AND parentid = :parentid ORDER BY sortorder, id';
        $params = ['space' => $node->space, 'parentid' => $node->parentid];
        $ids = $DB->get_fieldset_select(self::TABLE, 'id', $select, $params);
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
     * Moves a link in front of another one in the same place.
     *
     * @param node $node The link.
     * @param int $beforeid The other link, 0 for the end.
     * @return int[] Ids of all links in the space, in their order, each followed by the links in its list.
     */
    public function move_before(node $node, int $beforeid): array {
        global $DB;

        $all = array_filter($this->get_all(), fn(node $other) => $other->space === $node->space);
        $ids = array_keys(array_filter(
            $all,
            fn(node $other) => $other->parentid === $node->parentid && $other->id !== $node->id,
        ));
        $position = array_search($beforeid, $ids, true);
        array_splice($ids, $position === false ? count($ids) : $position, 0, [$node->id]);

        $transaction = $DB->start_delegated_transaction();
        foreach ($ids as $index => $id) {
            $DB->set_field(self::TABLE, 'sortorder', $index + 1, ['id' => $id]);
        }
        $transaction->allow_commit();
        $this->cache->purge();
        $this->trigger(node_updated::class, $node->id, $node);

        $order = [];
        $all = array_filter($this->get_all(), fn(node $other) => $other->space === $node->space);
        foreach (array_filter($all, fn(node $other) => !$other->parentid) as $id => $top) {
            array_push($order, $id, ...array_keys(array_filter($all, fn(node $other) => $other->parentid === $id)));
        }
        return $order;
    }

    /**
     * Returns all links without their ids, for a saved version.
     *
     * @return array[] Each with the links in its list as children.
     */
    public function export(): array {
        $lists = [];
        foreach ($this->get_all() as $node) {
            $lists[$node->parentid][$node->id] = [
                'space' => $node->space,
                'label' => $node->label,
                'url' => $node->url,
                'icon' => $node->icon,
                'newtab' => $node->newtab,
                // A condition that cannot be read stays that way, so that the link stays hidden.
                'visibility' => $node->visibility ? $node->visibility->to_json() : '-',
            ];
        }
        $links = [];
        foreach ($lists[0] ?? [] as $id => $link) {
            $links[] = $link + ['children' => array_values($lists[$id] ?? [])];
        }
        return $links;
    }

    /**
     * Replaces all links by those of a saved version.
     *
     * @param array[] $links What export() returned.
     */
    public function replace_all(array $links): void {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records(self::TABLE);
        $this->insert_all($links);
        $transaction->allow_commit();
        $this->cache->purge();
    }

    /**
     * Adds links to the database.
     *
     * @param array[] $links The links.
     * @param int $parentid The link with the list that they go into, 0 for the top level.
     */
    private function insert_all(array $links, int $parentid = 0): void {
        global $DB;

        foreach ($links as $index => $link) {
            $id = $DB->insert_record(self::TABLE, (object) [
                'parentid' => $parentid,
                'space' => $link['space'],
                'label' => $link['label'],
                'url' => $link['url'],
                'icon' => $link['icon'],
                'newtab' => (int) $link['newtab'],
                'visibilityjson' => $link['visibility'],
                'sortorder' => $index + 1,
            ]);
            $this->insert_all($link['children'] ?? [], (int) $id);
        }
    }

    /**
     * Deletes a link. The links in its list stay, at the top level.
     *
     * @param node $node The link.
     */
    public function delete(node $node): void {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        $this->release_children($node->id);
        $DB->delete_records(self::TABLE, ['id' => $node->id]);
        $transaction->allow_commit();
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
