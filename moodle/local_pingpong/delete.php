<?php
require_once(__DIR__ . '/../../config.php');
$courseid = required_param('courseid', PARAM_INT);
$id = required_param('id', PARAM_INT);
$course = get_course($courseid);
require_login($course);
require_capability('local/pingpong:manage', context_course::instance($courseid));
require_sesskey();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $courseid <= SITEID) {
    throw new moodle_exception('invalidrequest');
}
$DB->get_record('local_pingpong_lessons', ['id' => $id, 'courseid' => $courseid], 'id', MUST_EXIST);
$DB->delete_records('local_pingpong_lessons', ['id' => $id, 'courseid' => $courseid]);
redirect(new moodle_url('/local/pingpong/index.php', ['courseid' => $courseid]));
