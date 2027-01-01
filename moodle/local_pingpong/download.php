<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/projectslib.php');
$courseid = required_param('courseid', PARAM_INT);
$id = required_param('id', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
$cap = has_capability('local/pingpong:viewprojects', $context) ?
    'local/pingpong:viewprojects' : 'local/pingpong:saveproject';
[$course, $context] = local_pingpong_project_course($courseid, $cap);
$row = $DB->get_record('local_pingpong_projects', ['courseid' => $courseid, 'id' => $id]);
if (!$row || !local_pingpong_can_view_project($course, $context, $row->userid)) {
    throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
}
\core\session\manager::write_close();
header('Cache-Control: no-store, private');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="pingpong-' . (int)$row->id . '.btsim"');
header('X-Content-Type-Options: nosniff');
echo $row->payload;
exit;
