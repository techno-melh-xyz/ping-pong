<?php
defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/course/moodleform_mod.php');
require_once(__DIR__ . '/locallib.php');

class mod_pingpong_mod_form extends moodleform_mod {
    public function definition() {
        global $DB, $PAGE, $COURSE;
        $mform = $this->_form;
        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => 64, 'maxlength' => 255]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'server');
        $this->standard_intro_elements(get_string('instructions', 'mod_pingpong'));

        $mform->addElement('header', 'lessonheader', get_string('lessonheader', 'mod_pingpong'));
        $options = [0 => get_string('ownlesson', 'mod_pingpong')];
        foreach ($DB->get_records('local_pingpong_lessons', ['courseid' => $COURSE->id], 'sortorder ASC,id ASC', 'id,title,published') as $lesson) {
            if ($lesson->published || has_capability('local/pingpong:manage', context_course::instance($COURSE->id))) {
                $options[$lesson->id] = format_string($lesson->title) . ($lesson->published ? '' : ' (brouillon)');
            }
        }
        $mform->addElement('select', 'lessonid', get_string('librarylesson', 'mod_pingpong'), $options);
        $mform->setDefault('lessonid', 0);
        $mform->addElement('static', 'libraryhelp', '', get_string('libraryhelp', 'mod_pingpong'));
        $buttons = [];
        foreach (['sim' => 'Simulation', 'goal' => 'Objectif', 'tip' => 'Conseil', 'quiz' => 'QCM', 'evaluate' => 'Vérifier'] as $type => $label) {
            $buttons[] = html_writer::tag('button', s($label), ['type' => 'button', 'class' => 'btn btn-secondary btn-sm m-1', 'data-pingpong-insert' => $type]);
        }
        $mform->addElement('static', 'toolbar', get_string('insertblock', 'mod_pingpong'), implode(' ', $buttons));
        $mform->addElement('textarea', 'markdown', get_string('markdown', 'mod_pingpong'),
            ['rows' => 18, 'cols' => 80, 'style' => 'font-family:monospace;width:100%;max-width:100%']);
        $mform->setType('markdown', PARAM_RAW);
        $mform->hideIf('markdown', 'lessonid', 'neq', 0);
        $mform->hideIf('toolbar', 'lessonid', 'neq', 0);
        $mform->setDefault('markdown', ":::goal\nConstruire et tester un réseau.\n:::\n\n:::sim\nempty\n:::\n");
        $mform->addElement('filepicker', 'startfile', get_string('startfile', 'mod_pingpong'), null,
            ['accepted_types' => ['.json', '.btsim'], 'maxbytes' => PINGPONG_MAX_BYTES]);
        $mform->addElement('advcheckbox', 'clearstartscene', get_string('clearstartscene', 'mod_pingpong'));
        $mform->addElement('static', 'filehelp', '', get_string('filehelp', 'mod_pingpong'));
        $mform->addElement('textarea', 'criteria', get_string('criteria', 'mod_pingpong'), ['rows' => 6, 'cols' => 65]);
        $mform->setType('criteria', PARAM_RAW);
        $mform->addElement('text', 'grade', get_string('maxgrade', 'mod_pingpong'), ['size' => 5]);
        $mform->setType('grade', PARAM_INT);
        $mform->setDefault('grade', 20);
        $mform->addRule('grade', null, 'required', null, 'server');
        $PAGE->requires->js(new moodle_url('/local/pingpong/editor.js'));
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    public function validation($data, $files) {
        global $DB, $COURSE;
        $errors = parent::validation($data, $files);
        if (!empty($data['lessonid']) && !pingpong_library_lesson((int)$COURSE->id, (int)$data['lessonid'])) {
            $errors['lessonid'] = get_string('invalidlesson', 'mod_pingpong');
        }
        if (strlen((string)$data['markdown']) > 200000 || strlen((string)$data['criteria']) > 20000) {
            $errors['markdown'] = get_string('invalidsettings', 'mod_pingpong');
        }
        if ($data['grade'] < 0 || $data['grade'] > 100) {
            $errors['grade'] = get_string('invalidsettings', 'mod_pingpong');
        }
        if (!empty($data['instance'])) {
            $old = $DB->get_record('pingpong', ['id' => $data['instance'], 'course' => $COURSE->id]);
            if ($old && (int)$old->grade !== (int)$data['grade'] &&
                    $DB->record_exists('pingpong_grades', ['pingpongid' => $old->id])) {
                $errors['grade'] = get_string('grademaxlocked', 'mod_pingpong');
            }
        }
        try {
            pingpong_draft_scene((int)($data['startfile'] ?? 0));
        } catch (\Throwable $e) {
            $errors['startfile'] = get_string('invalidscene', 'mod_pingpong');
        }
        return $errors;
    }
}
