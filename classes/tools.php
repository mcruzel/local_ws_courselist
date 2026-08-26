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

namespace local_ws_courselist;

use core_course_category;
use core_course_list_element;

/**
 * Course lookups shared by the plugin web service functions.
 *
 * @package    local_ws_courselist
 * @copyright  2026 Maxime Cruzel
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tools {
    /** @var int Hard cap on the number of courses a single web service call may return. */
    public const MAX_PERPAGE = 100;

    /**
     * Return the courses the current user is allowed to see.
     *
     * Visibility is delegated to core_course_category, exactly as core does in
     * core_course_search_courses: it applies moodle/category:viewcourselist on each
     * category context, requires moodle/course:viewhiddencourses for hidden courses,
     * and never returns the front page course.
     *
     * @param int $offset Number of courses to skip.
     * @param int $limit Maximum number of courses to return.
     * @return core_course_list_element[] Courses indexed by course id.
     */
    public static function get_visible_courses(int $offset = 0, int $limit = self::MAX_PERPAGE): array {
        return core_course_category::top()->get_courses([
            'recursive' => true,
            'offset' => $offset,
            'limit' => $limit,
            'sort' => ['sortorder' => 1],
        ]);
    }

    /**
     * Return how many courses the current user is allowed to see.
     *
     * @return int
     */
    public static function count_visible_courses(): int {
        return core_course_category::top()->get_courses_count(['recursive' => true]);
    }
}
