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
 * Shows a sample of the look while it is chosen, and helps with the colours.
 *
 * @module     local_kenda/studio
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {getString} from 'core/str';

const SELECTORS = {
    form: '[data-region="local-kenda-look"] form',
    sample: '[data-region="local-kenda-sample"]',
    course: '[data-region="local-kenda-sample-course"]',
    logo: '[data-region="local-kenda-sample-logo"]',
    contrast: '[data-region="local-kenda-contrast"]',
    fromLogo: '[data-action="local-kenda-logo-colour"]',
    undo: '[data-action="local-kenda-undo"]',
    image: '.filemanager img.realpreview',
    hasFiles: '.filemanager:not(.fm-nofiles), .filemanager.fm-updating',
};

const FIELDS = ['preset', 'primary', 'accent', 'radius', 'font', 'layout'];
const COLOURS = ['primary', 'accent'];
const TEXT_CONTRAST = 4.5;
const LOGO_WAIT = 3000;

/**
 * Returns the parts of a colour.
 *
 * @param {String} colour The colour.
 * @returns {Number[]|null} Red, green and blue, null for anything but a hexadecimal colour.
 */
const getParts = (colour) => {
    if (!/^#([0-9a-f]{3}){1,2}$/i.test(colour)) {
        return null;
    }
    const digits = colour.length === 4 ? colour.slice(1).replace(/./g, '$&$&') : colour.slice(1);
    return [0, 2, 4].map((start) => parseInt(digits.substr(start, 2), 16));
};

/**
 * Returns the contrast of a colour with white, as defined by WCAG.
 *
 * @param {Number[]} parts Red, green and blue.
 * @returns {Number}
 */
const getContrast = (parts) => {
    const luminance = [0.2126, 0.7152, 0.0722].reduce((sum, weight, index) => {
        const value = parts[index] / 255;
        return sum + weight * (value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4);
    }, 0);
    return 1.05 / (luminance + 0.05);
};

/**
 * Writes parts of a colour as a hexadecimal colour.
 *
 * @param {Number[]} parts Red, green and blue.
 * @returns {String}
 */
const toHex = (parts) => '#' + parts.map((part) => Math.round(part).toString(16).padStart(2, '0')).join('');

/**
 * Finds the strongest colour of an image.
 *
 * @param {HTMLImageElement} image The image.
 * @returns {String|null} Null if there are only shades of grey, or the image cannot be read.
 */
const findColour = (image) => {
    const size = 48;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const context = canvas.getContext('2d');
    let pixels;
    try {
        context.drawImage(image, 0, 0, size, size);
        pixels = context.getImageData(0, 0, size, size).data;
    } catch (error) {
        return null;
    }
    const groups = new Map();
    for (let index = 0; index < pixels.length; index += 4) {
        const parts = [...pixels.slice(index, index + 3)];
        const range = Math.max(...parts) - Math.min(...parts);
        if (pixels[index + 3] < 128 || range < 40) {
            continue;
        }
        const key = parts.map((part) => Math.floor(part / 32)).join();
        const group = groups.get(key) ?? {weight: 0, amount: 0, sum: [0, 0, 0]};
        group.weight += range;
        group.amount++;
        group.sum = group.sum.map((part, position) => part + parts[position]);
        groups.set(key, group);
    }
    const best = [...groups.values()].sort((first, second) => second.weight - first.weight)[0];
    return best ? toHex(best.sum.map((part) => part / best.amount)) : null;
};

/** The form with its sample. */
class LookForm {
    /**
     * Prepares the form.
     *
     * @param {HTMLFormElement} form The form.
     * @param {HTMLElement} sample The sample.
     */
    constructor(form, sample) {
        this.form = form;
        this.sample = sample;
        this.looks = JSON.parse(sample.dataset.looks);
        this.fonts = JSON.parse(sample.dataset.fonts);
        this.pickers = {};
        this.history = [];
        this.state = this.read();
    }

    /**
     * Returns a field.
     *
     * @param {String} name Its name.
     * @returns {HTMLElement|null}
     */
    getField(name) {
        return this.form.querySelector(`select[name="${name}"], input[name="${name}"]`);
    }

    /**
     * Returns what the fields contain.
     *
     * @returns {Object}
     */
    read() {
        const fields = FIELDS.filter((name) => this.getField(name));
        return Object.fromEntries(fields.map((name) => [name, this.getField(name).value.trim()]));
    }

    /**
     * Fills in fields.
     *
     * @param {Object} values The values by name.
     */
    write(values) {
        Object.entries(values).forEach(([name, value]) => {
            const field = this.getField(name);
            if (field.value !== value) {
                field.value = value;
                // The form shows and hides fields when others change.
                field.dispatchEvent(new Event('change', {bubbles: true}));
            }
        });
        this.show();
    }

    /**
     * Remembers the last values after a change, and shows the new ones.
     */
    change() {
        const values = this.read();
        if (JSON.stringify(values) === JSON.stringify(this.state)) {
            return;
        }
        this.history.push(this.state);
        this.state = values;
        this.show();
    }

