<?php
defined('MOODLE_INTERNAL') || die();

class backup_pingpong_activity_structure_step extends backup_activity_structure_step {
    protected function define_structure() {
        $activity = new backup_nested_element('pingpong', ['id'], [
            'name', 'intro', 'introformat', 'markdown', 'criteria', 'startscene', 'grade', 'timecreated', 'timemodified',
        ]);
        $projects = new backup_nested_element('projects');
        $project = new backup_nested_element('project', ['id'], ['userid', 'title', 'payload', 'timecreated', 'timemodified']);
        $grades = new backup_nested_element('assessments');
        $grade = new backup_nested_element('assessment', ['id'], ['userid', 'grade', 'feedback', 'timemodified']);
        $activity->add_child($projects);
        $projects->add_child($project);
        $activity->add_child($grades);
        $grades->add_child($grade);
        $activity->set_source_table('pingpong', ['id' => backup::VAR_ACTIVITYID]);
        if ($this->get_setting_value('userinfo')) {
            $project->set_source_table('pingpong_projects', ['pingpongid' => '../../id']);
            $grade->set_source_table('pingpong_grades', ['pingpongid' => '../../id']);
        }
        $project->annotate_ids('user', 'userid');
        $grade->annotate_ids('user', 'userid');
        $activity->annotate_files('mod_pingpong', 'intro', null);
        return $this->prepare_activity_structure($activity);
    }
}
