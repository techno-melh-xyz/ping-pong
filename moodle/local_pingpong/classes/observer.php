<?php
namespace local_pingpong;
defined('MOODLE_INTERNAL') || die();
class observer {
    public static function course_deleted(\core\event\course_deleted $event): void {
        global $DB;
        $DB->delete_records('local_pingpong_lessons', ['courseid' => $event->objectid]);
        $DB->delete_records('local_pingpong_projects', ['courseid' => $event->objectid]);
    }
}
