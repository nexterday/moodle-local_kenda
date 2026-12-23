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
 * Moves links of the navigation by dragging, or with the list that the handle opens for the keyboard.
 *
 * @module     local_kenda/nodes
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import SortableList from 'core/sortable_list';
import {getString} from 'core/str';
import {add as addToast} from 'core/toast';

const SELECTORS = {
    list: '[data-region="local-kenda-nodes"]',
    handle: '[data-region="local-kenda-handle"]',
    node: '[data-node]',
    button: 'button[name="nodeaction"]',
};

/**
 * Puts the links in an order, and updates the buttons to move them.
 *
 * @param {HTMLElement} list The list.
 * @param {Number[]} order Ids of the links.
 */
const sort = (list, order) => {
    const nodes = new Map([...list.querySelectorAll(SELECTORS.node)].map((node) => [Number(node.dataset.node), node]));
    const sorted = order.filter((id) => nodes.has(id)).map((id) => nodes.get(id));
    list.append(...sorted);
    sorted.forEach((node) => {
        const siblings = sorted.filter((other) => other.dataset.parent === node.dataset.parent);
        node.querySelectorAll(SELECTORS.button).forEach((button) => {
            button.disabled = node === (button.value === 'up' ? siblings[0] : siblings[siblings.length - 1]);
        });
    });
};

/**
 * Saves the new place of a link.
 *
 * @param {HTMLElement} list The list.
 * @param {HTMLElement} node The link.
 * @param {Number[]} before The order before it was moved.
 */
const save = async(list, node, before) => {
    const pending = new Pending('local_kenda/nodes:save');
    let next = node.nextElementSibling;
    while (next && next.dataset.parent !== node.dataset.parent) {
        next = next.nextElementSibling;
    }
    const args = {id: Number(node.dataset.node), beforeid: next ? Number(next.dataset.node) : 0};
    try {
        sort(list, await Promise.resolve(Ajax.call([{methodname: 'local_kenda_move_node', args}])[0]));
        await addToast(await getString('nodemoved', 'local_kenda'));
    } catch (error) {
        sort(list, before);
        Notification.exception(error);
    }
    pending.resolve();
};

/**
 * Starts the module.
 */
export const init = () => {
    document.querySelectorAll(SELECTORS.list).forEach((list) => {
        const getOrder = () => [...list.querySelectorAll(SELECTORS.node)].map((node) => Number(node.dataset.node));
        let before = getOrder();
        if (before.length < 2) {
            return;
        }
        const sortable = new SortableList(list);
        sortable.getElementName = (element) => Promise.resolve(element[0].dataset.name);
        // The dialogue takes its title as HTML, and Moodle reads it from an attribute, where it is a text.
        sortable.getMoveDialogueTitle = (element, handler) => {
            const title = document.createElement('span');
            title.textContent = handler.attr('title') ?? element[0].dataset.name;
            return Promise.resolve(title.innerHTML);
        };
        list.addEventListener(SortableList.EVENTS.elementDragStart, () => {
            before = getOrder();
        });
        list.addEventListener(SortableList.EVENTS.elementDrop, (event) => {
            if (event.detail.positionChanged) {
                save(list, event.detail.element[0], before);
            }
        });
        list.querySelectorAll(SELECTORS.handle).forEach((handle) => {
            handle.hidden = false;
        });
    });
};
