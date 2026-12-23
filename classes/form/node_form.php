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
use local_kenda\local\node;
use local_kenda\local\node_manager;
use local_kenda\local\preset_exception;
use local_kenda\local\preset_reader;
use local_kenda\local\preset_schema;
use local_kenda\local\visibility;
use theme_kenda\output\warning;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/cohort/lib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');

/**
 * Form for a link in the navigation.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class node_form extends \moodleform {
    /**
     * Adds the fields.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'label', get_string('nodelabel', 'local_kenda'), ['size' => 40, 'maxlength' => 255]);
        $mform->setType('label', PARAM_TEXT);
        $mform->addRule('label', null, 'required', null, 'client');

        $mform->addElement('text', 'url', get_string('nodeurl', 'local_kenda'), ['size' => 60, 'maxlength' => 1333]);
        $mform->setType('url', PARAM_RAW_TRIMMED);
        $mform->addRule('url', null, 'required', null, 'client');
        $mform->addHelpButton('url', 'nodeurl', 'local_kenda');

        $spaces = [];
        foreach (preset_schema::SPACES as $space) {
            $spaces[$space] = get_string("space_{$space}", 'theme_kenda');
        }
        $spaces[node::HEADER] = get_string('nodeheader', 'local_kenda');
        $mform->addElement('select', 'space', get_string('nodespace', 'local_kenda'), $spaces);
        $mform->addHelpButton('space', 'nodespace', 'local_kenda');

        $parents = array_map(fn(node $node) => $node->get_label(), (new node_manager())->get_parents());
        unset($parents[$this->_customdata['id'] ?? 0]);
        $parents = [0 => get_string('nodenoparent', 'local_kenda')] + $parents;
        $mform->addElement('select', 'parentid', get_string('nodeparent', 'local_kenda'), $parents);
        $mform->addHelpButton('parentid', 'nodeparent', 'local_kenda');
        $mform->hideIf('parentid', 'space', 'neq', node::HEADER);

        $mform->addElement('advcheckbox', 'newtab', '', get_string('nodenewtab', 'local_kenda'));

        $icons = array_map(fn(string $string) => get_string($string, 'local_kenda'), node::ICONS);
        $mform->addElement('select', 'icon', get_string('nodeicon', 'local_kenda'), $icons);

        $mform->addElement('header', 'visibilityheader', get_string('nodevisibility', 'local_kenda'));
        $mform->addElement('static', 'visibilityinfo', '', get_string('nodevisibility_desc', 'local_kenda'));
        $warning = warning::render(warning::WARNING, get_string('nodenotlocked', 'local_kenda'), 'hidden');
        $mform->addElement('static', 'visibilitywarning', '', $warning);

        $roles = role_get_names(context_system::instance(), ROLENAME_ALIAS, true);
        $mform->addElement('autocomplete', 'roles', get_string('noderoles', 'local_kenda'), $roles, [
            'multiple' => true,
            'noselectionstring' => get_string('everybody', 'local_kenda'),
        ]);
        $mform->addElement('cohort', 'cohorts', get_string('nodecohorts', 'local_kenda'), [
            'multiple' => true,
            'includes' => 'all',
            'noselectionstring' => get_string('everybody', 'local_kenda'),
        ]);

        $mform->addElement('select', 'field', get_string('nodefield', 'local_kenda'), $this->get_fields());
        $mform->addElement('text', 'value', get_string('nodevalue', 'local_kenda'), ['size' => 40]);
        $mform->setType('value', PARAM_TEXT);
        $mform->hideIf('value', 'field', 'eq', '');

        $this->add_action_buttons();
    }

    /**
     * Checks the data.
     *
     * @param array $data The data.
     * @param array $files The files.
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        try {
            (new preset_reader())->url($data['url'] ?? '', get_string('nodeurl', 'local_kenda'));
        } catch (preset_exception $e) {
            $errors['url'] = $e->getMessage();
        }
        if (trim((string) ($data['label'] ?? '')) === '') {
            $errors['label'] = get_string('required');
        }
        if (($data['field'] ?? '') !== '' && trim((string) ($data['value'] ?? '')) === '') {
            $errors['value'] = get_string('required');
        }
        return $errors;
    }

    /**
     * Fills in a link.
     *
     * @param node $node The link.
     */
    public function set_node(node $node): void {
        $this->set_data([
            'id' => $node->id,
            'label' => $node->label,
            'url' => $node->url,
            'space' => $node->space,
            'icon' => $node->icon,
            'parentid' => $node->parentid,
            'newtab' => (int) $node->newtab,
            'roles' => $node->visibility?->roles ?? [],
            'cohorts' => $node->visibility?->cohorts ?? [],
            'field' => $node->visibility?->field ?? '',
            'value' => $node->visibility?->value ?? '',
        ]);
    }

    /**
     * Returns the link as it was sent.
     *
     * @param node|null $old The link before the change.
     * @return node|null Null if the form was not sent, or has mistakes.
     */
    public function get_node(?node $old = null): ?node {
        $data = $this->get_data();
        if (!$data) {
            return null;
        }

        $cohorts = array_map('intval', $data->cohorts ?? []);
        // The form cannot show cohorts that the person may not see. Without them, more people would see the link.
        array_push($cohorts, ...$this->get_hidden_cohorts($old));
        $visibility = new visibility(
            array_map('intval', $data->roles ?? []),
            array_values(array_unique($cohorts)),
            $data->field,
            $data->field === '' ? '' : trim($data->value),
        );
        return new node(
            (int) $data->id,
            $data->space,
            trim($data->label),
            $data->url,
            $data->icon,
            $visibility,
            parentid: (int) ($data->parentid ?? 0),
            newtab: !empty($data->newtab),
        );
    }

    /**
     * Returns the cohorts of a link that the person may not see.
     *
     * @param node|null $node The link.
     * @return int[]
     */
    private function get_hidden_cohorts(?node $node): array {
        global $DB;

        $ids = $node?->visibility?->cohorts ?? [];
        if (!$ids) {
            return [];
        }
        $context = context_system::instance();
        $visible = array_filter(
            $DB->get_records_list('cohort', 'id', $ids),
            fn(\stdClass $cohort) => cohort_can_view_cohort($cohort, $context),
        );
        return array_values(array_diff($ids, array_map('intval', array_keys($visible))));
    }

    /**
     * Returns the profile fields to choose from.
     *
     * @return string[]
     */
    private function get_fields(): array {
        $fields = ['' => get_string('everybody', 'local_kenda')];
        foreach (visibility::USER_FIELDS as $field) {
            $fields[$field] = get_string($field);
        }
        foreach (profile_get_custom_fields() as $field) {
            $fields[$field->shortname] = format_string($field->name, true, ['context' => context_system::instance()]);
        }
        return $fields;
    }
}
