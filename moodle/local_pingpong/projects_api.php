<?php
// The static frontend authenticates with the existing Moodle session, never credentials.
define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/projectslib.php');

if (($_SERVER['HTTP_ORIGIN'] ?? '') !== 'https://ping-pong.techno-melh.xyz') {
    http_response_code(403);
    exit;
}
header('Access-Control-Allow-Origin: https://ping-pong.techno-melh.xyz');
header('Access-Control-Allow-Credentials: true');
header('Vary: Origin');
header('Cache-Control: no-store, private');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function pingpong_json(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    if (!isloggedin() || isguestuser()) {
        pingpong_json(['error' => 'login'], 401);
    }
    $action = required_param('action', PARAM_ALPHA);
    $method = $_SERVER['REQUEST_METHOD'];
    if (($action === 'save' && $method !== 'POST') ||
            ($action !== 'save' && $method !== 'GET')) {
        pingpong_json(['error' => 'method'], 405);
    }
    if ($action === 'context') {
        $courses = enrol_get_my_courses();
        $preferred = optional_param('courseid', 0, PARAM_INT);
        if ($preferred > SITEID && !isset($courses[$preferred])) {
            $candidate = $DB->get_record('course', ['id' => $preferred]);
            if ($candidate && has_capability('local/pingpong:viewprojects', context_course::instance($preferred))) {
                $courses[$preferred] = $candidate;
            }
        }
        $allowed = [];
        foreach ($courses as $course) {
            $context = context_course::instance($course->id);
            if ($course->id > SITEID && ($course->visible || has_capability('moodle/course:viewhiddencourses', $context)) &&
                    (is_enrolled($context, $USER, '', true) || has_capability('local/pingpong:viewprojects', $context)) &&
                    has_capability('local/pingpong:saveproject', $context)) {
                $allowed[] = ['id' => (int)$course->id, 'name' => format_string($course->fullname, true, ['context' => $context])];
            }
        }
        pingpong_json(['courses' => $allowed, 'sesskey' => sesskey()]);
    }
    $courseid = required_param('courseid', PARAM_INT);
    [$course, $context] = local_pingpong_project_course($courseid, 'local/pingpong:saveproject');
    $owner = ['courseid' => $courseid, 'userid' => $USER->id];
    if ($action === 'list') {
        $rows = $DB->get_records('local_pingpong_projects', $owner, 'timemodified DESC, id DESC', 'id,title,timemodified');
        $projects = [];
        foreach ($rows as $row) {
            $projects[] = ['id' => (int)$row->id, 'title' => $row->title, 'modified' => (int)$row->timemodified];
        }
        pingpong_json(['projects' => $projects]);
    }
    if ($action === 'load') {
        $id = required_param('projectid', PARAM_INT);
        $row = $DB->get_record('local_pingpong_projects', $owner + ['id' => $id]);
        if (!$row) {
            pingpong_json(['error' => 'access'], 403);
        }
        pingpong_json(['scene' => json_decode($row->payload, false, 128, JSON_THROW_ON_ERROR)]);
    }
    if ($action !== 'save') {
        pingpong_json(['error' => 'method'], 400);
    }
    require_sesskey();
    $title = trim(required_param('title', PARAM_TEXT));
    $payload = required_param('payload', PARAM_RAW);
    $id = optional_param('projectid', 0, PARAM_INT);
    if (!$title || core_text::strlen($title) > 120 || $id < 0) {
        pingpong_json(['error' => 'invalid'], 400);
    }
    if (strlen($payload) > LOCAL_PINGPONG_PROJECT_MAX_BYTES) {
        pingpong_json(['error' => 'size'], 413);
    }
    try {
        $scene = json_decode($payload, false, 128, JSON_THROW_ON_ERROR);
        if (!is_object($scene) || !isset($scene->version, $scene->objects) || !is_int($scene->version) ||
                !is_array($scene->objects) || count($scene->objects) > 2000) {
            throw new \RuntimeException('invalid scene');
        }
        foreach ($scene->objects as $object) {
            if (!is_object($object)) {
                throw new \RuntimeException('invalid object');
            }
        }
    } catch (\Throwable $e) {
        pingpong_json(['error' => 'invalid'], 400);
    }
    // Serialize writes by owner to enforce quota and avoid competing same-title creations.
    $factory = \core\lock\lock_config::get_lock_factory('local_pingpong');
    $lock = $factory->get_lock('projects_' . $courseid . '_' . $USER->id, 5);
    if (!$lock) {
        pingpong_json(['error' => 'busy'], 503);
    }
    $result = ['error' => 'access'];
    $status = 403;
    try {
        $existing = $id ? $DB->get_record('local_pingpong_projects', $owner + ['id' => $id]) : null;
        $same = $DB->get_records('local_pingpong_projects', $owner + ['title' => $title], '', 'id');
        if ($id && !$existing) {
            $result = ['error' => 'access'];
        } else if (count($same) && (!$id || count($same) > 1 || !isset($same[$id]))) {
            $result = ['error' => 'conflict'];
            $status = 409;
        } else if (!$id && $DB->count_records('local_pingpong_projects', $owner) >= LOCAL_PINGPONG_PROJECT_MAX_COUNT) {
            $result = ['error' => 'quota'];
            $status = 409;
        } else {
            $record = (object)($owner + ['title' => $title, 'payload' => $payload, 'timemodified' => time()]);
            if ($existing) {
                $record->id = $existing->id;
                $DB->update_record('local_pingpong_projects', $record);
            } else {
                $record->timecreated = time();
                $record->id = $DB->insert_record('local_pingpong_projects', $record);
            }
            $result = ['id' => (int)$record->id, 'saved' => true];
            $status = 200;
        }
    } finally {
        $lock->release();
    }
    pingpong_json($result, $status);
} catch (\Throwable $e) {
    pingpong_json(['error' => 'access'], 403);
}
