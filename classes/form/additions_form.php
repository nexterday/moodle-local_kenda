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

use local_kenda\local\studio\additions_section;
use theme_kenda\local\course_layout;
use theme_kenda\local\studios;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for what Kenda adds to Moodle.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class additions_form extends \moodleform {
    /**
     * Adds the fields.
     */
    protected function definition() {
        global $DB;

        $mform = $this->_form;
        foreach (array_keys(additions_section::SWITCHES) as $name) {
            $this->add_switch($name, get_string($name, 'theme_kenda'), get_string("{$name}_desc", 'theme_kenda'));
        }
        $this->add_switch(
            additions_section::ADMINTOOLS,
            get_string('admintools', 'local_kenda'),
            get_string('admintools_desc', 'local_kenda'),
        );
        $layouts = ['' => get_string('courselayoutdefault', 'theme_kenda')] + course_layout::get_names();
        $mform->addElement('select', 'courselayout', get_string('courselayout', 'theme_kenda'), $layouts);

        $mform->addElement('header', 'header_studios', get_string('studios', 'theme_kenda'));
        $mform->setExpanded('header_studios');
        foreach (studios::ALL as $studio) {
            [$name, $description] = array_pad(explode(':', get_string("studio_{$studio}", 'theme_kenda'), 2), 2, '');
            $this->add_switch("studio_{$studio}", $name, ucfirst(trim($description)));
        }

        $mform->addElement('header', 'header_stage', get_string('stage', 'theme_kenda'));
        $mform->setExpanded('header_stage');
        $modules = [];
        foreach ($DB->get_fieldset_select('modules', 'name', 'visible = 1') as $module) {
            $modules[$module] = get_string('modulename', $module);
        }
        \core_collator::asort($modules);
        $mform->addElement('autocomplete', 'modules', get_string('stagewithout', 'local_kenda'), $modules, [
            'multiple' => true,
            'noselectionstring' => get_string('none'),
        ]);

        $mform->addElement('hidden', 'hash', '');
        $mform->setType('hash', PARAM_ALPHANUM);
        $this->add_action_buttons(false, get_string('savedraft', 'local_kenda'));
    }

    /**
     * Fills in the values.
     *
     * @param array $data The values as in additions_section.
     * @param string $hash Hash of the draft.
     */
    public function set_additions(array $data, string $hash): void {
        $enabled = explode(',', $data['studios']);
        foreach (studios::ALL as $studio) {
            $data["studio_{$studio}"] = (int) in_array($studio, $enabled, true);
        }
        $data['modules'] = array_keys((array) json_decode($data['stagemodes'], true));
        $this->set_data(['hash' => $hash] + $data);
    }

    /**
     * Returns the values as they were sent.
     *
     * @param array $old The values before the change.
     * @return string[]|null As in additions_section. Null if the form was not sent.
     */
    public function get_additions(array $old): ?array {
        global $DB;

        $data = $this->get_data();
        if (!$data) {
            return null;
        }
        $values = ['courselayout' => $data->courselayout];
        foreach ([...array_keys(additions_section::SWITCHES), additions_section::ADMINTOOLS] as $name) {
            $values[$name] = $data->$name ? '1' : '0';
        }
        $values['studios'] = implode(',', array_filter(studios::ALL, fn(string $studio) => $data->{"studio_{$studio}"}));

        // Activities that are switched off on the site are not in the form, so they stay as they are.
        $visible = $DB->get_fieldset_select('modules', 'name', 'visible = 1');
        $hidden = array_diff(array_keys((array) json_decode($old['stagemodes'], true)), $visible);
        $values['stagemodes'] = additions_section::encode_modes([...($data->modules ?? []), ...$hidden]);
        return $values;
    }

    /**
     * Returns the hash of the draft that the person has seen.
     *
     * @return string
     */
    public function get_hash(): string {
        return $this->get_data()->hash;
    }

    /**
     * Adds a switch with its description.
     *
     * @param string $name Name of the field.
     * @param string $label The label.
     * @param string $description The description.
     */
    private function add_switch(string $name, string $label, string $description): void {
        $this->_form->addElement('advcheckbox', $name, $label, $description);
    }
}
