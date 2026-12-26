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

use local_kenda\output\inbox_page;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;

/**
 * Tests for the inbox.
 *
 * @package    local_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(inbox::class)]
#[CoversClass(inbox_item::class)]
#[CoversClass(snooze_manager::class)]
#[CoversClass(inbox_page::class)]
final class inbox_test extends \advanced_testcase {
    /** @var int Time in the tests: Wednesday, 13 January 2027, 10:00 in Perth. */
    private const NOW = 1799805600;

    /** @var \frozen_clock The clock. */
    private \frozen_clock $clock;

    /** @var stdClass A course. */
    private stdClass $course;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // On PostgreSQL, a test runs in a transaction, and Moodle holds messages back until it ends.
        $this->preventResetByRollback();
        $this->clock = $this->mock_clock_with_frozen(self::NOW);
        $this->course = $this->getDataGenerator()->create_course(['fullname' => 'Cells & more']);
    }

    /**
     * Creates an assignment.
     *
     * @param string $name Its name.
     * @param int $due When it is due, in seconds from now.
     * @return stdClass
     */
    private function create_assignment(string $name, int $due): stdClass {
        return $this->getDataGenerator()->create_module('assign', [
            'course' => $this->course->id,
            'name' => $name,
            'duedate' => self::NOW + $due,
            'assignsubmission_onlinetext_enabled' => 1,
        ]);
    }

    /**
     * Sends a notification.
     *
     * @param stdClass $user Who gets it.
     * @param string $subject The subject.
     */
    private function notify(stdClass $user, string $subject): void {
        $message = new \core\message\message();
        $message->component = 'moodle';
        $message->name = 'instantmessage';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $subject;
        $message->fullmessage = 'Text';
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '';
        $message->smallmessage = 'Text';
        $message->notification = 1;
        set_user_preference('message_provider_moodle_instantmessage_enabled', 'popup', $user);
        message_send($message);
    }

    /**
     * Returns the data of the page.
     *
     * @param inbox|null $inbox The inbox.
     * @param bool $canchange Whether the person may change something.
     * @return array The data, with the items by the name of the section.
     */
    private function export(?inbox $inbox = null, bool $canchange = true): array {
        global $PAGE;

        $data = (new inbox_page($inbox ?? new inbox(), $canchange))->export_for_template($PAGE->get_renderer('core'));
        $data['sections'] = array_column($data['sections'], 'items', 'name');
        return $data;
    }

    /**
     * Dates are sorted into what is overdue, soon and later, and unread notifications have a part of their own.
     */
    public function test_sections(): void {
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->create_assignment('Old', -DAYSECS);
        $this->create_assignment('Very old', -30 * DAYSECS);
        $this->create_assignment('Soon', 2 * DAYSECS);
        $this->create_assignment('Later', 10 * DAYSECS);
        $this->create_assignment('Far away', 60 * DAYSECS);
        $this->setAdminUser();
        $this->notify($student, 'News <b>& more</b>');
        $this->notify($student, 'Site A &amp; B, x &lt; 5');

        $this->setUser($student);
        $data = $this->export();
        $this->assertFalse($data['nothing']);
        $this->assertSame(['overdue', 'soon', 'later', 'news'], array_keys($data['sections']));
        $this->assertStringContainsString('Old', $data['sections']['overdue'][0]['title']);
        $this->assertCount(1, $data['sections']['overdue']);
        $this->assertStringContainsString('Soon', $data['sections']['soon'][0]['title']);
        $this->assertStringContainsString('Cells &amp; more', $data['sections']['soon'][0]['detail']);
        $this->assertStringContainsString('Later', $data['sections']['later'][0]['title']);
        // Moodle stores some subjects with entities.
        $this->assertEqualsCanonicalizing(
            ['News &amp; more', 'Site A &amp; B, x &lt; 5'],
            array_column($data['sections']['news'], 'title'),
        );
        $this->assertSame([false, true], [$data['sections']['soon'][0]['candone'], $data['sections']['news'][0]['candone']]);

        $this->setUser($this->getDataGenerator()->create_user());
        $data = $this->export();
        $this->assertTrue($data['nothing']);
        $this->assertSame([], $data['sections']);
    }

    /**
     * People see the dates of what they do in each course: here they learn, there they grade.
     */
    public function test_two_roles(): void {
        $generator = $this->getDataGenerator();
        $taught = $generator->create_course(['fullname' => 'Taught']);
        $user = $generator->create_and_enrol($this->course, 'student');
        $generator->enrol_user($user->id, $taught->id, 'editingteacher');
        $this->create_assignment('Learn', DAYSECS);
        $assignment = $generator->create_module('assign', [
            'course' => $taught->id,
            'name' => 'Grade',
            'gradingduedate' => self::NOW + 2 * DAYSECS,
            'assignsubmission_onlinetext_enabled' => 1,
            'submissiondrafts' => 0,
        ]);
        $student = $generator->create_and_enrol($taught, 'student');
        $generator->get_plugin_generator('mod_assign')->create_submission([
            'userid' => $student->id,
            'cmid' => $assignment->cmid,
            'onlinetext' => 'Text',
        ]);

        $this->setUser($user);
        $titles = implode(' ', array_column($this->export()['sections']['soon'], 'title'));
        $this->assertStringContainsString('Learn', $titles);
        $this->assertStringContainsString('Grade', $titles);
    }

    /**
     * Until when something is put off, and when it comes back.
     *
     * @return array
     */
    public static function snooze_provider(): array {
        // The day starts at 00:00 in Perth, 10 hours before the time of the tests.
        $midnight = self::NOW - 10 * HOURSECS;
        return [
            'hours' => ['hours', 10 * DAYSECS, self::NOW + 3 * HOURSECS],
            'tomorrow' => ['tomorrow', 10 * DAYSECS, $midnight + DAYSECS + 8 * HOURSECS],
            'week' => ['week', 10 * DAYSECS, $midnight + 7 * DAYSECS + 8 * HOURSECS],
            'not beyond the day before it is due' => ['week', 3 * DAYSECS, self::NOW + 2 * DAYSECS],
            'not beyond the time when it is due' => ['tomorrow', 5 * HOURSECS, self::NOW + 5 * HOURSECS],
            'overdue' => ['hours', -DAYSECS, self::NOW + 3 * HOURSECS],
        ];
    }

    /**
     * Something that was put off comes back in time.
     *
     * @param string $choice How long it is put off.
     * @param int $due When it is due, in seconds from now.
     * @param int $expected When it comes back.
     */
    #[DataProvider('snooze_provider')]
    public function test_snooze(string $choice, int $due, int $expected): void {
        global $DB;

        $this->create_assignment('Draw', $due);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student', ['timezone' => 'Australia/Perth']));
        $inbox = new inbox();
        $key = array_key_first($inbox->get_items());
        $this->assertSame($expected, $inbox->snooze($key, $choice));
        $this->assertStringEndsWith("#{$key}", $DB->get_field('local_kenda_user_pins', 'url', ['itemtype' => 'snooze']));

        $data = $this->export($inbox);
        $this->assertTrue($data['nothing']);
        $this->assertSame(['snoozed'], array_keys($data['sections']));
        $this->assertTrue($data['sections']['snoozed'][0]['canwake']);

        $this->clock->set_to($expected - 1);
        $this->assertSame(['snoozed'], array_keys($this->export()['sections']));
        $this->clock->set_to($expected);
        $this->assertNotContains('snoozed', array_keys($this->export()['sections']));
    }

    /**
     * The buttons of the page work, and pins are not touched by them.
     */
    public function test_actions(): void {
        global $DB, $USER;

        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->create_assignment('Draw', 5 * DAYSECS);
        $this->setAdminUser();
        $this->notify($student, 'News');
        $this->setUser($student);
        (new pin_manager())->toggle((int) $USER->id, '/my/', 'Start');

        $inbox = new inbox();
        $page = new inbox_page($inbox, true);
        [$date, $news] = array_keys($inbox->get_items());
        $this->assertStringContainsString('Comes back', $page->run_action('hours', $date));
        $page->run_action('tomorrow', $date);
        $this->assertSame(1, $DB->count_records('local_kenda_user_pins', ['itemtype' => 'snooze']));
        $page->run_action('wake', $date);
        $this->assertSame(0, $DB->count_records('local_kenda_user_pins', ['itemtype' => 'snooze']));

        $page->run_action('done', $news);
        $this->assertSame([$date], array_keys($inbox->get_items()));
        $this->assertNotNull($DB->get_field('notifications', 'timeread', ['useridto' => $student->id]));
        $this->assertSame(['/my/' => 'Start'], (new pin_manager())->get((int) $USER->id));

        foreach ([['done', $date], ['other', $date], ['hours', $news]] as [$action, $key]) {
            try {
                $page->run_action($action, $key);
                $this->fail("{$action} {$key}");
            } catch (\moodle_exception $e) {
                $this->assertContains($e->errorcode, ['invalidaction', 'errorinboxgone']);
            }
        }
    }

    /**
     * Nobody can change the inbox of somebody else.
     */
    public function test_other_people(): void {
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        $this->notify($first, 'News');
        $this->setUser($first);
        $key = array_key_first((new inbox())->get_items());

        $this->setUser($second);
        $this->assertSame([], (new inbox())->get_items());
        $this->expectExceptionMessage(get_string('errorinboxgone', 'local_kenda'));
        (new inbox())->finish($key);
    }

    /**
     * Without the permission, the inbox can be read but not changed.
     */
    public function test_permission(): void {
        global $DB;

        $this->create_assignment('Draw', DAYSECS);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $role = $DB->get_field('role', 'id', ['shortname' => 'user'], MUST_EXIST);
        assign_capability('local/kenda:managepins', CAP_PROHIBIT, $role, \context_system::instance(), true);

        $inbox = new inbox();
        $data = $this->export($inbox, false);
        $this->assertFalse($data['sections']['soon'][0]['cansnooze']);
        $this->assertSame([], $data['pins']);
        $this->expectException(\required_capability_exception::class);
        (new inbox_page($inbox, false))->run_action('hours', array_key_first($inbox->get_items()));
    }

    /**
     * There is a limit, and what came back does not count.
     */
    public function test_limit(): void {
        $manager = new snooze_manager();
        $create = fn(int $id) => new inbox_item(inbox_item::NEWS, $id, 'News', '', new moodle_url('https://example.com/'), 0);
        for ($i = 1; $i <= snooze_manager::LIMIT; $i++) {
            $manager->snooze(5, $create($i), self::NOW + 10, self::NOW);
        }
        $this->assertCount(snooze_manager::LIMIT, $manager->get(5, self::NOW));
        $this->assertSame([], $manager->get(6, self::NOW));
        $manager->snooze(5, $create(200), self::NOW + 100, self::NOW + 10);
        $this->assertSame(['news200' => self::NOW + 100], $manager->get(5, self::NOW));

        for ($i = 1; $i < snooze_manager::LIMIT; $i++) {
            $manager->snooze(5, $create($i), self::NOW + 100, self::NOW + 10);
        }
        $this->expectException(\moodle_exception::class);
        $manager->snooze(5, $create(300), self::NOW + 100, self::NOW + 10);
    }

    /**
     * Pinned pages can be sorted and removed, also when the page itself is gone.
     */
    public function test_pins(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $manager = new pin_manager();
        foreach (['/a.php', '/b.php', '/c.php'] as $url) {
            $manager->toggle((int) $user->id, $url, "Page {$url}");
        }
        $page = new inbox_page(new inbox(), true);

        $this->assertSame([false, true, true], array_column($this->export()['pins'], 'canup'));
        $this->assertSame([true, true, false], array_column($this->export()['pins'], 'candown'));
        $page->run_pin_action('up', '/c.php');
        $page->run_pin_action('down', '/a.php');
        $page->run_pin_action('up', '/c.php');
        $page->run_pin_action('up', '/c.php');
        $page->run_pin_action('up', '/gone.php');
        $this->assertSame(['/c.php', '/a.php', '/b.php'], array_keys($manager->get((int) $user->id)));
        $page->run_pin_action('remove', '/a.php');
        $this->assertSame(['/c.php', '/b.php'], array_column($this->export()['pins'], 'key'));

        $this->expectException(\moodle_exception::class);
        $page->run_pin_action('other', '/b.php');
    }
}
