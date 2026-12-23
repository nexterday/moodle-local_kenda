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

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use local_kenda\local\node;
use local_kenda\local\node_manager;
use moodle_url;

/**
 * Page with the links that the site added to the navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class navigation_page implements renderable, templatable {
    /**
     * Creates the page.
     *
     * @param node_manager $manager The links.
     */
    public function __construct(
        /** @var node_manager The links. */
        private readonly node_manager $manager,
    ) {
    }

    /**
     * Does what a button on the page asks for.
     *
     * @param node_manager $manager The links.
     * @param string $action up, down or delete.
     * @param int $id The link.
     * @return string Message about the result as HTML, empty if there is nothing to say.
     */
    public static function run_action(node_manager $manager, string $action, int $id): string {
        $node = $manager->get($id);
        if ($action === 'delete') {
            $manager->delete($node);
            return get_string('nodedeleted', 'local_kenda', $node->get_label());
        }
        if ($action === 'up' || $action === 'down') {
            $manager->move($node, $action === 'up' ? -1 : 1);
            return '';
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
        $spaces = [];
        foreach (node::PLACES as $place) {
            $nodes = $this->get_rows($place, $output);
            $spaces[] = [
                'label' => $place === node::HEADER
                    ? get_string('nodeheader', 'local_kenda') : get_string("space_{$place}", 'theme_kenda'),
                'hasnodes' => (bool) $nodes,
                'nodes' => $nodes,
            ];
        }

        return [
            'sesskey' => sesskey(),
            'addurl' => (new moodle_url('/local/kenda/editnode.php'))->out(false),
            'spaces' => $spaces,
        ];
    }

    /**
     * Returns the links of a place. Those in a list follow the link they belong to.
     *
     * @param string $place One of the places.
     * @param renderer_base $output The renderer.
     * @param int $parentid The link with the list, 0 for the top level.
     * @return array[]
     */
    private function get_rows(string $place, renderer_base $output, int $parentid = 0): array {
        $nodes = array_values(array_filter(
            $this->manager->get_all(),
            fn(node $node) => $node->space === $place && $node->parentid === $parentid,
        ));
        $rows = [];
        foreach ($nodes as $index => $node) {
            $rows[] = [
                'id' => $node->id,
                'parentid' => $node->parentid,
                'name' => html_entity_decode($node->get_label(), ENT_QUOTES, 'UTF-8'),
                'movetitle' => get_string('movename', 'local_kenda', html_entity_decode($node->get_label(), ENT_QUOTES, 'UTF-8')),
                'label' => $node->get_label(),
                'icon' => $output->pix_icon($node->icon, ''),
                'url' => $node->get_url()->out(false),
                'address' => $node->url,
                'child' => (bool) $parentid,
                'newtab' => $node->newtab,
                'everybody' => (bool) $node->visibility?->is_for_everybody(),
                'editurl' => (new moodle_url('/local/kenda/editnode.php', ['id' => $node->id]))->out(false),
                'canup' => $index > 0,
                'candown' => $index < count($nodes) - 1,
            ];
            if (!$parentid) {
                array_push($rows, ...$this->get_rows($place, $output, $node->id));
            }
        }
        return $rows;
    }
}
