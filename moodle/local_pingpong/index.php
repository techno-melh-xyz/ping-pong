<?php
require_once(__DIR__ . '/../../config.php');
$courseid = optional_param('courseid', 0, PARAM_INT);
require_login();
if (isguestuser()) {
    throw new moodle_exception('noguest');
}
$PAGE->set_url('/local/pingpong/index.php', $courseid ? ['courseid' => $courseid] : []);
$PAGE->set_title(get_string('pluginname', 'local_pingpong'));
if (!$courseid) {
    $PAGE->set_context(context_system::instance());
    $PAGE->set_heading('Cours de technologie');
    echo $OUTPUT->header();
    echo $OUTPUT->heading('Choisir un cours pour Ping-Pong');
    foreach (enrol_get_my_courses() as $course) {
        echo html_writer::tag('p', html_writer::link(new moodle_url('/local/pingpong/index.php',
            ['courseid' => $course->id]), format_string($course->fullname)));
    }
    echo html_writer::tag('p', 'Si un cours administré ne figure pas ici, ouvrez-le dans Moodle et choisissez Leçons réseau Ping-Pong dans sa navigation.');
    echo $OUTPUT->footer();
    exit;
}
$course = get_course($courseid);
require_login($course);
if ($courseid <= SITEID) {
    throw new moodle_exception('invalidcourseid');
}
$context = context_course::instance($courseid);
$PAGE->set_context($context);
$PAGE->set_heading(format_string($course->fullname));
$canedit = has_capability('local/pingpong:manage', $context);
if (!$canedit && !has_capability('local/pingpong:viewprojects', $context) && !is_enrolled($context, $USER, '', true)) {
    throw new moodle_exception('nopermissions');
}
$params = ['courseid' => $courseid];
if (!$canedit) {
    $params['published'] = 1;
}
$rows = $DB->get_records('local_pingpong_lessons', $params, 'sortorder ASC, id ASC');
echo $OUTPUT->header();
echo $OUTPUT->heading('Sommaire des leçons Ping-Pong');
echo html_writer::tag('p', html_writer::link(new moodle_url('https://ping-pong.techno-melh.xyz/',
    ['moodlecourse' => $courseid, 'lang' => 'fr']), 'Ouvrir le cours dans Ping-Pong', ['class' => 'btn btn-primary']));
if (has_capability('local/pingpong:viewprojects', $context) || has_capability('local/pingpong:saveproject', $context)) {
    echo html_writer::tag('p', html_writer::link(new moodle_url('/local/pingpong/projects.php',
        ['courseid' => $courseid]), has_capability('local/pingpong:viewprojects', $context) ?
        'Travaux Ping-Pong des élèves' : 'Mes enregistrements Ping-Pong', ['class' => 'btn btn-secondary']));
}
if ($canedit) {
    echo html_writer::tag('p', html_writer::link(new moodle_url('/local/pingpong/edit.php',
        ['courseid' => $courseid]), 'Ajouter une leçon', ['class' => 'btn btn-secondary']));
}
if (!$rows) {
    echo html_writer::tag('p', 'Aucune leçon disponible.');
} else {
    $table = new html_table();
    $table->head = $canedit ? ['Position', 'Titre', 'Publication', 'Actions'] : ['Titre'];
    foreach ($rows as $row) {
        $url = new moodle_url('https://ping-pong.techno-melh.xyz/',
            ['moodlecourse' => $courseid, 'lang' => 'fr', 'lesson' => 'moodle-' . $row->id . '.html']);
        $title = $row->published ? html_writer::link($url, s($row->title)) : s($row->title);
        if (!$canedit) {
            $table->data[] = [$title];
            continue;
        }
        $edit = html_writer::link(new moodle_url('/local/pingpong/edit.php',
            ['courseid' => $courseid, 'id' => $row->id]), 'Modifier');
        $deleteurl = new moodle_url('/local/pingpong/delete.php',
            ['courseid' => $courseid, 'id' => $row->id, 'sesskey' => sesskey()]);
        $button = new single_button($deleteurl, 'Supprimer', 'post');
        $button->add_confirm_action('Supprimer définitivement cette leçon ?');
        $table->data[] = [(int)$row->sortorder, $title, $row->published ? 'Publiée' : 'Brouillon',
            $edit . ' ' . $OUTPUT->render($button)];
    }
    echo html_writer::table($table);
}
echo $OUTPUT->footer();
