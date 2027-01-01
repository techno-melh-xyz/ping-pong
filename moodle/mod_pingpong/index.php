<?php
require_once(__DIR__ . '/../../config.php');
$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$PAGE->set_url('/mod/pingpong/index.php', ['id' => $courseid]);
$PAGE->set_context(context_course::instance($courseid));
$PAGE->set_title(get_string('modulenameplural', 'mod_pingpong'));
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'mod_pingpong'));
foreach (get_fast_modinfo($course)->get_instances_of('pingpong') as $cm) {
    if ($cm->uservisible && has_capability('mod/pingpong:view', context_module::instance($cm->id))) {
        echo html_writer::tag('p', html_writer::link(new moodle_url('/mod/pingpong/view.php', ['id' => $cm->id]), format_string($cm->name)));
    }
}
echo $OUTPUT->footer();
