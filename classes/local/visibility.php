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

namespace local_kenda\local;

/**
 * Who sees a link in the navigation.
 *
 * Every condition that is set has to be met. In a list of roles or cohorts, one match is enough. A link that is hidden is
 * only left out of the navigation; the page it leads to decides who may open it.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class visibility {
    /** @var string[] Fields of the user record that can be used next to the custom profile fields. */
    public const USER_FIELDS = ['institution', 'department'];

    /**
     * Creates the conditions.
     *
     * @param int[] $roles Ids of roles, empty for everybody.
     * @param int[] $cohorts Ids of cohorts, empty for everybody.
     * @param string $field Short name of a profile field, empty for everybody.
     * @param string $value The value that the field must have.
     */
    public function __construct(
        /** @var int[] Ids of roles. */
        public readonly array $roles = [],
        /** @var int[] Ids of cohorts. */
        public readonly array $cohorts = [],
        /** @var string Short name of a profile field. */
        public readonly string $field = '',
        /** @var string The value that the field must have. */
        public readonly string $value = '',
    ) {
    }

    /**
     * Reads the conditions from the database.
     *
     * @param string|null $json The stored text.
     * @return self|null Null if it cannot be read. The link must stay hidden then.
     */
    public static function from_json(?string $json): ?self {
        if ($json === null || $json === '') {
            return new self();
        }
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return null;
        }
        return new self(
            array_map('intval', (array) ($data['roles'] ?? [])),
            array_map('intval', (array) ($data['cohorts'] ?? [])),
            (string) ($data['field'] ?? ''),
            (string) ($data['value'] ?? ''),
        );
    }

    /**
     * Returns the conditions for the database.
     *
     * @return string|null Null if there are none.
     */
    public function to_json(): ?string {
        $data = array_filter([
            'roles' => array_values($this->roles),
            'cohorts' => array_values($this->cohorts),
            'field' => $this->field,
        ]);
        if ($this->field !== '') {
            $data['value'] = $this->value;
        }
        return $data ? json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null;
    }

    /**
     * Tells whether everybody sees the link.
     *
     * @return bool
     */
    public function is_for_everybody(): bool {
        return !$this->roles && !$this->cohorts && $this->field === '';
    }

    /**
     * Tells whether a person meets the conditions.
     *
     * @param user_facts $facts What is known about the person.
     * @return bool
     */
    public function is_met(user_facts $facts): bool {
        if ($this->roles && !array_intersect($this->roles, $facts->get_roles())) {
            return false;
        }
        if ($this->cohorts && !array_intersect($this->cohorts, $facts->get_cohorts())) {
            return false;
        }
        return $this->field === '' || $this->normalise($facts->get_field($this->field)) === $this->normalise($this->value);
    }

    /**
     * Prepares a value for the comparison. Capital letters and spaces around it do not matter.
     *
     * @param string $value The value.
     * @return string
     */
    private function normalise(string $value): string {
        return \core_text::strtolower(trim($value));
    }
}
