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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_kenda\local\tokens;

/**
 * Tests for the format of presets.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(preset_schema::class)]
#[CoversClass(preset_reader::class)]
#[CoversClass(preset_exception::class)]
final class preset_schema_test extends \advanced_testcase {
    /** @var array The smallest possible preset. */
    private const MINIMAL = ['schema' => 1, 'shortname' => 'music', 'name' => 'Music school'];

    /**
     * Everything but the name has a default.
     */
    public function test_defaults(): void {
        $config = (new preset_schema())->normalise(self::MINIMAL);

        $this->assertSame('music', $config['shortname']);
        $this->assertSame('', $config['industry']);
        $this->assertSame([], $config['terminology']);
        $this->assertSame(['primary' => '#2563eb', 'accent' => '#7c3aed', 'radius' => 16], $config['tokens']);
        $this->assertSame('app_rail', $config['navigation']['shell']);
        $this->assertSame([], $config['navigation']['items']);
        $this->assertSame(preset_schema::SPACES, $config['navigation']['spaces']);
        $this->assertSame('syllabus_hub', $config['course']['layout']);
        $this->assertSame(['calmtimer' => true], $config['exam']);
        $this->assertSame(\theme_kenda\local\features::DEFAULTS, $config['features']);

        // The result is a valid preset itself.
        $this->assertSame($config, (new preset_schema())->normalise($config));
    }

    /**
     * Given values are kept, and texts lose their HTML.
     */
    public function test_values(): void {
        $config = (new preset_schema())->normalise([
            'name' => ' <b>Music</b> school ',
            'terminology' => ['course' => 'Lesson', 'courses' => 'My lessons', 'term' => 'Season'],
            'tokens' => ['primary' => '#0F766E', 'radius' => 0],
            'navigation' => [
                'items' => [
                    ['id' => 'home', 'label' => 'Home', 'url' => '/my/'],
                    ['id' => 'library', 'label' => 'Library', 'icon' => 'mod_book:monologo', 'url' => 'https://example.com/a?b=1'],
                ],
                'spaces' => ['teaching', 'learning'],
                'features' => ['peek' => false],
            ],
            'decks' => ['learning' => []],
            'features' => ['simpleview' => true],
        ] + self::MINIMAL);

        $this->assertSame('Music school', $config['name']);
        // Words of earlier versions are accepted and left out.
        $this->assertSame(['courses' => 'My lessons'], $config['terminology']);
        $this->assertSame(['primary' => '#0f766e', 'accent' => '#7c3aed', 'radius' => 0], $config['tokens']);
        $this->assertSame(
            ['id' => 'home', 'label' => 'Home', 'icon' => 'i/course', 'url' => '/my/', 'drawer' => false],
            $config['navigation']['items'][0],
        );
        $this->assertSame('mod_book:monologo', $config['navigation']['items'][1]['icon']);
        $this->assertSame(['teaching', 'learning'], $config['navigation']['spaces']);
        $this->assertFalse($config['navigation']['features']['peek']);
        $this->assertTrue($config['navigation']['features']['inbox']);
        $this->assertSame([], $config['decks']['learning']);
        $this->assertTrue($config['features']['simpleview']);
        $this->assertTrue($config['features']['home']);
    }

    /**
     * Presets from earlier versions still load. What has no effect any more is left out.
     */
    public function test_old_presets(): void {
        $config = (new preset_schema())->normalise([
            'decks' => [
                'learning' => ['resume', 'streak', 'compliance', 'deadlines', 'certificates'],
                'teaching' => ['signoff', 'teamcompletion'],
            ],
            'stage' => ['modules' => ['mod_lti']],
            'exam' => ['calmtimer' => false, 'expandcanvas' => true],
        ] + self::MINIMAL);

        $this->assertArrayNotHasKey('stage', $config);
        $this->assertSame(['calmtimer' => false], $config['exam']);
        $this->assertSame(['resume', 'goal', 'deadlines'], $config['decks']['learning']);
        $this->assertSame(['grading', 'coursehealth'], $config['decks']['teaching']);
        $this->assertSame(['adminhub', 'plugins', 'drafts'], $config['decks']['admin']);
    }

    /**
     * Data that cannot be used is refused with a message that names the place.
     *
     * @param array $data The changes to the smallest preset.
     * @param string $errorcode The expected error.
     * @param string $path The expected place.
     */
    #[DataProvider('invalid_provider')]
    public function test_invalid(array $data, string $errorcode, string $path): void {
        try {
            (new preset_schema())->normalise($data + self::MINIMAL);
            $this->fail('No exception');
        } catch (preset_exception $e) {
            $this->assertSame($errorcode, $e->errorcode);
            $this->assertSame($path, $e->a->path);
            $this->assertTrue(get_string_manager()->string_exists($errorcode, 'local_kenda'));
        }
    }

    /**
     * Data for test_invalid().
     *
     * @return array
     */
    public static function invalid_provider(): array {
        $item = fn(array $item) => ['navigation' => ['items' => [$item + ['id' => 'a', 'label' => 'A', 'url' => '/my/']]]];
        $path = 'navigation.items.0';

        return [
            'newer format' => [['schema' => 2, 'new' => 1], 'errorpresetschema', ''],
            'unknown setting' => [['colour' => 'red'], 'errorpresetkey', 'colour'],
            'unknown setting in a section' => [['tokens' => ['color' => 'red']], 'errorpresetkey', 'tokens.color'],
            'unknown word' => [['terminology' => ['grade' => 'Mark']], 'errorpresetkey', 'terminology.grade'],
            'section is no list of settings' => [['tokens' => 'red'], 'errorpresettype', 'tokens'],
            'no name' => [['name' => ' '], 'errorpresetmissing', 'name'],
            'name is a number' => [['name' => 1], 'errorpresettype', 'name'],
            'name is a reference' => [['name' => ['string' => 'pluginname']], 'errorpresettype', 'name'],
            'long name' => [['name' => str_repeat('a', 256)], 'errorpresetlong', 'name'],
            'short name with capitals' => [['shortname' => 'Music'], 'errorpresetshortname', 'shortname'],
            'long short name' => [['shortname' => str_repeat('a', 51)], 'errorpresetlong', 'shortname'],
            'colour name' => [['tokens' => ['primary' => 'red']], 'errorpresetcolour', 'tokens.primary'],
            'more CSS' => [['tokens' => ['accent' => '#123456;}']], 'errorpresetcolour', 'tokens.accent'],
            'line break' => [['tokens' => ['accent' => "#123456\n"]], 'errorpresetcolour', 'tokens.accent'],
            'radius as text' => [['tokens' => ['radius' => '16px']], 'errorpresetradius', 'tokens.radius'],
            'large radius' => [['tokens' => ['radius' => 33]], 'errorpresetradius', 'tokens.radius'],
            'shell' => [['navigation' => ['shell' => 'floating']], 'errorpresetchoice', 'navigation.shell'],
            'space' => [['navigation' => ['spaces' => ['parents']]], 'errorpresetchoice', 'navigation.spaces'],
            'space twice' => [
                ['navigation' => ['spaces' => ['admin', 'admin']]], 'errorpresetduplicate', 'navigation.spaces',
            ],
            'feature' => [['features' => ['notices' => 1]], 'errorpresettype', 'features.notices'],
            'switch' => [['exam' => ['calmtimer' => 'yes']], 'errorpresettype', 'exam.calmtimer'],
            'unknown switch' => [['course' => ['features' => ['a' => true]]], 'errorpresetkey', 'course.features.a'],
            'layout' => [['course' => ['layout' => 'tiles']], 'errorpresetchoice', 'course.layout'],
            'card' => [['decks' => ['learning' => ['grading']]], 'errorpresetchoice', 'decks.learning'],
            'items with keys' => [['navigation' => ['items' => ['a' => []]]], 'errorpresettype', 'navigation.items'],
            'many items' => [['navigation' => ['items' => array_fill(0, 51, [])]], 'errorpresetlong', 'navigation.items'],
            'item' => [['navigation' => ['items' => ['a']]], 'errorpresettype', $path],
            'icon' => [$item(['icon' => '<b>']), 'errorpreseticon', "{$path}.icon"],
            'drawer' => [$item(['drawer' => 1]), 'errorpresettype', "{$path}.drawer"],
            'script' => [$item(['url' => 'javascript:alert(1)']), 'errorpreseturl', "{$path}.url"],
            'other site without scheme' => [$item(['url' => '//example.com']), 'errorpreseturl', "{$path}.url"],
            'other site with backslash' => [$item(['url' => '/\example.com']), 'errorpreseturl', "{$path}.url"],
            'relative address' => [$item(['url' => 'my/']), 'errorpreseturl', "{$path}.url"],
            'quote in address' => [$item(['url' => '/my/"onclick=']), 'errorpreseturl', "{$path}.url"],
            'no address' => [$item(['url' => null]), 'errorpresetmissing', "{$path}.url"],
            'same item twice' => [
                ['navigation' => ['items' => array_fill(0, 2, ['id' => 'a', 'label' => 'A', 'url' => '/my/'])]],
                'errorpresetduplicate',
                'navigation.items',
            ],
        ];
    }

    /**
     * Files that are no preset at all are refused.
     *
     * @param string $json Content of the file.
     */
    #[DataProvider('no_preset_provider')]
    public function test_no_preset(string $json): void {
        $this->expectExceptionMessage(get_string('errorpresetjson', 'local_kenda'));
        (new preset_schema())->parse($json);
    }

    /**
     * Data for test_no_preset().
     *
     * @return array
     */
    public static function no_preset_provider(): array {
        return [
            'empty' => [''],
            'text' => ['Hello'],
            'number' => ['1'],
            'list' => ['[1, 2]'],
            'nothing in it' => ['{}'],
            'too deep' => [str_repeat('{"a":', 20) . '1' . str_repeat('}', 20)],
        ];
    }

    /**
     * The presets that come with the plugin are complete, readable and only use what exists.
     *
     * @param string $file The preset file.
     */
    #[DataProvider('builtin_provider')]
    public function test_builtin(string $file): void {
        global $CFG;

        $config = (new preset_schema(true))->parse(file_get_contents($file));
        $this->assertSame(basename($file, '.json'), $config['shortname']);
        $this->assertSame(preset_schema::TERMS, array_keys($config['terminology']));

        $texts = [$config['name'], $config['industry'], ...array_values($config['terminology'])];
        $icons = \core\output\icon_system::instance(\core\output\icon_system::FONTAWESOME)->get_icon_name_map();
        foreach ($config['navigation']['items'] as $item) {
            $texts[] = $item['label'];
            $this->assertArrayHasKey("core:{$item['icon']}", $icons);
            $path = $CFG->dirroot . $item['url'];
            $this->assertFileExists(is_dir($path) ? "{$path}/index.php" : $path);
        }
        foreach ($texts as $text) {
            $this->assertTrue(get_string_manager()->string_exists($text['string'], 'local_kenda'), $text['string']);
        }

        // Links have the main colour as text, the accent is only used for shapes.
        $this->assertGreaterThanOrEqual(4.5, tokens::get_contrast($config['tokens']['primary'], '#ffffff'));
        $this->assertGreaterThanOrEqual(3, tokens::get_contrast($config['tokens']['accent'], '#ffffff'));
    }

    /**
     * Data for test_builtin().
     *
     * @return array
     */
    public static function builtin_provider(): array {
        $files = [];
        foreach (['kids', 'school', 'university', 'training', 'enterprise', 'medical'] as $name) {
            $files[$name] = [__DIR__ . "/../../presets/{$name}.json"];
        }
        return $files;
    }
}
