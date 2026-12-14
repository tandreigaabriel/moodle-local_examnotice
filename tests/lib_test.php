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
 * Helper behaviour tests.
 *
 * @package    local_examnotice
 * @copyright  2026 TAG Digital Solutions Ltd <https://tandreig.com>
 * @author     Andrei Toma
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_examnotice;

/**
 * Tests notice helpers.
 *
 * @covers ::local_examnotice_default_content
 * @covers ::local_examnotice_build_modal_html
 */
final class lib_test extends \advanced_testcase {
    /**
     * Test default content exists and supplied content is rendered.
     */
    public function test_notice_content(): void {
        global $CFG, $PAGE;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/local/examnotice/lib.php');
        $PAGE->set_context(\context_system::instance());
        $this->assertNotEmpty(local_examnotice_default_content());
        $html = local_examnotice_build_modal_html((object) ['quizid' => 42, 'name' => 'Quiz A', 'days' => 2,
            'date' => 'Tomorrow'], 'Notice title', '<p>Read this notice</p>');
        $this->assertStringContainsString('Notice title', $html);
        $this->assertStringContainsString('Read this notice', $html);
        $this->assertStringContainsString('Quiz A', $html);
    }
}
