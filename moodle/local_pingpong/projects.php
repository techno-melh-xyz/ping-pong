<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/projectslib.php');
$courseid = required_param('courseid', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
$teacher = has_capability('local/pingpong:viewprojects', $context);
[$course, $context] = local_pingpong_project_course($courseid,
    $teacher ? 'local/pingpong:viewprojects' : 'local/pingpong:saveproject');
$url = new moodle_url('/local/pingpong/projects.php', ['courseid' => $courseid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title($teacher ? 'Travaux Ping-Pong des élèves' : 'Mes enregistrements Ping-Pong');
$PAGE->set_heading(format_string($course->fullname));

$deleteid = optional_param('deleteid', 0, PARAM_INT);
if ($deleteid) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
    }
    require_sesskey();
    require_capability('local/pingpong:saveproject', $context);
    $DB->delete_records('local_pingpong_projects', ['id' => $deleteid, 'courseid' => $courseid, 'userid' => $USER->id]);
    redirect($url);
}

$groupid = optional_param('groupid', 0, PARAM_INT);
$groups = $teacher ? groups_get_all_groups($courseid, 0, $course->defaultgroupingid) : [];
if ($teacher && groups_get_course_groupmode($course) == SEPARATEGROUPS &&
        !has_capability('moodle/site:accessallgroups', $context)) {
    $groups = array_intersect_key($groups, groups_get_all_groups($courseid, $USER->id, $course->defaultgroupingid));
}
if ($groupid && !isset($groups[$groupid])) {
    throw new moodle_exception('nopermissions', 'error', '', 'Ping-Pong');
}
$params = ['courseid' => $courseid];
if (!$teacher) {
    $params['userid'] = $USER->id;
}
$rows = $DB->get_records('local_pingpong_projects', $params, 'userid ASC, timemodified DESC', 'id,userid,title,timemodified');

echo $OUTPUT->header();
echo $OUTPUT->heading($teacher ? 'Travaux Ping-Pong des élèves' : 'Mes enregistrements Ping-Pong');
echo html_writer::tag('p', html_writer::link(new moodle_url('/local/pingpong/index.php', ['courseid' => $courseid]), 'Retour au cours Ping-Pong'));
if ($groups) {
    $options = [0 => 'Tous les groupes autorisés'];
    foreach ($groups as $group) {
        $options[$group->id] = format_string($group->name);
    }
    echo $OUTPUT->render(new single_select($url, 'groupid', $options, $groupid, null));
}
$table = new html_table();
$table->head = $teacher ? ['Élève', 'Travail', 'Dernier enregistrement', 'Actions'] : ['Travail', 'Dernier enregistrement', 'Actions'];
foreach ($rows as $row) {
    if (!local_pingpong_can_view_project($course, $context, $row->userid) ||
            ($groupid && !groups_is_member($groupid, $row->userid))) {
        continue;
    }
    $actions = html_writer::link(new moodle_url('/local/pingpong/download.php',
        ['courseid' => $courseid, 'id' => $row->id]), 'Télécharger (.btsim)');
    if ((int)$row->userid === (int)$USER->id && has_capability('local/pingpong:saveproject', $context)) {
        $deleteurl = new moodle_url('/local/pingpong/projects.php',
            ['courseid' => $courseid, 'deleteid' => $row->id, 'sesskey' => sesskey()]);
        $button = new single_button($deleteurl, 'Supprimer', 'post');
        $button->add_confirm_action('Supprimer définitivement cet enregistrement ?');
        $actions .= ' ' . $OUTPUT->render($button);
    }
    $data = [s($row->title), userdate($row->timemodified), $actions];
    if ($teacher) {
        $student = $DB->get_record('user', ['id' => $row->userid, 'deleted' => 0]);
        if (!$student) {
            continue;
        }
        array_unshift($data, s(fullname($student)));
    }
    $table->data[] = $data;
}
if (!empty($table->data)) {
    echo html_writer::table($table);
} else {
    echo html_writer::tag('p', 'Aucun enregistrement pour cette sélection.');
}
echo $OUTPUT->footer();
