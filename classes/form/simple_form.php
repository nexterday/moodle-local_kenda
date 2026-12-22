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
use core_course_category;
use local_kenda\local\simple_rules;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/cohort/lib.php');

/**
 * Form to choose where people get Simple view.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class simple_form extends \moodleform {
    /**
     * Adds the fields.
     */
    protected function definition() {
        $mform = $this->_form;

        $categories = core_course_category::make_categories_list();
        $mform->addElement('autocomplete', 'categories', get_string('simplecategories', 'local_kenda'), $categories, [
            'multiple' => true,
            'noselectionstring' => get_string('none'),
        ]);
        $mform->addHelpButton('categories', 'simplecategories', 'local_kenda');
        $mform->addElement('cohort', 'cohorts', get_string('simplecohorts', 'local_kenda'), [
            'multiple' => true,
            'includes' => 'all',
            'noselectionstring' => get_string('none'),
        ]);
        $mform->addHelpButton('cohorts', 'simplecohorts', 'local_kenda');

        $this->add_action_buttons(false);
    }

    /**
     * Fills in the rules.
     *
     * @param simple_rules $rules The rules.
     */
    public function set_rules(simple_rules $rules): void {
        $this->set_data(['categories' => $rules->categories, 'cohorts' => $rules->cohorts]);
    }

    /**
     * Returns the rules as they were sent.
     *
     * Categories and cohorts that the person may not see are not in the form, so they stay as they are.
     *
     * @param simple_rules $old The rules before the change.
     * @return simple_rules|null Null if the form was not sent.
     */
    public function get_rules(simple_rules $old): ?simple_rules {
        $data = $this->get_data();
        if (!$data) {
            return null;
        }
        return new simple_rules(
            self::merge($data->categories ?? [], $this->get_hidden_categories($old->categories)),
            self::merge($data->cohorts ?? [], $this->get_hidden_cohorts($old->cohorts)),
        );
    }

    /**
     * Joins two lists of ids.
     *
     * @param array $chosen Ids from the form.
     * @param int[] $hidden Ids that the form did not show.
     * @return int[]
     */
    private static function merge(array $chosen, array $hidden): array {
        return array_values(array_unique([...array_map('intval', $chosen), ...$hidden]));
    }

    /**
     * Returns the categories that exist and that the person may not see.
     *
     * @param int[] $ids Ids of categories.
     * @return int[]
     */
    private function get_hidden_categories(array $ids): array {
        global $DB;

        $hidden = array_diff($ids, array_keys(core_course_category::make_categories_list()));
        return array_map('intval', array_keys($DB->get_records_list('course_categories', 'id', $hidden, '', 'id')));
    }

    /**
     * Returns the cohorts that exist and that the person may not see.
     *
     * @param int[] $ids Ids of cohorts.
     * @return int[]
     */
    private function get_hidden_cohorts(array $ids): array {
        global $DB;

        $context = context_system::instance();
        $hidden = array_filter(
            $DB->get_records_list('cohort', 'id', $ids),
            fn(\stdClass $cohort) => !cohort_can_view_cohort($cohort, $context),
        );
        return array_map('intval', array_keys($hidden));
    }
}
