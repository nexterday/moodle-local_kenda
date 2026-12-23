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
use moodle_page;
use moodle_url;
use theme_kenda\local\shell_config;
use theme_kenda\local\shell_item;

/**
 * Fills the navigation of the theme with the preset, the links of the site and the pins of the person.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shell_provider {
    /** @var string[] What the presets call the features of courses, by the names of the theme. */
    private const COURSE_FEATURES = ['courseline' => 'minimap', 'coursenext' => 'nextdock', 'quickadd' => 'slashinserter'];

    /**
     * Prepares the navigation of a page.
     *
     * @param moodle_page $page The page.
     * @param preset_manager $presets The presets.
     */
    public function __construct(
        /** @var moodle_page The page. */
        private readonly moodle_page $page,
        /** @var preset_manager The presets. */
        private readonly preset_manager $presets = new preset_manager(),
    ) {
    }

    /**
     * Returns the navigation.
     *
     * @param shell_config $base The navigation of the theme.
     * @return shell_config
     */
    public function get_config(shell_config $base): shell_config {
        $preset = $this->presets->get_page_preset($this->page);
        $navigation = $preset->config['navigation'];
        $course = $preset->config['course'];
        $terms = array_filter(['course' => $preset->get_term('course'), 'courses' => $preset->get_term('courses')]);
        $isvisitor = !isloggedin() || isguestuser();
        $facts = new user_facts($this->page);
        $rules = simple_rules::load();

        return new shell_config(
            variant: $navigation['shell'],
            items: $isvisitor ? $base->items : $this->get_items($navigation['items'], $base->items, $facts),
            spaces: $navigation['spaces'],
            features: array_intersect_key($navigation['features'], shell_config::FEATURES)
                + array_map(fn(string $name) => $course['features'][$name], self::COURSE_FEATURES),
            terms: $terms + $base->terms,
            pins: $isvisitor ? $base->pins : [...$base->pins, ...$this->get_pins()],
            tools: $isvisitor ? $base->tools : [
                ...$base->tools,
                ...$this->get_inbox($navigation['features']['inbox']),
                ...$this->get_tools(),
            ],
            menu: [...$base->menu, ...$this->get_menu($isvisitor ? null : $facts)],
            simple: $base->simple || (!$isvisitor && $rules->apply_to($this->page, $facts)),
            simplepreview: $base->simplepreview || $rules->has_any(),
            courselayout: $course['layout'],
            cards: decks::get_cards('learning'),
        );
    }

    /**
     * Returns the links for the bar at the top.
     *
     * @param user_facts|null $facts What is known about the person, null for visitors.
     * @return shell_item[]
     */
    private function get_menu(?user_facts $facts): array {
        $manager = new node_manager();
        $nodes = ($facts ? $manager->get_visible($facts) : $manager->get_public())[node::HEADER] ?? [];
        $children = [];
        foreach ($nodes as $node) {
            if ($node->parentid) {
                $children[$node->parentid][] = self::create_item($node);
            }
        }
        $top = array_filter($nodes, fn(node $node) => !$node->parentid);
        return array_values(array_map(fn(node $node) => self::create_item($node, $children[$node->id] ?? []), $top));
    }

    /**
     * Returns the entries of all spaces.
     *
     * @param array $presetitems The entries of the preset, which are for the learning space.
     * @param shell_item[][] $items The entries of the theme.
     * @param user_facts $facts What is known about the person.
     * @return shell_item[][]
     */
    private function get_items(array $presetitems, array $items, user_facts $facts): array {
        if ($presetitems) {
            $items['learning'] = array_map(fn(array $item) => new shell_item(
                $item['id'],
                preset::format_text($item['label']),
                new moodle_url($item['url']),
                $item['icon'],
                $item['drawer'],
            ), $presetitems);
        }
        // The overviews are on the dashboard, so these spaces start there.
        foreach (['teaching', 'admin'] as $space) {
            if (!empty($items[$space]) && decks::has_overview($space)) {
                $url = new moodle_url('/my/');
                array_unshift($items[$space], new shell_item('dashboard', get_string('myhome'), $url, 'i/dashboard'));
            }
        }
        if (in_array('grading', decks::get_cards('teaching'), true)) {
            $url = new moodle_url('/local/kenda/grading.php');
            $items['teaching'][] = new shell_item('grading', get_string('grading', 'local_kenda'), $url, 'i/edit');
        }

        $visible = (new node_manager())->get_visible($facts);
        unset($visible[node::HEADER]);
        foreach ($visible as $space => $nodes) {
            foreach ($nodes as $node) {
                $items[$space][] = self::create_item($node);
            }
        }
        return $items;
    }

    /**
     * Returns the entry of a link.
     *
     * @param node $node The link.
     * @param shell_item[] $children The entries in its list.
     * @return shell_item
     */
    private static function create_item(node $node, array $children = []): shell_item {
        return new shell_item(
            "node{$node->id}",
            $node->get_label(),
            $node->get_url(),
            $node->icon,
            children: $children,
            newtab: $node->newtab,
        );
    }

    /**
     * Returns the pages that the person pinned.
     *
     * @return shell_item[]
     */
    private function get_pins(): array {
        global $USER;

        $pins = [];
        foreach ((new pin_manager())->get((int) $USER->id) as $url => $title) {
            $pins[] = self::create_pin($url, $title, count($pins));
        }
        return $pins;
    }

    /**
     * Creates the entry of a pinned page.
     *
     * @param string $url The page, from the root of this site.
     * @param string $title Its title.
     * @param int $index Its position.
     * @return shell_item
     */
    public static function create_pin(string $url, string $title, int $index = 0): shell_item {
        $label = format_string($title, true, ['context' => context_system::instance()]);
        return new shell_item("pin{$index}", $label, new moodle_url($url), 'i/star', false, ['data-kenda-pin' => $url]);
    }

    /**
     * Returns the link to the inbox.
     *
     * @param bool $enabled Whether the preset has the inbox.
     * @return shell_item[]
     */
    private function get_inbox(bool $enabled): array {
        $url = new moodle_url('/local/kenda/inbox.php');
        return $enabled ? [new shell_item('inbox', get_string('inbox', 'local_kenda'), $url, 'i/notifications')] : [];
    }

    /**
     * Returns the button that pins the page.
     *
     * @return shell_item[] Empty if the page cannot be pinned.
     */
    private function get_tools(): array {
        global $USER;

        $key = $this->page->has_set_url() ? pin_manager::get_key($this->page->url) : null;
        if ($key === null || !has_capability('local/kenda:managepins', context_system::instance())) {
            return [];
        }

        $pins = (new pin_manager())->get((int) $USER->id);
        $pinned = isset($pins[$key]);
        return [new shell_item('pin', get_string('pinpage', 'local_kenda'), null, $pinned ? 'i/star' : 'i/star-o', false, [
            'data-action' => 'kenda-pin',
            'data-url' => $key,
            'data-title' => $this->get_title(),
            'aria-pressed' => $pinned ? 'true' : 'false',
        ])];
    }

    /**
     * Returns a short title for the page.
     *
     * @return string Plain text.
     */
    private function get_title(): string {
        $title = match (true) {
            (bool) $this->page->cm => $this->page->cm->get_formatted_name(),
            (bool) $this->page->heading => $this->page->heading,
            default => $this->page->title,
        };
        $title = html_entity_decode(strip_tags((string) $title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // The web service refuses text that cleaning would change.
        return trim(clean_param($title, PARAM_TEXT)) ?: get_string('untitledpage', 'local_kenda');
    }
}
