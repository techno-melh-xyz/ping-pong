<?php
namespace mod_pingpong\privacy;
defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\writer;
use core_privacy\local\request\transform;

class provider implements \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('pingpong_projects', [
            'pingpongid' => 'privacy:metadata:activity', 'userid' => 'privacy:metadata:userid',
            'title' => 'privacy:metadata:title', 'payload' => 'privacy:metadata:payload',
            'timecreated' => 'privacy:metadata:timecreated', 'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:projects');
        $collection->add_database_table('pingpong_grades', [
            'pingpongid' => 'privacy:metadata:activity', 'userid' => 'privacy:metadata:userid',
            'grade' => 'privacy:metadata:grade', 'feedback' => 'privacy:metadata:feedback',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:grades');
        $collection->link_subsystem('core_grades', 'privacy:metadata:grades');
        return $collection;
    }

    private static function activityid(\context $context): int {
        global $DB;
        if ($context->contextlevel != CONTEXT_MODULE) {
            return 0;
        }
        $sql = "SELECT cm.instance FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module
                WHERE cm.id = :cmid AND m.name = :modname";
        return (int)$DB->get_field_sql($sql, ['cmid' => $context->instanceid, 'modname' => 'pingpong']);
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $contexts = new contextlist();
        foreach (['pingpong_projects', 'pingpong_grades'] as $table) {
            $contexts->add_from_sql("SELECT DISTINCT ctx.id FROM {context} ctx
                JOIN {course_modules} cm ON cm.id = ctx.instanceid
                JOIN {modules} m ON m.id = cm.module
                JOIN {" . $table . "} p ON p.pingpongid = cm.instance
                WHERE ctx.contextlevel = :level AND m.name = :modname AND p.userid = :userid",
                ['level' => CONTEXT_MODULE, 'modname' => 'pingpong', 'userid' => $userid]);
        }
        return $contexts;
    }

    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            $id = self::activityid($context);
            if (!$id) {
                continue;
            }
            $params = ['pingpongid' => $id, 'userid' => $contextlist->get_user()->id];
            foreach ($DB->get_records('pingpong_projects', $params) as $row) {
                writer::with_context($context)->export_data(['Ping-Pong', 'Simulations', (string)$row->id], (object)[
                    'title' => $row->title, 'simulation' => json_decode($row->payload),
                    'created' => transform::datetime($row->timecreated), 'modified' => transform::datetime($row->timemodified),
                ]);
            }
            if ($grade = $DB->get_record('pingpong_grades', $params)) {
                writer::with_context($context)->export_data(['Ping-Pong', 'Grade'], (object)[
                    'grade' => $grade->grade, 'feedback' => $grade->feedback,
                    'modified' => transform::datetime($grade->timemodified),
                ]);
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($id = self::activityid($context)) {
            foreach (['pingpong_projects', 'pingpong_grades'] as $table) {
                $DB->delete_records($table, ['pingpongid' => $id]);
            }
        }
    }

    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($id = self::activityid($context)) {
                foreach (['pingpong_projects', 'pingpong_grades'] as $table) {
                    $DB->delete_records($table, ['pingpongid' => $id, 'userid' => $contextlist->get_user()->id]);
                }
            }
        }
    }

    public static function get_users_in_context(userlist $userlist) {
        if ($id = self::activityid($userlist->get_context())) {
            foreach (['pingpong_projects', 'pingpong_grades'] as $table) {
                $userlist->add_from_sql('userid', 'SELECT DISTINCT userid FROM {' . $table . '} WHERE pingpongid = :id', ['id' => $id]);
            }
        }
    }

    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        if ($id = self::activityid($userlist->get_context())) {
            foreach ($userlist->get_userids() as $userid) {
                foreach (['pingpong_projects', 'pingpong_grades'] as $table) {
                    $DB->delete_records($table, ['pingpongid' => $id, 'userid' => $userid]);
                }
            }
        }
    }
}
