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

/**
 * Leaves only the changed settings on a page of the site administration. Hidden fields stay part of the form.
 *
 * @module     local_kenda/changed
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const KEY = 'local_kenda/changedonly';

const SELECTORS = {
    region: '[data-region="local-kenda-changed"]',
    button: '[data-action="local-kenda-changed"]',
    row: '.form-item[id^="admin-"]',
    error: '.error',
};

/**
 * Remembers the choice until the tab is closed.
 *
 * @param {Boolean} active Whether only changed settings are shown.
 */
const remember = (active) => {
    try {
        window.sessionStorage.setItem(KEY, active ? '1' : '0');
    } catch (error) {
        // Without storage, the next page starts with all settings.
    }
};

/**
 * Tells what was chosen before.
 *
 * @returns {Boolean}
 */
const isRemembered = () => {
    try {
        return window.sessionStorage.getItem(KEY) === '1';
    } catch (error) {
        return false;
    }
};

/**
 * Shows all settings or only the changed ones.
 *
 * @param {HTMLElement} region The region with the button.
 * @param {Boolean} active Whether to show only the changed ones.
 */
const show = (region, active) => {
    const ids = JSON.parse(region.dataset.ids);
    document.querySelectorAll(SELECTORS.row).forEach((row) => {
        // A message about a mistake has to stay visible.
        row.hidden = active && !ids.includes(row.id) && !row.querySelector(SELECTORS.error);
    });
    region.querySelector(SELECTORS.button).setAttribute('aria-pressed', active ? 'true' : 'false');
};

/**
 * Starts the module.
 */
export const init = () => {
    const region = document.querySelector(SELECTORS.region);
    if (!region) {
        return;
    }
    const button = region.querySelector(SELECTORS.button);
    button.addEventListener('click', () => {
        const active = button.getAttribute('aria-pressed') !== 'true';
        show(region, active);
        remember(active);
    });
    region.hidden = false;
    // Links from the list of changed settings lead to one of them, so everything else may stay hidden.
    if (isRemembered()) {
        show(region, true);
    }
};
