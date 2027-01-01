<?php
namespace local_pingpong\form;
defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');

class lesson extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'title', 'Titre', ['size' => 60, 'maxlength' => 255]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'server');
        $mform->addElement('text', 'sortorder', 'Position dans le sommaire', ['size' => 5]);
        $mform->setType('sortorder', PARAM_INT);
        $mform->setDefault('sortorder', 10);
        $mform->addElement('advcheckbox', 'published', 'Publier pour les élèves');
        $mform->setDefault('published', 0);
        // Markdown must not pass through TinyMCE's HTML conversion.
        // This is a Moodle-native form/editor with a plain source field.
        $buttons = [];
        foreach (['sim' => 'Simulation', 'goal' => 'Objectif', 'tip' => 'Conseil', 'quiz' => 'QCM', 'evaluate' => 'Vérifier'] as $type => $label) {
            $buttons[] = \html_writer::tag('button', s($label), ['type' => 'button', 'class' => 'btn btn-secondary btn-sm m-1', 'data-pingpong-insert' => $type]);
        }
        $mform->addElement('static', 'toolbar', 'Insérer un bloc', implode(' ', $buttons));
        $mform->addElement('textarea', 'markdown', 'Leçon (Markdown)', ['rows' => 24, 'cols' => 90,
            'style' => 'font-family:monospace;width:100%;max-width:100%']);
        $mform->setType('markdown', PARAM_RAW);
        $mform->addRule('markdown', null, 'required', null, 'server');
        $example = "# Titre\n\n:::sim\nurl=/sims/lesson-1.2.3.btsim\n:::\n\n:::goal\nRelier deux ordinateurs.\n:::\n\n:::tip À retenir\nPing vérifie la connexion.\n:::\n\n:::quiz mc\nLequel est un protocole ?\n- [x] ICMP\n- [ ] Clavier\n:::\n\n:::evaluate\nVérifier les réponses\n:::";
        $mform->addElement('static', 'syntax', 'Exemple de syntaxe', \html_writer::tag('pre', s($example)));
        $this->add_action_buttons(true, 'Enregistrer la leçon');
    }
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (trim($data['title']) === '' || \core_text::strlen($data['title']) > 255) {
            $errors['title'] = 'Le titre doit contenir de 1 à 255 caractères.';
        }
        if ($data['sortorder'] < 0 || $data['sortorder'] > 999999) {
            $errors['sortorder'] = 'Choisissez une position entre 0 et 999999.';
        }
        if (trim($data['markdown']) === '' || strlen($data['markdown']) > 200000) {
            $errors['markdown'] = 'Leçon vide ou supérieure à 200 ko.';
        }
        return $errors;
    }
}
