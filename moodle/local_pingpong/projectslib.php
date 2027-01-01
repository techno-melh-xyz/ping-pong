<?php
defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/grouplib.php');

const LOCAL_PINGPONG_PROJECT_MAX_BYTES = 2097152;
const LOCAL_PINGPONG_PROJECT_MAX_COUNT = 30;

function local_pingpong_project_course($courseid, $capability) {
    global $USER;
    if ($courseid <= SITEID || !isloggedin() || isguestuser()) {
        throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
    }
    $course = get_course($courseid);
    require_login($course, false, null, false, true);
    $context = context_course::instance($courseid);
    if (!is_enrolled($context, $USER, '', true) &&
            !has_capability('local/pingpong:viewprojects', $context)) {
        throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
    }
    require_capability($capability, $context);
    return [$course, $context];
}

function local_pingpong_can_view_project($course, $context, $userid): bool {
    global $USER;
    if ((int)$userid === (int)$USER->id) {
        return has_capability('local/pingpong:saveproject', $context);
    }
    if (!has_capability('local/pingpong:viewprojects', $context)) {
        return false;
    }
    if (groups_get_course_groupmode($course) != SEPARATEGROUPS ||
            has_capability('moodle/site:accessallgroups', $context)) {
        return true;
    }
    $mine = groups_get_all_groups($course->id, $USER->id, $course->defaultgroupingid);
    $theirs = groups_get_all_groups($course->id, $userid, $course->defaultgroupingid);
    return (bool)array_intersect_key($mine, $theirs);
}
