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

use core_course_category;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to choose a preset for a category.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class category_form extends \moodleform {
    /**
     * Adds the fields.
     */
    protected function definition() {
        $mform = $this->_form;

        $categories = ['' => ''] + core_course_category::make_categories_list('local/kenda:managepresets');
        $mform->addElement('autocomplete', 'categoryid', get_string('category', 'local_kenda'), $categories, [
            'noselectionstring' => get_string('choosecategory', 'local_kenda'),
        ]);
        $mform->addRule('categoryid', null, 'required', null, 'client');

        $presets = [];
        foreach ($this->_customdata['presets'] as $preset) {
            // Options of a select are escaped on output.
            $presets[$preset->id] = html_entity_decode($preset->get_name(), ENT_QUOTES, 'UTF-8');
        }
        $mform->addElement('select', 'presetid', get_string('preset', 'local_kenda'), $presets);

        $this->add_action_buttons(false, get_string('applytocategory', 'local_kenda'));
    }

    /**
     * Checks that a category was chosen.
     *
     * @param array $data The data.
     * @param array $files The files.
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['categoryid'])) {
            $errors['categoryid'] = get_string('choosecategory', 'local_kenda');
        }
        return $errors;
    }
}
