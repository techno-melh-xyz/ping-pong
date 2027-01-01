<?php
namespace mod_pingpong;
defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/pingpong/locallib.php');

/**
 * @covers ::pingpong_validate_scene
 */
final class scene_test extends \basic_testcase {
    public function test_scene_validation(): void {
        $this->assertTrue(pingpong_validate_scene('{"version":7,"objects":[{"type":"Computer"}]}'));
        $this->assertFalse(pingpong_validate_scene('{"version":7,"objects":[null]}'));
        $this->assertFalse(pingpong_validate_scene('{"objects":[]}'));
        $this->assertFalse(pingpong_validate_scene('{"version":7,"objects":{}}'));
        $this->assertFalse(pingpong_validate_scene(str_repeat('x', PINGPONG_MAX_BYTES + 1)));
    }
}
