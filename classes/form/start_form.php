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

use local_kenda\local\decks;
use local_kenda\local\start_rules;
use theme_kenda\output\warning;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for the start pages.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class start_form extends \moodleform {
    /**
     * Adds the fields.
     */
    protected function definition() {
        $mform = $this->_form;

        foreach (decks::READY as $space => $cards) {
            $mform->addElement('header', "header_{$space}", get_string("space_{$space}", 'theme_kenda'));
            $mform->setExpanded("header_{$space}");
            $mform->addElement('select', "own_{$space}", get_string('cards', 'local_kenda'), [
                get_string('cardspreset', 'local_kenda'),
                get_string('cardsown', 'local_kenda'),
            ]);
            if ($space === 'teaching') {
                $text = get_string('telemetryroles', 'local_kenda', self::get_roles());
                $mform->addElement('static', 'telemetry', '', warning::render(warning::WARNING, $text, 'telemetry'));
            }
            $choices = ['' => get_string('none')];
            foreach ($cards as $card) {
                $choices[$card] = get_string("card_{$card}", 'local_kenda');
            }
            foreach (array_keys($cards) as $index) {
                $label = get_string('cardposition', 'local_kenda', $index + 1);
                $mform->addElement('select', "{$space}_{$index}", $label, $choices);
                $mform->hideIf("{$space}_{$index}", "own_{$space}", 'eq', 0);
            }
        }

        $mform->addElement('header', 'header_numbers', get_string('numbers', 'local_kenda'));
        $mform->setExpanded('header_numbers');
        foreach (start_rules::NUMBERS as $name => $numbers) {
            sort($numbers);
            $label = get_string("number_{$name}", 'local_kenda');
            $mform->addElement('select', $name, $label, array_combine($numbers, $numbers));
        }

        $mform->addElement('hidden', 'hash', '');
        $mform->setType('hash', PARAM_ALPHANUM);
        $this->add_action_buttons(false, get_string('savedraft', 'local_kenda'));
    }

    /**
     * Returns the names of the roles that may see how others are doing.
     *
     * @return string As HTML.
     */
    private static function get_roles(): string {
        $context = \context_system::instance();
        $roles = get_roles_with_capability('local/kenda:viewtelemetry', CAP_ALLOW, $context);
        $names = array_intersect_key(role_get_names($context, ROLENAME_ALIAS, true), $roles);
        return $names ? implode(', ', $names) : get_string('none');
    }

    /**
     * Fills in the rules.
     *
     * @param start_rules $rules The rules.
     * @param string $hash Hash of the draft.
     */
    public function set_rules(start_rules $rules, string $hash): void {
        $data = ['hash' => $hash] + $rules->numbers;
        foreach (array_keys(decks::READY) as $space) {
            $data["own_{$space}"] = (int) isset($rules->cards[$space]);
            // Those who start to choose begin with what the site shows.
            $cards = array_values(array_intersect($rules->cards[$space] ?? decks::get_preset_cards($space), decks::READY[$space]));
            foreach ($cards as $index => $card) {
                $data["{$space}_{$index}"] = $card;
            }
        }
        $this->set_data($data);
    }

    /**
     * Returns the rules as they were sent.
     *
     * @return start_rules|null Null if the form was not sent.
     */
    public function get_rules(): ?start_rules {
        $data = (array) $this->get_data();
        if (!$data) {
            return null;
        }
        $cards = [];
        foreach (decks::READY as $space => $choices) {
            if ($data["own_{$space}"]) {
                $chosen = array_map(fn(int $index) => $data["{$space}_{$index}"] ?? '', array_keys($choices));
                $cards[$space] = array_values(array_unique(array_filter($chosen)));
            }
        }
        return new start_rules($cards, $data);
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
