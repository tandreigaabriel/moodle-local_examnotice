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

/**
 * Privacy provider behaviour tests.
 *
 * @package    local_examnotice
 * @copyright  2026 TAG Digital Solutions Ltd <https://tandreig.com>
 * @author     Andrei Toma
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_examnotice;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_examnotice\privacy\provider;

/**
 * Tests privacy declarations and scoped operations.
 *
 * @covers \local_examnotice\privacy\provider
 */
final class privacy_provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Create two users and courses with real quizzes and records.
     * @return array Fixture objects.
     */
    private function fixture(): array {
        global $DB;
        $this->resetAfterTest();
        $g = $this->getDataGenerator();
        $a = $g->create_user();
        $b = $g->create_user();
        $c1 = $g->create_course();
        $c2 = $g->create_course();
        $q1 = $g->create_module('quiz', ['course' => $c1->id]);
        $q2 = $g->create_module('quiz', ['course' => $c2->id]);
        foreach ([[$a, $c1, $q1], [$b, $c1, $q1], [$a, $c2, $q2]] as [$user, $course, $quiz]) {
            $DB->insert_record('local_examnotice_seen', (object) [
                'userid' => $user->id, 'courseid' => $course->id, 'quizid' => $quiz->id,
                'status' => 1, 'timecreated' => 100, 'timemodified' => 100,
            ]);
        }
        return [$a, $b, $c1, $c2, $q1];
    }

    /**
     * Test table and field declarations.
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('local_examnotice'))->get_collection();
        $this->assertCount(1, $items);
        $item = reset($items);
        $this->assertSame('local_examnotice_seen', $item->get_name());
        $this->assertEqualsCanonicalizing(
            ['userid', 'quizid', 'courseid', 'status', 'timecreated', 'timemodified'],
            array_keys($item->get_privacy_fields())
        );
    }

    /**
     * Test exact course contexts and context users.
     */
    public function test_contexts_and_users(): void {
        [$a, $b, $c1, $c2] = $this->fixture();
        $ctx = \context_course::instance($c1->id);
        $this->assertEqualsCanonicalizing(
            [$ctx->id, \context_course::instance($c2->id)->id],
            provider::get_contexts_for_userid($a->id)->get_contextids()
        );
        $users = new userlist($ctx, 'local_examnotice');
        provider::get_users_in_context($users);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $users->get_userids());
        $users = new userlist(\context_system::instance(), 'local_examnotice');
        provider::get_users_in_context($users);
        $this->assertEmpty($users->get_userids());
    }

    /**
     * Test exported data is limited to the approved user and course.
     */
    public function test_export(): void {
        [$a, , $c1, , $q1] = $this->fixture();
        $ctx = \context_course::instance($c1->id);
        provider::export_user_data(new approved_contextlist($a, 'local_examnotice', [$ctx->id]));
        $data = writer::with_context($ctx)->get_data([get_string('pluginname', 'local_examnotice')]);
        $this->assertCount(1, $data->notices);
        $this->assertEquals($a->id, $data->notices[0]->userid);
        $this->assertEquals($q1->id, $data->notices[0]->quizid);
        $this->assertEquals(1, $data->notices[0]->status);
    }

    /**
     * Test deletion of all users is restricted to the selected course.
     */
    public function test_delete_all(): void {
        global $DB;
        [$a, , $c1, $c2] = $this->fixture();
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertEquals(3, $DB->count_records('local_examnotice_seen'));
        provider::delete_data_for_all_users_in_context(\context_course::instance($c1->id));
        $remaining = $DB->get_records('local_examnotice_seen');
        $this->assertCount(1, $remaining);
        $row = reset($remaining);
        $this->assertEquals($a->id, $row->userid);
        $this->assertEquals($c2->id, $row->courseid);
    }

    /**
     * Test deletion of one user is restricted to approved contexts.
     */
    public function test_delete_user(): void {
        global $DB;
        [$a, $b, $c1, $c2] = $this->fixture();
        provider::delete_data_for_user(new approved_contextlist($a, 'local_examnotice', [\context_course::instance($c1->id)->id]));
        $this->assertEquals(2, $DB->count_records('local_examnotice_seen'));
        $this->assertTrue($DB->record_exists('local_examnotice_seen', ['userid' => $b->id, 'courseid' => $c1->id]));
        $this->assertTrue($DB->record_exists('local_examnotice_seen', ['userid' => $a->id, 'courseid' => $c2->id]));
    }

    /**
     * Test deletion of a selected user list is restricted to its course.
     */
    public function test_delete_users(): void {
        global $DB;
        [$a, $b, $c1, $c2] = $this->fixture();
        $ctx = \context_course::instance($c1->id);
        provider::delete_data_for_users(new approved_userlist($ctx, 'local_examnotice', [$a->id]));
        $this->assertEquals(2, $DB->count_records('local_examnotice_seen'));
        $this->assertTrue($DB->record_exists('local_examnotice_seen', ['userid' => $b->id, 'courseid' => $c1->id]));
        $this->assertTrue($DB->record_exists('local_examnotice_seen', ['userid' => $a->id, 'courseid' => $c2->id]));
    }
}