    /**
     * Goes back to the values before the last change.
     */
    undo() {
        const values = this.history.pop();
        if (values) {
            this.state = values;
            this.write(values);
        }
    }

    /**
     * Shows the values in the sample.
     */
    show() {
        const values = this.read();
        const base = this.looks[values.preset] ?? this.looks[''];
        const isColour = (colour) => colour !== '' && window.CSS.supports('color', colour);
        const [primary, accent] = COLOURS.map((name) => isColour(values[name]) ? values[name] : base[name]);
        const parts = getParts(primary);
        const contrast = parts ? getContrast(parts) : TEXT_CONTRAST;

        const style = this.sample.style;
        style.setProperty('--local-kenda-primary', primary);
        style.setProperty('--local-kenda-accent', accent);
        style.setProperty('--local-kenda-text', contrast >= TEXT_CONTRAST ? '#ffffff' : '#000000');
        style.setProperty('--local-kenda-radius', `${values.radius || base.radius}px`);
        style.setProperty('--local-kenda-font', this.fonts[values.font || base.font] || 'inherit');
        this.sample.querySelector(SELECTORS.course).textContent = base.courses;
        this.sample.querySelector(SELECTORS.undo).disabled = !this.history.length;

        COLOURS.forEach((name) => {
            const colour = getParts(name === 'primary' ? primary : accent);
            if (colour) {
                this.pickers[name].value = toHex(colour);
            }
        });
        this.showLogo();
        this.say(contrast >= TEXT_CONTRAST ? 'contrastfine' : 'contrastlow');
    }

    /**
     * Shows the logo that is in the form.
     */
    showLogo() {
        const image = this.form.querySelector(SELECTORS.image);
        const region = this.sample.querySelector(SELECTORS.logo);
        if (!image) {
            region.replaceChildren();
        } else if (region.querySelector('img')?.src !== image.src) {
            const logo = document.createElement('img');
            logo.alt = '';
            logo.src = image.src;
            region.replaceChildren(logo);
        }
    }

    /**
     * Shows a message below the sample.
     *
     * @param {String} name Name of the string.
     */
    async say(name) {
        const pending = new Pending('local_kenda/studio:say');
        this.message = name;
        const text = await getString(name, 'local_kenda');
        if (this.message === name) {
            this.sample.querySelector(SELECTORS.contrast).textContent = text;
        }
        pending.resolve();
    }

    /**
     * Returns the logo that is in the form. Moodle shows an icon first, and the picture of a new file a moment later.
     *
     * @returns {Promise<HTMLImageElement|null>}
     */
    async getLogo() {
        const end = Date.now() + LOGO_WAIT;
        while (this.form.querySelector(SELECTORS.hasFiles) && !this.form.querySelector(SELECTORS.image) && Date.now() < end) {
            await new Promise((resolve) => setTimeout(resolve, 100));
        }
        return this.form.querySelector(SELECTORS.image);
    }

    /**
     * Uses the strongest colour of the logo as the brand colour.
     */
    async useLogoColour() {
        const pending = new Pending('local_kenda/studio:logo');
        const image = await this.getLogo();
        try {
            await image?.decode();
        } catch {
            // A broken picture has no colour, which is said below.
        }
        const colour = image ? findColour(image) : null;
        if (colour) {
            this.getField('primary').value = colour;
            this.change();
        } else {
            this.say('colournone');
        }
        pending.resolve();
    }

    /**
     * Adds the colour picker of the browser beside a field.
     *
     * @param {String} name Name of the field.
     */
    async addPicker(name) {
        const field = this.getField(name);
        const picker = document.createElement('input');
        picker.type = 'color';
        picker.className = 'form-control form-control-color local-kenda-picker d-inline-block ms-2';
        picker.addEventListener('input', () => {
            field.value = picker.value;
        });
        picker.addEventListener('change', () => {
            field.value = picker.value;
            this.change();
        });
        this.pickers[name] = picker;
        const label = document.querySelector(`label[for="${field.id}"]`);
        picker.setAttribute('aria-label', await getString('colourpick', 'local_kenda', label ? label.textContent.trim() : name));
        field.after(picker);
    }

    /**
     * Starts to follow the form.
     */
    async start() {
        await Promise.all(COLOURS.map((name) => this.addPicker(name)));
        FIELDS.map((name) => this.getField(name)).filter((field) => field).forEach((field) => {
            field.addEventListener('change', () => this.change());
        });
        this.sample.querySelector(SELECTORS.undo).addEventListener('click', () => this.undo());
        this.sample.querySelector(SELECTORS.fromLogo).addEventListener('click', () => this.useLogoColour());
        const files = this.form.querySelector('.filemanager');
        if (files) {
            new MutationObserver(() => this.showLogo()).observe(files, {childList: true, subtree: true, attributeFilter: ['src']});
        }
        this.show();
        this.sample.hidden = false;
    }
}

/**
 * Starts the module.
 */
export const init = async() => {
    const pending = new Pending('local_kenda/studio:init');
    const form = document.querySelector(SELECTORS.form);
    const sample = document.querySelector(SELECTORS.sample);
    if (form && sample) {
        await new LookForm(form, sample).start();
    }
    pending.resolve();
};
