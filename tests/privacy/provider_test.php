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

namespace local_kenda\privacy;

use context_system;
use context_user;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;

/**
 * Tests for the privacy provider.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var stdClass A person with a pin and a saved version. */
    private stdClass $first;

    /** @var stdClass Another one. */
    private stdClass $second;

    #[\Override]
    protected function setUp(): void {
        global $DB;

        parent::setUp();
        $this->resetAfterTest();
        $this->first = $this->getDataGenerator()->create_user();
        $this->second = $this->getDataGenerator()->create_user();
        foreach ([$this->first, $this->second] as $user) {
            $DB->insert_record('local_kenda_user_pins', [
                'userid' => $user->id,
                'itemtype' => 'snooze',
                'title' => "Page of {$user->id}",
                'url' => '/my/',
                'snoozeuntil' => 1800000000,
            ]);
            $DB->insert_record('local_kenda_drafts', [
                'userid' => $user->id,
                'label' => "Version of {$user->id}",
                'snapshotjson' => '{}',
                'timecreated' => 1700000000,
            ]);
        }
    }

    /**
     * Every column with personal data is described.
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('local_kenda'))->get_collection();

        $this->assertCount(2, $items);
        foreach ($items as $item) {
            foreach ([$item->get_summary(), ...array_values($item->get_privacy_fields())] as $identifier) {
                $this->assertTrue(get_string_manager()->string_exists($identifier, 'local_kenda'), $identifier);
            }
        }
    }

    /**
     * Pins are in the context of the person, saved versions in the one of the site.
     */
    public function test_contexts(): void {
        $expected = [context_user::instance($this->first->id)->id, context_system::instance()->id];
        $this->assertEqualsCanonicalizing($expected, provider::get_contexts_for_userid((int) $this->first->id)->get_contextids());
        $this->assertCount(0, provider::get_contexts_for_userid((int) get_admin()->id));

        $userlist = new userlist(context_user::instance($this->first->id), 'local_kenda');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->first->id], $userlist->get_userids());

        $userlist = new userlist(context_system::instance(), 'local_kenda');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$this->first->id, $this->second->id], $userlist->get_userids());
    }

    /**
     * The export has the data of one person only.
     */
    public function test_export(): void {
        $user = $this->first;
        $contextids = [
            context_user::instance($user->id)->id,
            context_user::instance($this->second->id)->id,
            context_system::instance()->id,
        ];
        provider::export_user_data(new approved_contextlist($user, 'local_kenda', $contextids));

        $name = get_string('pluginname', 'local_kenda');
        $data = writer::with_context(context_user::instance($user->id))
            ->get_data([$name, get_string('privacy:path:pins', 'local_kenda')]);
        $this->assertCount(1, $data->pins);
        $this->assertSame("Page of {$user->id}", $data->pins[0]->title);
        $this->assertNotEmpty($data->pins[0]->snoozeuntil);

        $data = writer::with_context(context_system::instance())
            ->get_data([$name, get_string('privacy:path:drafts', 'local_kenda')]);
        $this->assertCount(1, $data->drafts);
        $this->assertSame("Version of {$user->id}", $data->drafts[0]->label);
        $this->assertFalse(writer::with_context(context_user::instance($this->second->id))->has_any_data());
    }

    /**
     * Pins are deleted, saved versions stay without the name.
     */
    public function test_delete_for_user(): void {
        global $DB;

        $contextids = [context_user::instance($this->first->id)->id, context_system::instance()->id];
        provider::delete_data_for_user(new approved_contextlist($this->first, 'local_kenda', $contextids));

        $this->assertEquals([$this->second->id], $DB->get_fieldset('local_kenda_user_pins', 'userid'));
        $this->assertEqualsCanonicalizing([0, $this->second->id], $DB->get_fieldset('local_kenda_drafts', 'userid'));
    }

    /**
     * Several people can be deleted at once.
     */
    public function test_delete_for_users(): void {
        global $DB;

        foreach ([context_user::instance($this->first->id), context_system::instance()] as $context) {
            provider::delete_data_for_users(new approved_userlist($context, 'local_kenda', [$this->first->id]));
        }

        $this->assertEquals([$this->second->id], $DB->get_fieldset('local_kenda_user_pins', 'userid'));
        $this->assertEqualsCanonicalizing([0, $this->second->id], $DB->get_fieldset('local_kenda_drafts', 'userid'));
    }

    /**
     * A whole context can be cleaned.
     */
    public function test_delete_for_context(): void {
        global $DB;

        provider::delete_data_for_all_users_in_context(context_user::instance($this->first->id));
        $this->assertEquals([$this->second->id], $DB->get_fieldset('local_kenda_user_pins', 'userid'));

        provider::delete_data_for_all_users_in_context(context_system::instance());
        $this->assertEquals([0, 0], $DB->get_fieldset('local_kenda_drafts', 'userid'));
    }
}
