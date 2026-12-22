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
use local_kenda\local\preset_schema;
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
        foreach (preset_schema::SPACES as $space) {
            $nodes = array_values(array_filter($this->manager->get_all(), fn(node $node) => $node->space === $space));
            $last = count($nodes) - 1;
            $spaces[] = [
                'label' => get_string("space_{$space}", 'theme_kenda'),
                'hasnodes' => (bool) $nodes,
                'nodes' => array_map(fn(node $node, int $index) => [
                    'id' => $node->id,
                    'label' => $node->get_label(),
                    'icon' => $output->pix_icon($node->icon, ''),
                    'url' => $node->get_url()->out(false),
                    'address' => $node->url,
                    'everybody' => (bool) $node->visibility?->is_for_everybody(),
                    'editurl' => (new moodle_url('/local/kenda/editnode.php', ['id' => $node->id]))->out(false),
                    'canup' => $index > 0,
                    'candown' => $index < $last,
                ], $nodes, array_keys($nodes)),
            ];
        }

        return [
            'sesskey' => sesskey(),
            'addurl' => (new moodle_url('/local/kenda/editnode.php'))->out(false),
            'spaces' => $spaces,
        ];
    }
}
