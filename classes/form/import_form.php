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

use context_system;
use local_kenda\local\preset_exception;
use local_kenda\local\preset_manager;
use local_kenda\local\preset_schema;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to import a preset.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_form extends \moodleform {
    /** @var int Largest size of a preset file in bytes. */
    private const MAX_BYTES = 100 * 1024;

    /**
     * Adds the fields.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('filepicker', 'presetfile', get_string('importfile', 'local_kenda'), null, [
            'accepted_types' => ['.json'],
            'maxbytes' => self::MAX_BYTES,
        ]);
        $mform->addRule('presetfile', null, 'required', null, 'client');
        $mform->addElement('advcheckbox', 'replace', '', get_string('importreplace', 'local_kenda'));

        $this->add_action_buttons(false, get_string('importpreset', 'local_kenda'));
    }

    /**
     * Checks the content of the file, so that the message appears next to it.
     *
     * @param array $data The data.
     * @param array $files The files.
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        // The method get_file_content() would start the validation again.
        $files = $this->get_draft_files('presetfile');
        if (!$files) {
            return $errors + ['presetfile' => get_string('required')];
        }

        try {
            $config = (new preset_schema())->parse(reset($files)->get_content());
            $current = (new preset_manager())->get_site_preset();
            if (
                !empty($data['replace']) && !$current->builtin && $current->get_shortname() === $config['shortname']
                    && !has_capability('local/kenda:publish', context_system::instance())
            ) {
                // The site would look different at once.
                $errors['replace'] = get_string('errorreplacesite', 'local_kenda');
            }
        } catch (preset_exception $e) {
            $errors['presetfile'] = s($e->getMessage());
        }
        return $errors;
    }
}
