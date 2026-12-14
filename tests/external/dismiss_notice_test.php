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
 * External notice action tests.
 *
 * @package    local_examnotice
 * @copyright  2026 TAG Digital Solutions Ltd <https://tandreig.com>
 * @author     Andrei Toma
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_examnotice\external;

/**
 * Tests successful notice actions.
 *
 * @covers \local_examnotice\external\dismiss_notice
 */
final class dismiss_notice_test extends \advanced_testcase {
    /**
     * Test both actions and the transition from dismiss to confirm.
     */
    public function test_actions_and_update(): void {
        global $DB;
        $this->resetAfterTest();
        $g = $this->getDataGenerator();
        $course = $g->create_course();
        $user = $g->create_user();
        $g->enrol_user($user->id, $course->id, 'student');
        $q1 = $g->create_module('quiz', ['course' => $course->id]);
        $q2 = $g->create_module('quiz', ['course' => $course->id]);
        $this->setUser($user);
        $result = dismiss_notice::execute($q1->id, 'dismiss');
        $clean = \core_external\external_api::clean_returnvalue(dismiss_notice::execute_returns(), $result);
        $this->assertEquals(['success' => true], $clean);
        $record = $DB->get_record('local_examnotice_seen', ['userid' => $user->id, 'quizid' => $q1->id], '*', MUST_EXIST);
        $this->assertEquals(0, $record->status);
        $DB->set_field('local_examnotice_seen', 'timemodified', 100, ['id' => $record->id]);
        dismiss_notice::execute($q1->id, 'confirm');
        $updated = $DB->get_record('local_examnotice_seen', ['id' => $record->id], '*', MUST_EXIST);
        $this->assertEquals(1, $updated->status);
        $this->assertGreaterThan(100, $updated->timemodified);
        $this->assertEquals(1, $DB->count_records('local_examnotice_seen', ['quizid' => $q1->id]));
        dismiss_notice::execute($q2->id, 'confirm');
        $this->assertEquals(1, $DB->get_field('local_examnotice_seen', 'status', ['quizid' => $q2->id], MUST_EXIST));
    }
}
