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

use theme_kenda\local\features;
use theme_kenda\local\tokens;

/**
 * The format of a preset: checks data from outside and fills in what is missing.
 *
 * Settings that are not known are refused, so that a typing error does not go unnoticed. The result only contains
 * colours, numbers, known words, plain text and safe addresses.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preset_schema {
    /** @var int Version of the format. */
    public const VERSION = 1;

    /** @var string[] Words that a preset can replace. */
    public const TERMS = ['courses', 'teacher'];

    /** @var string[] Words that presets from earlier versions can have. Nothing showed them. */
    private const OLD_TERMS = ['course', 'category', 'student', 'term'];

    /** @var string[] Shapes of the navigation. */
    public const SHELLS = ['app_rail', 'top_mega_bar'];

    /** @var string[] Views a person can switch between. They never grant or hide access. */
    public const SPACES = ['learning', 'teaching', 'admin'];

    /** @var string[] Presentations of a course. */
    public const LAYOUTS = ['syllabus_hub', 'cinema_playlist', 'kanban_sprint'];

    /** @var string[][] Cards that can be on the start page of each space. */
    public const DECKS = [
        'learning' => ['resume', 'deadlines', 'grades', 'courses', 'goal'],
        'teaching' => ['grading', 'atrisk', 'stuck', 'coursehealth'],
        'admin' => ['adminhub', 'plugins', 'drafts'],
    ];

    /** @var string[][] Cards that presets from earlier versions can have, and what they are now, if anything. */
    private const OLD_CARDS = [
        'learning' => ['streak' => 'goal', 'compliance' => 'deadlines', 'competencies' => '', 'certificates' => ''],
        'teaching' => ['signoff' => 'grading', 'teamcompletion' => 'coursehealth'],
        'admin' => ['cohortsync' => ''],
    ];

    /** @var bool[] Parts of the navigation that can be switched off, with their defaults. */
    private const NAVIGATION_FEATURES = [
        'breadcrumbs' => true,
        'commandpalette' => true,
        'inbox' => true,
        'peek' => true,
    ];

    /** @var bool[] Parts of the course page that can be switched off, with their defaults. */
    private const COURSE_FEATURES = [
        'minimap' => true,
        'nextdock' => true,
        'slashinserter' => true,
    ];

    /** @var bool[] Options of the exam page, with their defaults. */
    private const EXAM_FEATURES = ['calmtimer' => true];

    /** @var preset_reader Checks single values. */
    private readonly preset_reader $reader;

    /**
     * Prepares the check.
     *
     * @param bool $builtin Whether the preset comes with the plugin. Only then texts can refer to language strings.
     */
    public function __construct(bool $builtin = false) {
        $this->reader = new preset_reader($builtin);
    }

    /**
     * Reads a preset file.
     *
     * @param string $json Content of the file.
     * @return array The complete configuration.
     * @throws preset_exception If the file cannot be used.
     */
    public function parse(string $json): array {
        $data = json_decode($json, true, 16);
        if (!is_array($data) || !$data || array_is_list($data)) {
            throw new preset_exception('errorpresetjson');
        }
        return $this->normalise($data);
    }

    /**
     * Checks a preset and adds the defaults.
     *
     * @param array $data The preset.
     * @return array The complete configuration.
     * @throws preset_exception If something in it cannot be used.
     */
    public function normalise(array $data): array {
        // A newer format may have settings that are not known here, so this comes first.
        if (($data['schema'] ?? null) !== self::VERSION) {
            throw new preset_exception('errorpresetschema');
        }
        $this->reader->check_keys($data, [
            'schema', 'shortname', 'name', 'industry', 'terminology', 'tokens', 'navigation', 'course', 'decks',
            'features', 'stage', 'exam',
        ]);
        // Presets from earlier versions can have these. They have no effect any more.
        unset($data['stage']);
        if (is_array($data['exam'] ?? null)) {
            unset($data['exam']['expandcanvas']);
        }
        if (is_array($data['course']['features'] ?? null)) {
            unset($data['course']['features']['missionbrief']);
        }

        return [
            'schema' => self::VERSION,
            'shortname' => $this->reader->shortname($data, 'shortname', 50),
            'name' => $this->reader->text($data['name'] ?? null, 'name'),
            'industry' => ($data['industry'] ?? '') !== '' ? $this->reader->text($data['industry'], 'industry') : '',
            'terminology' => $this->terminology(
                $this->reader->section($data, 'terminology', [...self::TERMS, ...self::OLD_TERMS]),
            ),
            'tokens' => $this->tokens($this->reader->section($data, 'tokens', ['primary', 'accent', 'radius'])),
            'navigation' => $this->navigation(
                $this->reader->section($data, 'navigation', ['shell', 'items', 'spaces', 'features']),
            ),
            'course' => $this->course($this->reader->section($data, 'course', ['layout', 'features'])),
            'decks' => $this->decks($this->reader->section($data, 'decks', self::SPACES)),
            'features' => $this->reader->flags($data, 'features', '', features::DEFAULTS),
            'exam' => $this->reader->flags($data, 'exam', '', self::EXAM_FEATURES),
        ];
    }

    /**
     * Checks the words.
     *
     * @param array $data The section.
     * @return array Only the words that the preset replaces.
     */
    private function terminology(array $data): array {
        $terms = [];
        foreach (array_intersect_key($data, array_flip(self::TERMS)) as $term => $text) {
            $terms[$term] = $this->reader->text($text, "terminology.{$term}");
        }
        return $terms;
    }

    /**
     * Checks colours and corners.
     *
     * @param array $data The section.
     * @return array
     */
    private function tokens(array $data): array {
        $data += [
            'primary' => tokens::DEFAULT_PRIMARY,
            'accent' => tokens::DEFAULT_ACCENT,
            'radius' => tokens::DEFAULT_RADIUS,
        ];

        foreach (['primary', 'accent'] as $name) {
            if (!is_string($data[$name]) || !preg_match('/^#[0-9a-f]{6}$/iD', $data[$name])) {
                throw new preset_exception('errorpresetcolour', "tokens.{$name}");
            }
        }
        if (!is_int($data['radius']) || $data['radius'] < 0 || $data['radius'] > tokens::MAX_RADIUS) {
            throw new preset_exception('errorpresetradius', 'tokens.radius', tokens::MAX_RADIUS);
        }

        return [
            'primary' => strtolower($data['primary']),
            'accent' => strtolower($data['accent']),
            'radius' => $data['radius'],
        ];
    }

    /**
     * Checks the navigation.
     *
     * @param array $data The section.
     * @return array
     */
    private function navigation(array $data): array {
        $items = [];
        foreach ($this->reader->entries($data, 'items', 'navigation') as $index => $item) {
            $item = $this->item($item, "navigation.items.{$index}");
            if (isset($items[$item['id']])) {
                throw new preset_exception('errorpresetduplicate', 'navigation.items');
            }
            $items[$item['id']] = $item;
        }

        return [
            'shell' => $this->reader->choice($data['shell'] ?? self::SHELLS[0], self::SHELLS, 'navigation.shell'),
            'items' => array_values($items),
            'spaces' => $this->reader->choices($data, 'spaces', 'navigation', self::SPACES, self::SPACES),
            'features' => $this->reader->flags($data, 'features', 'navigation', self::NAVIGATION_FEATURES),
        ];
    }

    /**
     * Checks a navigation item.
     *
     * @param mixed $item The item.
     * @param string $path Where it is.
     * @return array
     */
    private function item(mixed $item, string $path): array {
        if (!is_array($item)) {
            throw new preset_exception('errorpresettype', $path);
        }
        $this->reader->check_keys($item, ['id', 'label', 'icon', 'url', 'drawer'], $path);

        $icon = $item['icon'] ?? 'i/course';
        if (!is_string($icon) || strlen($icon) > 100 || !preg_match('~^([a-z][a-z0-9_]*:)?[a-z0-9_-]+(/[a-z0-9_-]+)*$~iD', $icon)) {
            throw new preset_exception('errorpreseticon', "{$path}.icon");
        }
        $drawer = $item['drawer'] ?? false;
        if (!is_bool($drawer)) {
            throw new preset_exception('errorpresettype', "{$path}.drawer");
        }

        return [
            'id' => $this->reader->shortname($item, 'id', 50, $path),
            'label' => $this->reader->text($item['label'] ?? null, "{$path}.label"),
            'icon' => $icon,
            'url' => $this->reader->url($item['url'] ?? null, "{$path}.url"),
            'drawer' => $drawer,
        ];
    }

    /**
     * Checks the defaults for courses.
     *
     * @param array $data The section.
     * @return array
     */
    private function course(array $data): array {
        return [
            'layout' => $this->reader->choice($data['layout'] ?? self::LAYOUTS[0], self::LAYOUTS, 'course.layout'),
            'features' => $this->reader->flags($data, 'features', 'course', self::COURSE_FEATURES),
        ];
    }

    /**
     * Checks the cards on the start pages.
     *
     * @param array $data The section.
     * @return array
     */
    private function decks(array $data): array {
        $decks = [];
        foreach (self::DECKS as $space => $cards) {
            $known = [...$cards, ...array_keys(self::OLD_CARDS[$space])];
            $decks[$space] = self::clean_cards($space, $this->reader->choices($data, $space, 'decks', $known, $cards));
        }
        return $decks;
    }

    /**
     * Replaces the cards that presets from earlier versions can have.
     *
     * @param string $space The space.
     * @param string[] $cards The cards.
     * @return string[] Cards that are known, each of them once.
     */
    public static function clean_cards(string $space, array $cards): array {
        $cards = array_map(fn(string $card) => self::OLD_CARDS[$space][$card] ?? $card, $cards);
        return array_values(array_unique(array_intersect($cards, self::DECKS[$space])));
    }
}
