<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/locallib.php');
$cmid = required_param('cmid', PARAM_INT);
$id = required_param('id', PARAM_INT);
[$course, $cm, $context, $activity] = pingpong_require_activity($cmid);
$row = $DB->get_record('pingpong_projects', ['pingpongid' => $activity->id, 'id' => $id]);
if (!$row || !pingpong_can_view_student($cm, $context, (int)$row->userid)) {
    throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
}
\core\session\manager::write_close();
header('Cache-Control: no-store, private');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="pingpong-' . (int)$row->id . '.btsim"');
header('X-Content-Type-Options: nosniff');
echo $row->payload;
exit;
