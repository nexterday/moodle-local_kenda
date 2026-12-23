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

namespace local_kenda\form;

use local_kenda\local\logo_store;
use local_kenda\local\preset;
use theme_kenda\local\course_layout;
use theme_kenda\local\tokens;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for the look of the site or of a category.
 *
 * Custom data: presets, the presets to choose from, and iscategory.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class look_form extends \moodleform {
    /**
     * Adds the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $iscategory = $this->_customdata['iscategory'];

        $presets = $iscategory ? ['' => get_string('presetnone', 'local_kenda')] : [];
        foreach ($this->_customdata['presets'] as $preset) {
            // The name is safe HTML already, and options of a select are not escaped on output.
            $presets[$preset->get_shortname()] = $preset->get_name();
        }
        $mform->addElement('select', 'preset', get_string('preset', 'local_kenda'), $presets);

        foreach (['primary' => 'brandcolor', 'accent' => 'accentcolor'] as $name => $string) {
            $mform->addElement('text', $name, get_string($string, 'theme_kenda'), ['size' => 10, 'maxlength' => 30]);
            $mform->setType($name, PARAM_TEXT);
        }
        $mform->addElement('static', 'colourhelp', '', get_string('colourhelp', 'local_kenda'));

        $radius = ['' => get_string('radiusdefault', 'theme_kenda')];
        foreach (tokens::RADIUS_CHOICES as $pixels) {
            $radius[$pixels] = $pixels
                ? get_string('radiuspixels', 'theme_kenda', $pixels) : get_string('radiussquare', 'theme_kenda');
        }
        $mform->addElement('select', 'radius', get_string('radius', 'theme_kenda'), $radius);

        // Letters are in the stylesheet, which is the same for the whole site.
        if (!$iscategory) {
            $fonts = ['' => get_string('fontdefault', 'theme_kenda')];
            foreach (array_keys(tokens::FONTS) as $font) {
                $fonts[$font] = get_string("font_{$font}", 'theme_kenda');
            }
            $mform->addElement('select', 'font', get_string('font', 'theme_kenda'), $fonts);
        } else {
            $layouts = ['' => get_string('layoutpreset', 'local_kenda')] + course_layout::get_names();
            $mform->addElement('select', 'layout', get_string('courselayout', 'theme_kenda'), $layouts);
        }

        $mform->addElement('filemanager', 'logo', get_string('logo', 'local_kenda'), null, logo_store::OPTIONS);
        $mform->addElement('static', 'logohelp', '', get_string('logohelp', 'local_kenda'));

        $mform->addElement('hidden', 'hash', '');
        $mform->setType('hash', PARAM_ALPHANUM);
        if ($iscategory) {
            foreach (['primary', 'accent', 'colourhelp', 'radius', 'layout', 'logo', 'logohelp'] as $name) {
                $mform->hideIf($name, 'preset', 'eq', '');
            }
        }
        $this->add_action_buttons(false, get_string($iscategory ? 'savechanges' : 'savedraft', $iscategory ? '' : 'local_kenda'));
    }

    /**
     * Checks the colours.
     *
     * @param array $data The data.
     * @param array $files The files.
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach (['primary', 'accent'] as $name) {
            $colour = trim($data[$name] ?? '');
            // Values that are not a colour become the default.
            if ($colour !== '' && (new tokens($colour))->primary !== $colour) {
                $errors[$name] = get_string('errorcolour', 'local_kenda');
            }
        }
        if (logo_store::is_too_large((int) ($data['logo'] ?? 0))) {
            $errors['logo'] = get_string('errorlogosize', 'local_kenda', display_size(logo_store::MAX_BYTES));
        }
        return $errors;
    }

    /**
     * Fills in a look.
     *
     * @param array $data preset and the values of the look.
     * @param string $hash Hash of the draft.
     */
    public function set_look(array $data, string $hash = ''): void {
        unset($data['config']);
        $this->set_data(['logo' => logo_store::prepare($data['logo'] ?? ''), 'hash' => $hash] + $data);
    }

    /**
     * Returns the look as it was sent.
     *
     * @param string $logo The logo before the change.
     * @return array|null preset and the values of the look. Null if the form was not sent, or has mistakes.
     */
    public function get_look(string $logo): ?array {
        $data = $this->get_data();
        if (!$data) {
            return null;
        }
        $look = [];
        foreach (['preset', 'primary', 'accent', 'radius', 'font', 'layout'] as $name) {
            if (isset($data->$name)) {
                $look[$name] = trim((string) $data->$name);
            }
        }
        return $look + ['logo' => logo_store::save((int) $data->logo, $logo)];
    }

    /**
     * Returns the hash of the draft that the person has seen.
     *
     * @return string
     */
    public function get_hash(): string {
        return $this->get_data()->hash;
    }
}
