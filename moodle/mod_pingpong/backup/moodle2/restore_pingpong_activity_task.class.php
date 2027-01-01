<?php
defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/restore_pingpong_stepslib.php');

class restore_pingpong_activity_task extends restore_activity_task {
    protected function define_my_settings() {
    }
    protected function define_my_steps() {
        $this->add_step(new restore_pingpong_activity_structure_step('pingpong_structure', 'pingpong.xml'));
    }
    public static function define_decode_contents() {
        return [new restore_decode_content('pingpong', ['intro', 'markdown', 'criteria'], 'pingpong')];
    }
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('PINGPONGVIEW', '/mod/pingpong/view.php?id=$1', 'course_module'),
            new restore_decode_rule('PINGPONGINDEX', '/mod/pingpong/index.php?id=$1', 'course'),
        ];
    }
    public static function define_restore_log_rules() {
        return [];
    }
    public static function define_restore_log_rules_for_course() {
        return [];
    }
}
