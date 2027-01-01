<?php
defined('MOODLE_INTERNAL') || die();

class restore_pingpong_activity_structure_step extends restore_activity_structure_step {
    protected function define_structure() {
        $paths = [new restore_path_element('pingpong', '/activity/pingpong')];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('pingpong_project', '/activity/pingpong/projects/project');
            $paths[] = new restore_path_element('pingpong_grade', '/activity/pingpong/assessments/assessment');
        }
        return $this->prepare_activity_structure($paths);
    }
    protected function process_pingpong($data) {
        global $DB;
        $record = (object)$data;
        unset($record->id);
        $record->course = $this->get_courseid();
        $newid = $DB->insert_record('pingpong', $record);
        $this->apply_activity_instance($newid);
    }
    protected function process_pingpong_project($data) {
        global $DB;
        $record = (object)$data;
        unset($record->id);
        $record->pingpongid = $this->get_new_parentid('pingpong');
        $record->userid = $this->get_mappingid('user', $record->userid);
        if ($record->userid) {
            $DB->insert_record('pingpong_projects', $record);
        }
    }
    protected function process_pingpong_grade($data) {
        global $DB;
        $record = (object)$data;
        unset($record->id);
        $record->pingpongid = $this->get_new_parentid('pingpong');
        $record->userid = $this->get_mappingid('user', $record->userid);
        if ($record->userid) {
            $DB->insert_record('pingpong_grades', $record);
        }
    }
    protected function after_execute() {
        $this->add_related_files('mod_pingpong', 'intro', null);
    }
}
