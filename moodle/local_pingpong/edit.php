<?php
require_once(__DIR__ . '/../../config.php');
$courseid = required_param('courseid', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);
$course = get_course($courseid);
require_login($course);
if ($courseid <= SITEID || isguestuser()) {
    throw new moodle_exception('invalidcourseid');
}
$context = context_course::instance($courseid);
require_capability('local/pingpong:manage', $context);
$back = new moodle_url('/local/pingpong/index.php', ['courseid' => $courseid]);
$PAGE->set_url('/local/pingpong/edit.php', ['courseid' => $courseid, 'id' => $id]);
$PAGE->set_context($context);
$PAGE->set_title('Éditer une leçon Ping-Pong');
$PAGE->set_heading(format_string($course->fullname));
$PAGE->requires->js(new moodle_url('/local/pingpong/editor.js'));
$record = $id ? $DB->get_record('local_pingpong_lessons', ['id' => $id, 'courseid' => $courseid], '*', MUST_EXIST) :
    (object)['id' => 0, 'courseid' => $courseid, 'sortorder' => 10, 'published' => 0, 'title' => '', 'markdown' => ''];
$form = new \local_pingpong\form\lesson($PAGE->url);
$form->set_data($record);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    // Use the authorized URL course/id, never trust submitted hidden fields.
    require_sesskey();
    $record->title = trim($data->title);
    $record->markdown = $data->markdown;
    $record->sortorder = (int)$data->sortorder;
    $record->published = empty($data->published) ? 0 : 1;
    if ($id) {
        $DB->update_record('local_pingpong_lessons', $record);
    } else {
        unset($record->id);
        $DB->insert_record('local_pingpong_lessons', $record);
    }
    redirect($back);
}
echo $OUTPUT->header();
echo $OUTPUT->heading('Éditer une leçon Ping-Pong');
$form->display();
echo $OUTPUT->footer();
