<?php
// Activity-scoped API: only the exact HTTPS frontend origin and Moodle session.
define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/locallib.php');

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

function pingpong_api_json(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    if (!isloggedin() || isguestuser()) {
        pingpong_api_json(['error' => 'login'], 401);
    }
    $action = required_param('action', PARAM_ALPHA);
    $method = $_SERVER['REQUEST_METHOD'];
    if (($action === 'save' && $method !== 'POST') || ($action !== 'save' && $method !== 'GET')) {
        pingpong_api_json(['error' => 'method'], 405);
    }
    $cmid = required_param('cmid', PARAM_INT);
    $cap = $action === 'lesson' ? 'mod/pingpong:view' : 'mod/pingpong:submit';
    [$course, $cm, $context, $activity] = pingpong_require_activity($cmid, $cap, true);
    $courseid = optional_param('courseid', 0, PARAM_INT);
    if ($courseid && $courseid !== (int)$course->id) {
        pingpong_api_json(['error' => 'access'], 403);
    }
    if ($action === 'context') {
        pingpong_api_json(['cmid' => (int)$cmid, 'courseid' => (int)$course->id,
            'activity' => html_to_text(format_string($activity->name, true, ['context' => $context])), 'sesskey' => sesskey()]);
    }
    if ($action === 'lesson') {
        $markdown = $activity->markdown;
        if (!empty($activity->criteria)) {
            $markdown .= "\n\n## Conditions de réussite\n\n" . $activity->criteria;
        }
        $lesson = ['id' => (int)$activity->id, 'title' => html_to_text(format_string($activity->name, true, ['context' => $context])),
            'markdown' => $markdown];
        if (!empty($activity->startscene) && pingpong_validate_scene($activity->startscene)) {
            $lesson['scene'] = json_decode($activity->startscene, false, 128, JSON_THROW_ON_ERROR);
        }
        pingpong_api_json(['lessons' => [$lesson]]);
    }
    $owner = ['pingpongid' => $activity->id, 'userid' => $USER->id];
    if ($action === 'list') {
        $rows = $DB->get_records('pingpong_projects', $owner, 'timemodified DESC,id DESC', 'id,title,timemodified');
        $projects = [];
        foreach ($rows as $row) {
            $projects[] = ['id' => (int)$row->id, 'title' => $row->title, 'modified' => (int)$row->timemodified];
        }
        pingpong_api_json(['projects' => $projects]);
    }
    if ($action === 'load') {
        $row = $DB->get_record('pingpong_projects', $owner + ['id' => required_param('projectid', PARAM_INT)]);
        if (!$row) {
            pingpong_api_json(['error' => 'access'], 403);
        }
        pingpong_api_json(['scene' => json_decode($row->payload, false, 128, JSON_THROW_ON_ERROR)]);
    }
    if ($action !== 'save') {
        pingpong_api_json(['error' => 'method'], 400);
    }
    require_sesskey();
    $title = trim(required_param('title', PARAM_TEXT));
    $payload = required_param('payload', PARAM_RAW);
    $id = optional_param('projectid', 0, PARAM_INT);
    if ($title === '' || core_text::strlen($title) > 120 || $id < 0) {
        pingpong_api_json(['error' => 'invalid'], 400);
    }
    if (strlen($payload) > PINGPONG_MAX_BYTES) {
        pingpong_api_json(['error' => 'size'], 413);
    }
    if (!pingpong_validate_scene($payload)) {
        pingpong_api_json(['error' => 'invalid'], 400);
    }
    $factory = \core\lock\lock_config::get_lock_factory('mod_pingpong');
    $lock = $factory->get_lock('projects_' . $activity->id . '_' . $USER->id, 5);
    if (!$lock) {
        pingpong_api_json(['error' => 'busy'], 503);
    }
    $result = ['error' => 'access'];
    $status = 403;
    try {
        $existing = $id ? $DB->get_record('pingpong_projects', $owner + ['id' => $id]) : null;
        $same = $DB->get_records('pingpong_projects', $owner + ['title' => $title], '', 'id');
        if ($id && !$existing) {
            $result = ['error' => 'access'];
        } else if ($same && (!$id || count($same) > 1 || !isset($same[$id]))) {
            $result = ['error' => 'conflict'];
            $status = 409;
        } else if (!$id && $DB->count_records('pingpong_projects', $owner) >= PINGPONG_MAX_PROJECTS) {
            $result = ['error' => 'quota'];
            $status = 409;
        } else {
            $record = (object)($owner + ['title' => $title, 'payload' => $payload, 'timemodified' => time()]);
            if ($existing) {
                $record->id = $existing->id;
                $DB->update_record('pingpong_projects', $record);
            } else {
                $record->timecreated = time();
                $record->id = $DB->insert_record('pingpong_projects', $record);
            }
            $result = ['id' => (int)$record->id, 'saved' => true];
            $status = 200;
        }
    } finally {
        $lock->release();
    }
    pingpong_api_json($result, $status);
} catch (\Throwable $e) {
    pingpong_api_json(['error' => 'access'], 403);
}
