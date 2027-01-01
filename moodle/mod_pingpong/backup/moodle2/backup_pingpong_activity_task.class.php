<?php
defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/backup_pingpong_stepslib.php');

class backup_pingpong_activity_task extends backup_activity_task {
    protected function define_my_settings() {
    }
    protected function define_my_steps() {
        $this->add_step(new backup_pingpong_activity_structure_step('pingpong_structure', 'pingpong.xml'));
    }
    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot, '/');
        $content = preg_replace('/(' . $base . '\/mod\/pingpong\/view\.php\?id=)([0-9]+)/', '$@PINGPONGVIEW*$2@$', $content);
        return preg_replace('/(' . $base . '\/mod\/pingpong\/index\.php\?id=)([0-9]+)/', '$@PINGPONGINDEX*$2@$', $content);
    }
}
