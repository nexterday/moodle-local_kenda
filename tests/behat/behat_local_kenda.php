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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;

/**
 * Behat steps for the Kenda engine.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_kenda extends behat_base {
    /**
     * Returns the address of a page.
     *
     * | Page           | Description               |
     * | Presets        | Choose, import and export |
     * | Navigation     | Links of the site         |
     * | Inbox          | Inbox of the person       |
     * | Grading        | What waits for a grade    |
     * | Simple view    | Who gets Simple view      |
     * | Studio         | Look of the site          |
     * | Start pages    | Cards of the start pages  |
     * | Additions      | Switches of the additions |
     * | Versions       | Published versions        |
     * | Changed        | Changed settings          |
     * | Administration | Site administration       |
     *
     * @param string $page Name of the page.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        return match (strtolower($page)) {
            'presets' => new moodle_url('/local/kenda/presets.php'),
            'navigation' => new moodle_url('/local/kenda/navigation.php'),
            'simple view' => new moodle_url('/local/kenda/simpleview.php'),
            'grading' => new moodle_url('/local/kenda/grading.php'),
            'studio' => new moodle_url('/local/kenda/studio.php'),
            'start pages', 'additions', 'versions' => new moodle_url('/local/kenda/studio.php', [
                'section' => strtok(strtolower($page), ' '),
            ]),
            'administration' => new moodle_url('/admin/search.php'),
            'changed' => new moodle_url('/local/kenda/changed.php'),
            'inbox' => new moodle_url('/local/kenda/inbox.php'),
            default => throw new Exception("Unrecognised page '{$page}'."),
        };
    }

    /**
     * Returns the selectors of this plugin.
     *
     * @return behat_component_named_selector[]
     */
    public static function get_partial_named_selectors(): array {
        return [
            new behat_component_named_selector('Preset', [
                "//li[.//h3[normalize-space(.) = %locator%]]//div[@data-preset]",
            ]),
        ];
    }

    /**
     * Checks that a page is closed. It is asked for in the background, because Behat takes an error page for a fault.
     *
     * @Then the :page page of Kenda should refuse me
     * @param string $page Name of the page.
     */
    public function the_page_of_kenda_should_refuse_me(string $page): void {
        $url = json_encode($this->resolve_page_url($page)->out(false));
        $html = (string) $this->evaluate_script("(function() {
            const request = new XMLHttpRequest();
            request.open('GET', {$url}, false);
            request.send();
            return request.responseText;
        })()");
        // The sentences for a missing permission and for guests.
        $sentences = [strtok(get_string('nopermissions', 'error', '|'), '|'), get_string('noguest', 'error')];
        foreach ($sentences as $sentence) {
            if (str_contains($html, $sentence) || str_contains($html, s($sentence))) {
                return;
            }
        }
        throw new ExpectationException("The page '{$page}' did not refuse.", $this->getSession());
    }

    /**
     * Checks the main colour that a page sets on top of the stylesheet of the site.
     *
     * @Then the Kenda page colour should be :colour
     * @param string $colour The colour, empty if the page should not set one.
     */
    public function the_kenda_page_colour_should_be(string $colour): void {
        $html = $this->getSession()->getPage()->getContent();
        $actual = preg_match('/<style>:root\{--kenda-primary:([^;]+);/', $html, $matches) ? $matches[1] : '';
        if ($actual !== $colour) {
            throw new ExpectationException("The page colour is '{$actual}', not '{$colour}'.", $this->getSession());
        }
    }
}
