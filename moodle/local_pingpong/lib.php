<?php
defined('MOODLE_INTERNAL') || die();
function local_pingpong_extend_navigation_course($navigation, $course, $context) {
    if (!isguestuser() && $course->id != SITEID) {
        $navigation->add(get_string('pluginname', 'local_pingpong'),
            new moodle_url('/local/pingpong/index.php', ['courseid' => $course->id]));
    }
}
