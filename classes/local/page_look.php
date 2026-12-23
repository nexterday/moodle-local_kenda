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

use local_kenda\local\studio\preview;
use moodle_page;

/**
 * The look of a page: the one of its category, or of the site. Somebody who looks at the draft gets the draft.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page_look {
    /**
     * Creates the look.
     *
     * @param preset $preset The preset.
     * @param string $css Rules that the page needs on top of the stylesheet of the site.
     * @param string $logo The logo, empty for the one of Moodle.
     * @param string $layout How courses start, empty for the layout of the preset.
     */
    private function __construct(
        /** @var preset The preset. */
        public readonly preset $preset,
        /** @var string Rules that the page needs on top of the stylesheet of the site. */
        public readonly string $css,
        /** @var string The logo. */
        public readonly string $logo,
        /** @var string How courses start. */
        public readonly string $layout,
    ) {
    }

    /**
     * Finds the look of a page.
     *
     * @param moodle_page $page The page.
     * @return self
     */
    public static function for_page(moodle_page $page): self {
        $manager = new preset_manager();
        // An exam always looks as it does for everybody.
        $draft = $page->pagelayout === 'secure' ? null : preview::get_site();
        $preset = $draft['preset'] ?? $manager->get_site_preset();
        $css = $draft ? $draft['look']->get_tokens($preset->get_tokens())->get_preview_css() : '';
        $logo = $draft ? $draft['look']->logo : (string) get_config('local_kenda', 'logo');

        // Reading the category of the page can need a query, so only do it on sites that use this.
        $path = $manager->has_category_presets() ? ($page->category->path ?? '') : '';
        $own = $path ? $manager->get_category_preset($path) : null;
        if (!$own) {
            return new self($preset, $css, $logo, '');
        }
        $look = $manager->get_category_look($path);
        return new self($own, $css . $look->get_tokens($own->get_tokens())->get_css(), $look->logo ?: $logo, $look->layout);
    }
}
