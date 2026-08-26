<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_ws_courselist\external;

use core_external\external_api;
use local_ws_courselist\tools;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/webservice/tests/helpers.php');

/**
 * Tests for the local_ws_courselist_get_courses web service.
 *
 * @package    local_ws_courselist
 * @category   test
 * @copyright  2026 Maxime Cruzel
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_courses::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(tools::class)]
final class get_courses_test extends \externallib_advanced_testcase {
    /**
     * Call the web service and validate the result against its declared return structure.
     *
     * @param int $page Zero based page number.
     * @param int $perpage Courses per page.
     * @return array The cleaned web service result.
     */
    private function call_service(int $page = 0, int $perpage = 0): array {
        $result = get_courses::execute($page, $perpage);
        return external_api::clean_returnvalue(get_courses::execute_returns(), $result);
    }

    /**
     * The service returns the visible courses with their category id.
     */
    public function test_execute_returns_visible_courses(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Introduction to testing',
            'shortname' => 'INTRO',
            'category' => $category->id,
        ]);

        $result = $this->call_service();

        $this->assertCount(1, $result['courses']);
        $this->assertSame(1, $result['total']);
        $this->assertSame([
            'id' => (int) $course->id,
            'fullname' => 'Introduction to testing',
            'shortname' => 'INTRO',
            'categoryid' => (int) $category->id,
        ], $result['courses'][0]);
    }

    /**
     * The front page course must never appear in the list.
     */
    public function test_execute_excludes_the_site_course(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->getDataGenerator()->create_course();

        $result = $this->call_service();

        $ids = array_column($result['courses'], 'id');
        $this->assertNotContains(SITEID, $ids);
        $this->assertCount(1, $ids);
    }

    /**
     * An empty platform is a valid result, not an error.
     */
    public function test_execute_returns_an_empty_list_when_no_course_exists(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $result = $this->call_service();

        $this->assertSame([], $result['courses']);
        $this->assertSame(0, $result['total']);
        $this->assertSame([], $result['warnings']);
    }

    /**
     * A hidden course is visible to a manager but not to a regular user.
     */
    public function test_execute_hides_courses_the_user_may_not_see(): void {
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $generator->create_course(['fullname' => 'Visible course', 'visible' => 1]);
        $generator->create_course(['fullname' => 'Hidden course', 'visible' => 0]);

        $this->setUser($generator->create_user());
        $result = $this->call_service();
        $this->assertSame(['Visible course'], array_column($result['courses'], 'fullname'));
        $this->assertSame(1, $result['total']);

        $this->setAdminUser();
        $result = $this->call_service();
        $this->assertCount(2, $result['courses']);
        $this->assertSame(2, $result['total']);
    }

    /**
     * Pagination slices the list while total keeps reporting the full count.
     */
    public function test_execute_paginates_the_course_list(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        for ($i = 1; $i <= 5; $i++) {
            $this->getDataGenerator()->create_course(['fullname' => "Course $i", 'shortname' => "C$i"]);
        }

        $first = $this->call_service(0, 2);
        $second = $this->call_service(1, 2);
        $third = $this->call_service(2, 2);

        $this->assertCount(2, $first['courses']);
        $this->assertCount(2, $second['courses']);
        $this->assertCount(1, $third['courses']);
        $this->assertSame(5, $first['total']);
        $this->assertSame(5, $third['total']);

        $seen = array_merge(
            array_column($first['courses'], 'id'),
            array_column($second['courses'], 'id'),
            array_column($third['courses'], 'id'),
        );
        $this->assertCount(5, array_unique($seen));
    }

    /**
     * perpage is capped so a caller cannot ask for an unbounded payload.
     */
    public function test_execute_caps_perpage(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->getDataGenerator()->create_course();

        $result = $this->call_service(0, tools::MAX_PERPAGE * 10);

        $this->assertCount(1, $result['courses']);
    }

    /**
     * Out of range paging values are clamped instead of crashing the service.
     */
    public function test_execute_clamps_out_of_range_paging(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->getDataGenerator()->create_course();

        // A page number large enough to overflow page * perpage must not raise a TypeError.
        $result = $this->call_service(PHP_INT_MAX, tools::MAX_PERPAGE);
        $this->assertSame([], $result['courses']);
        $this->assertSame(1, $result['total']);

        // Negative values fall back to the first page and to the maximum page size.
        $result = $this->call_service(-5, -10);
        $this->assertCount(1, $result['courses']);
    }

    /**
     * Course names are passed through format_string, so raw markup never reaches the client.
     */
    public function test_execute_formats_course_names(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->getDataGenerator()->create_course([
            'fullname' => 'Maths <b>advanced</b>',
            'shortname' => 'M&A',
        ]);

        $result = $this->call_service();

        $this->assertStringNotContainsString('<b>', $result['courses'][0]['fullname']);
        $this->assertStringNotContainsString('<b>', $result['courses'][0]['shortname']);
    }
}
