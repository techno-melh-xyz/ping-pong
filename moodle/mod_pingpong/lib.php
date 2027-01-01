<?php
defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/locallib.php');

function pingpong_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_MOD_ARCHETYPE:
            return MOD_ARCHETYPE_OTHER;
        default:
            return null;
    }
}

function pingpong_prepare_record($data, $old = null): stdClass {
    $markdown = (string)($data->markdown ?? '');
    if (!empty($data->lessonid)) {
        $lesson = pingpong_library_lesson((int)$data->course, (int)$data->lessonid);
        if (!$lesson) {
            throw new moodle_exception('invalidlesson', 'mod_pingpong');
        }
        $markdown = $lesson->markdown;
    }
    if (strlen($markdown) > 200000 || strlen((string)($data->criteria ?? '')) > 20000 ||
            (int)$data->grade < 0 || (int)$data->grade > 100) {
        throw new moodle_exception('invalidsettings', 'mod_pingpong');
    }
    $scene = pingpong_draft_scene((int)($data->startfile ?? 0));
    if ($scene === null && empty($data->clearstartscene)) {
        $scene = $old->startscene ?? null;
    }
    return (object)[
        'course' => (int)$data->course, 'name' => $data->name,
        'intro' => $data->intro ?? '', 'introformat' => $data->introformat ?? FORMAT_HTML,
        'markdown' => $markdown, 'criteria' => (string)($data->criteria ?? ''),
        'startscene' => $scene, 'grade' => (int)$data->grade, 'timemodified' => time(),
    ];
}

function pingpong_add_instance($data, $mform = null) {
    global $DB;
    $record = pingpong_prepare_record($data);
    $record->timecreated = $record->timemodified;
    $record->id = $DB->insert_record('pingpong', $record);
    pingpong_grade_item_update($record);
    return $record->id;
}

function pingpong_update_instance($data, $mform = null) {
    global $DB;
    $old = $DB->get_record('pingpong', ['id' => $data->instance, 'course' => $data->course], '*', MUST_EXIST);
    $record = pingpong_prepare_record($data, $old);
    if ((int)$old->grade !== $record->grade && $DB->record_exists('pingpong_grades', ['pingpongid' => $old->id])) {
        throw new moodle_exception('grademaxlocked', 'mod_pingpong');
    }
    $record->id = $old->id;
    $DB->update_record('pingpong', $record);
    pingpong_grade_item_update($record);
    return true;
}

function pingpong_delete_instance($id) {
    global $DB;
    $record = $DB->get_record('pingpong', ['id' => $id]);
    if (!$record) {
        return false;
    }
    pingpong_grade_item_delete($record);
    $DB->delete_records('pingpong_projects', ['pingpongid' => $id]);
    $DB->delete_records('pingpong_grades', ['pingpongid' => $id]);
    $DB->delete_records('pingpong', ['id' => $id]);
    return true;
}

function pingpong_grade_item_update($pingpong, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    $params = ['itemname' => $pingpong->name, 'gradetype' => $pingpong->grade > 0 ? GRADE_TYPE_VALUE : GRADE_TYPE_NONE];
    if ($pingpong->grade > 0) {
        $params['grademin'] = 0;
        $params['grademax'] = $pingpong->grade;
    }
    return grade_update('mod/pingpong', $pingpong->course, 'mod', 'pingpong', $pingpong->id, 0, $grades, $params);
}

function pingpong_grade_item_delete($pingpong) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    return grade_update('mod/pingpong', $pingpong->course, 'mod', 'pingpong', $pingpong->id, 0, null, ['deleted' => 1]);
}

function pingpong_update_grades($pingpong, $userid = 0, $nullifnone = true) {
    global $DB;
    $params = ['pingpongid' => $pingpong->id];
    if ($userid) {
        $params['userid'] = $userid;
    }
    $grades = [];
    foreach ($DB->get_records('pingpong_grades', $params) as $row) {
        $grades[$row->userid] = (object)['userid' => $row->userid, 'rawgrade' => $row->grade,
            'feedback' => $row->feedback, 'feedbackformat' => FORMAT_PLAIN, 'dategraded' => $row->timemodified];
    }
    if ($userid && !$grades && $nullifnone) {
        $grades[$userid] = (object)['userid' => $userid, 'rawgrade' => null];
    }
    return pingpong_grade_item_update($pingpong, $grades ?: null);
}
