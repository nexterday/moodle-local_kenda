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
 * Pins the page to the navigation, or removes the pin.
 *
 * @module     local_kenda/pins
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getString} from 'core/str';
import Templates from 'core/templates';
import {add as addToast} from 'core/toast';

const SELECTORS = {
    button: '[data-action="kenda-pin"]',
    icon: '.kenda-item-icon',
    list: '[data-region="kenda-pins"]',
    box: '[data-region="kenda-pins-box"]',
    pin: '[data-kenda-pin]',
};

/**
 * Updates the buttons and the lists of pins.
 *
 * @param {Object} result What the web service returned.
 */
const update = async(result) => {
    const icon = await Templates.renderPix(result.pinned ? 'i/star' : 'i/star-o', 'core', '');
    document.querySelectorAll(SELECTORS.button).forEach((button) => {
        button.setAttribute('aria-pressed', result.pinned ? 'true' : 'false');
        button.querySelector(SELECTORS.icon).innerHTML = icon;
    });

    const {html} = await Templates.renderForPromise('theme_kenda/shell_item', {
        label: result.label,
        url: result.link,
        icon: await Templates.renderPix('i/star', 'core', ''),
        drawer: false,
        current: 'page',
        attributes: [{name: 'data-kenda-pin', value: result.url}],
    });
    document.querySelectorAll(SELECTORS.list).forEach((list) => {
        if (result.pinned) {
            const entry = document.createElement('li');
            entry.innerHTML = html;
            list.append(entry);
        } else {
            [...list.querySelectorAll(SELECTORS.pin)]
                .filter((pin) => pin.dataset.kendaPin === result.url)
                .forEach((pin) => pin.closest('li').remove());
        }
        (list.closest(SELECTORS.box) ?? list).hidden = !list.children.length;
    });
};

/**
 * Handles a click on the button.
 *
 * @param {HTMLElement} button The button.
 */
const toggle = async(button) => {
    if (button.disabled) {
        return;
    }
    const pending = new Pending('local_kenda/pins:toggle');
    button.disabled = true;
    try {
        const {url, title} = button.dataset;
        const result = await Promise.resolve(Ajax.call([{methodname: 'local_kenda_toggle_pin', args: {url, title}}])[0]);
        await update(result);
        await addToast(await getString(result.pinned ? 'pinadded' : 'pinremoved', 'local_kenda'));
    } catch (error) {
        Notification.exception(error);
    }
    button.disabled = false;
    button.focus();
    pending.resolve();
};

/**
 * Starts the module.
 */
export const init = () => {
    document.addEventListener('click', (event) => {
        const button = event.target.closest(SELECTORS.button);
        if (button) {
            toggle(button);
        }
    });
};
