<?php
defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/grouplib.php');

const PINGPONG_MAX_BYTES = 2097152;
const PINGPONG_MAX_PROJECTS = 30;

function pingpong_validate_scene(string $payload): bool {
    if (!$payload || strlen($payload) > PINGPONG_MAX_BYTES) {
        return false;
    }
    try {
        $scene = json_decode($payload, false, 128, JSON_THROW_ON_ERROR);
        if (!is_object($scene) || !isset($scene->version, $scene->objects) || !is_int($scene->version) ||
                !is_array($scene->objects) || count($scene->objects) > 2000) {
            return false;
        }
        foreach ($scene->objects as $object) {
            if (!is_object($object)) {
                return false;
            }
        }
        return true;
    } catch (\Throwable $e) {
        return false;
    }
}

// Resolve the instance only through the course-module ID, never trust an instance/course supplied by the client.
function pingpong_require_activity(int $cmid, string $capability = 'mod/pingpong:view', bool $api = false): array {
    global $DB, $USER;
    $cm = get_coursemodule_from_id('pingpong', $cmid, 0, false, MUST_EXIST);
    $course = get_course($cm->course);
    require_login($course, false, $cm, false, $api);
    $context = context_module::instance($cm->id);
    if (isguestuser() || (!is_enrolled($context, $USER, '', true) &&
            !has_capability('mod/pingpong:grade', $context))) {
        throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
    }
    $cminfo = get_fast_modinfo($course)->get_cm($cm->id);
    if (!$cminfo->uservisible) {
        throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
    }
    require_capability('mod/pingpong:view', $context);
    require_capability($capability, $context);
    $activity = $DB->get_record('pingpong', ['id' => $cm->instance, 'course' => $course->id], '*', MUST_EXIST);
    return [$course, $cminfo, $context, $activity];
}

function pingpong_can_view_student($cm, $context, int $userid): bool {
    global $USER;
    if ((int)$USER->id === $userid) {
        return has_capability('mod/pingpong:submit', $context) || has_capability('mod/pingpong:grade', $context);
    }
    if (!has_capability('mod/pingpong:grade', $context)) {
        return false;
    }
    if (groups_get_activity_groupmode($cm) != SEPARATEGROUPS ||
            has_capability('moodle/site:accessallgroups', $context)) {
        return true;
    }
    $mine = groups_get_all_groups($cm->course, $USER->id, $cm->groupingid);
    $theirs = groups_get_all_groups($cm->course, $userid, $cm->groupingid);
    return (bool)array_intersect_key($mine, $theirs);
}

// Copy a lesson from this course only. A draft can be copied only by its authorised editor.
function pingpong_library_lesson(int $courseid, int $lessonid) {
    global $DB;
    $row = $DB->get_record('local_pingpong_lessons', ['courseid' => $courseid, 'id' => $lessonid]);
    if (!$row || (!$row->published && !has_capability('local/pingpong:manage', context_course::instance($courseid)))) {
        return null;
    }
    return $row;
}

// Filepicker points to a file in the current user's own Moodle draft area.
function pingpong_draft_scene(int $draftid): ?string {
    global $USER;
    if (!$draftid) {
        return null;
    }
    $files = get_file_storage()->get_area_files(context_user::instance($USER->id)->id, 'user', 'draft', $draftid, 'id', false);
    if (!$files) {
        return null;
    }
    if (count($files) !== 1) {
        throw new moodle_exception('invalidscene', 'mod_pingpong');
    }
    $file = reset($files);
    if ($file->get_filesize() > PINGPONG_MAX_BYTES || !preg_match('/\.(btsim|json)$/i', $file->get_filename())) {
        throw new moodle_exception('invalidscene', 'mod_pingpong');
    }
    $payload = $file->get_content();
    if (!pingpong_validate_scene($payload)) {
        throw new moodle_exception('invalidscene', 'mod_pingpong');
    }
    return $payload;
}
