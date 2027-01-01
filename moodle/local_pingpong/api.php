<?php
// Read-only API for the exact Ping-Pong origin. Authentication is Moodle's
// existing HTTPS session; no application token or Moodle password is exposed.
define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../config.php');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== 'https://ping-pong.techno-melh.xyz') {
    http_response_code(403);
    exit;
}
header('Access-Control-Allow-Origin: https://ping-pong.techno-melh.xyz');
header('Access-Control-Allow-Credentials: true');
header('Vary: Origin');
header('Cache-Control: no-store, private');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'method']);
        exit;
    }
    if (!isloggedin() || isguestuser()) {
        http_response_code(401);
        echo json_encode(['error' => 'login']);
        exit;
    }
    $courseid = required_param('courseid', PARAM_INT);
    if ($courseid <= SITEID) {
        throw new \moodle_exception('invalidcourseid');
    }
    $course = get_course($courseid);
    require_login($course, false, null, false, true);
    $context = context_course::instance($courseid);
    if (!is_enrolled($context, $USER, '', true) && !has_capability('local/pingpong:manage', $context)) {
        throw new moodle_exception('nopermissions');
    }
    // Always return published lessons only, even to teachers.
    $rows = $DB->get_records('local_pingpong_lessons',
        ['courseid' => $courseid, 'published' => 1], 'sortorder ASC, id ASC', 'id,title,markdown');
    $lessons = [];
    foreach ($rows as $row) {
        $lessons[] = ['id' => (int)$row->id, 'title' => $row->title, 'markdown' => $row->markdown];
    }
    echo json_encode(['lessons' => $lessons], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (\Throwable $e) {
    http_response_code(403);
    echo json_encode(['error' => 'access']);
}
