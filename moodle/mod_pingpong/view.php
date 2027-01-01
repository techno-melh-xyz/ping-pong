<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once($CFG->libdir . '/gradelib.php');
$cmid = required_param('id', PARAM_INT);
[$course, $cm, $context, $activity] = pingpong_require_activity($cmid);
$teacher = has_capability('mod/pingpong:grade', $context);
$url = new moodle_url('/mod/pingpong/view.php', ['id' => $cmid]);
$PAGE->set_url($url);
$PAGE->set_cm($cm, $course, $activity);
$PAGE->set_context($context);
$PAGE->set_title(format_string($activity->name));
$PAGE->set_heading(format_string($course->fullname));
$groupid = optional_param('groupid', 0, PARAM_INT);
$groups = $teacher ? groups_get_all_groups($course->id, 0, $cm->groupingid) : [];
if ($teacher && groups_get_activity_groupmode($cm) == SEPARATEGROUPS &&
        !has_capability('moodle/site:accessallgroups', $context)) {
    $groups = array_intersect_key($groups, groups_get_all_groups($course->id, $USER->id, $cm->groupingid));
}
if ($groupid && !isset($groups[$groupid])) {
    throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
}
$deleteid = optional_param('deleteid', 0, PARAM_INT);
if ($deleteid) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
    }
    require_sesskey();
    require_capability('mod/pingpong:submit', $context);
    // A student's delete can never remove another user's project or work in another activity.
    $DB->delete_records('pingpong_projects', ['id' => $deleteid, 'pingpongid' => $activity->id, 'userid' => $USER->id]);
    redirect($url);
}

$gradeuser = optional_param('gradeuser', 0, PARAM_INT);
if ($gradeuser) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
    }
    require_sesskey();
    require_capability('mod/pingpong:grade', $context);
    if ($activity->grade <= 0 || !pingpong_can_view_student($cm, $context, $gradeuser) ||
            !is_enrolled($context, $gradeuser, 'mod/pingpong:submit', true)) {
        throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
    }
    $raw = required_param('rawgrade', PARAM_RAW_TRIMMED);
    $feedback = trim(optional_param('feedback', '', PARAM_TEXT));
    if (($raw !== '' && (!is_numeric($raw) || !is_finite((float)$raw) || (float)$raw < 0 ||
            (float)$raw > (float)$activity->grade)) || core_text::strlen($feedback) > 4000) {
        throw new moodle_exception('invalidgrade', 'mod_pingpong');
    }
    $grade = $raw === '' ? null : (float)$raw;
    $gradeinfo = (object)['userid' => $gradeuser, 'rawgrade' => $grade, 'feedback' => $feedback,
        'feedbackformat' => FORMAT_PLAIN, 'dategraded' => time(), 'usermodified' => $USER->id];
    $factory = \core\lock\lock_config::get_lock_factory('mod_pingpong');
    $lock = $factory->get_lock('grade_' . $activity->id . '_' . $gradeuser, 5);
    if (!$lock) {
        throw new moodle_exception('gradefailed', 'mod_pingpong');
    }
    try {
        // Respect locked/overridden gradebook items rather than silently reporting success.
        $info = grade_get_grades($course->id, 'mod', 'pingpong', $activity->id, $gradeuser);
        $item = $info->items[0] ?? null;
        $current = $item->grades[$gradeuser] ?? null;
        if (($item && !empty($item->locked)) || ($current && (!empty($current->locked) || !empty($current->overridden)))) {
            throw new moodle_exception('gradefailed', 'mod_pingpong');
        }
        $transaction = $DB->start_delegated_transaction();
        $row = $DB->get_record('pingpong_grades', ['pingpongid' => $activity->id, 'userid' => $gradeuser]);
        $record = (object)['pingpongid' => $activity->id, 'userid' => $gradeuser,
            'grade' => $grade, 'feedback' => $feedback, 'timemodified' => time()];
        if ($row) {
            $record->id = $row->id;
            $DB->update_record('pingpong_grades', $record);
        } else {
            $DB->insert_record('pingpong_grades', $record);
        }
        if (pingpong_grade_item_update($activity, [$gradeuser => $gradeinfo]) !== GRADE_UPDATE_OK) {
            throw new moodle_exception('gradefailed', 'mod_pingpong');
        }
        $transaction->allow_commit();
    } finally {
        $lock->release();
    }
    redirect(new moodle_url($url, ['groupid' => $groupid]), get_string('gradesaved', 'mod_pingpong'));
}

$launch = new moodle_url('https://ping-pong.techno-melh.xyz/', [
    'moodlecourse' => $course->id, 'moodlecm' => $cmid, 'lang' => 'fr',
    'lesson' => 'moodle-' . $activity->id . '.html',
]);

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($activity->name));
if (trim((string)$activity->intro) !== '') {
    echo $OUTPUT->box(format_module_intro('pingpong', $activity, $cmid), 'generalbox mod_introbox');
}
if (trim((string)$activity->criteria) !== '') {
    echo $OUTPUT->heading(get_string('criteria', 'mod_pingpong'), 3);
    echo $OUTPUT->box(format_text($activity->criteria, FORMAT_MARKDOWN, ['context' => $context, 'filter' => false]), 'generalbox');
}
// Change of tab is deliberate: this page remains available to the teacher or pupil.
echo html_writer::tag('p', html_writer::link($launch, get_string('openactivity', 'mod_pingpong'),
    ['class' => 'btn btn-primary', 'target' => '_blank', 'rel' => 'noopener']));
if ($activity->grade > 0) {
    echo html_writer::tag('p', get_string('gradeoutof', 'mod_pingpong', $activity->grade));
}
echo $OUTPUT->heading($teacher ? get_string('studentwork', 'mod_pingpong') : get_string('mywork', 'mod_pingpong'), 3);

if ($groups) {
    $options = [0 => get_string('allgroups', 'mod_pingpong')];
    foreach ($groups as $group) {
        $options[$group->id] = format_string($group->name);
    }
    echo $OUTPUT->render(new single_select($url, 'groupid', $options, $groupid, null));
}

$params = ['pingpongid' => $activity->id];
if (!$teacher) {
    $params['userid'] = $USER->id;
}
$rows = $DB->get_records('pingpong_projects', $params, 'userid ASC,timemodified DESC,id DESC', 'id,userid,title,timemodified');
$byuser = [];
foreach ($rows as $row) {
    if (!pingpong_can_view_student($cm, $context, (int)$row->userid) ||
            ($groupid && !groups_is_member($groupid, $row->userid))) {
        continue;
    }
    $byuser[$row->userid][] = $row;
}
// List all actively enrolled submitters, including pupils who have not yet saved.
$users = $teacher ? get_enrolled_users($context, 'mod/pingpong:submit', $groupid, 'u.*', 'u.lastname,u.firstname', 0, 0, true)
    : [$USER->id => $USER];
$gradeparams = ['pingpongid' => $activity->id];
if (!$teacher) {
    $gradeparams['userid'] = $USER->id;
}
$grades = [];
foreach ($DB->get_records('pingpong_grades', $gradeparams) as $record) {
    $grades[$record->userid] = $record;
}
$table = new html_table();
$table->head = $teacher ? [get_string('student', 'mod_pingpong'), get_string('work', 'mod_pingpong'),
    get_string('grading', 'mod_pingpong')] : [get_string('work', 'mod_pingpong')];
foreach ($users as $user) {
    if (!pingpong_can_view_student($cm, $context, (int)$user->id)) {
        continue;
    }
    if ($teacher && (int)$user->id !== (int)$USER->id && has_capability('mod/pingpong:grade', $context, $user)) {
        continue; // Teachers should not appear as pupils in this list.
    }
    $work = [];
    foreach ($byuser[$user->id] ?? [] as $row) {
        $download = new moodle_url('/mod/pingpong/download.php', ['cmid' => $cmid, 'id' => $row->id]);
        $entry = html_writer::link($download, s($row->title)) . ' — ' . userdate($row->timemodified);
        if ((int)$user->id === (int)$USER->id && has_capability('mod/pingpong:submit', $context)) {
            $delete = new single_button(new moodle_url($url, ['deleteid' => $row->id, 'sesskey' => sesskey()]),
                get_string('delete'), 'post');
            $delete->add_confirm_action(get_string('confirmdelete', 'mod_pingpong'));
            $entry .= ' ' . $OUTPUT->render($delete);
        }
        $work[] = html_writer::tag('li', $entry);
    }
    $workhtml = $work ? html_writer::tag('ul', implode('', $work)) : get_string('nowork', 'mod_pingpong');
    if ($teacher) {
        $grading = '—';
        if ($activity->grade > 0 && (int)$user->id !== (int)$USER->id) {
            $grade = $grades[$user->id] ?? null;
            $fields = '';
            $hidden = ['id' => $cmid, 'groupid' => $groupid, 'gradeuser' => $user->id, 'sesskey' => sesskey()];
            foreach ($hidden as $name => $value) {
                $fields .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
            }
            $inputid = 'pingpong-grade-' . $user->id;
            $feedbackid = 'pingpong-feedback-' . $user->id;
            $fields .= html_writer::tag('label', get_string('gradeoutof', 'mod_pingpong', $activity->grade), ['for' => $inputid]);
            $fields .= html_writer::empty_tag('input', ['id' => $inputid, 'name' => 'rawgrade', 'type' => 'number',
                'min' => '0', 'max' => $activity->grade, 'step' => '0.01', 'value' => $grade->grade ?? '', 'class' => 'form-control']);
            $fields .= html_writer::tag('label', get_string('feedback', 'mod_pingpong'), ['for' => $feedbackid]);
            $fields .= html_writer::tag('textarea', s($grade->feedback ?? ''), ['id' => $feedbackid, 'name' => 'feedback',
                'rows' => 2, 'maxlength' => 4000, 'class' => 'form-control']);
            $fields .= html_writer::tag('button', get_string('savegrade', 'mod_pingpong'), ['type' => 'submit', 'class' => 'btn btn-secondary btn-sm mt-2']);
            $grading = html_writer::tag('form', $fields, ['method' => 'post', 'action' => $url->out_omit_querystring()]);
        }
        $table->data[] = [s(fullname($user)), $workhtml, $grading];
    } else {
        $table->data[] = [$workhtml];
    }
}
if (!empty($table->data)) {
    echo html_writer::table($table);
} else {
    echo html_writer::tag('p', get_string('nowork', 'mod_pingpong'));
}
if (!$teacher && $activity->grade > 0) {
    // Read visible gradebook values (not the raw module table), respecting grade hiding.
    $info = grade_get_grades($course->id, 'mod', 'pingpong', $activity->id, $USER->id);
    $item = $info->items[0] ?? null;
    $grade = $item->grades[$USER->id] ?? null;
    if ($item && $grade && empty($item->hidden) && empty($grade->hidden) && $grade->grade !== null) {
        echo html_writer::tag('p', get_string('yourgrade', 'mod_pingpong') . ': ' . s($grade->str_grade ?? $grade->grade));
    }
}
echo $OUTPUT->footer();
