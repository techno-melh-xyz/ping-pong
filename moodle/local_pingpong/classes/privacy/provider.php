<?php
namespace local_pingpong\privacy;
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
        return $collection->add_database_table('local_pingpong_projects', [
            'courseid' => 'privacy:metadata:courseid',
            'userid' => 'privacy:metadata:userid',
            'title' => 'privacy:metadata:title',
            'payload' => 'privacy:metadata:payload',
            'timecreated' => 'privacy:metadata:timecreated',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:projects');
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $contexts = new contextlist();
        $contexts->add_from_sql("SELECT DISTINCT ctx.id FROM {context} ctx
            JOIN {local_pingpong_projects} p ON p.courseid = ctx.instanceid
            WHERE ctx.contextlevel = :level AND p.userid = :userid",
            ['level' => CONTEXT_COURSE, 'userid' => $userid]);
        return $contexts;
    }

    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_COURSE) {
                continue;
            }
            $rows = $DB->get_records('local_pingpong_projects', ['userid' => $userid, 'courseid' => $context->instanceid]);
            foreach ($rows as $row) {
                writer::with_context($context)->export_data(['Ping-Pong', (string)$row->id], (object)[
                    'title' => $row->title, 'simulation' => json_decode($row->payload),
                    'created' => transform::datetime($row->timecreated),
                    'modified' => transform::datetime($row->timemodified),
                ]);
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel == CONTEXT_COURSE) {
            $DB->delete_records('local_pingpong_projects', ['courseid' => $context->instanceid]);
        }
    }

    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_COURSE) {
                $DB->delete_records('local_pingpong_projects',
                    ['courseid' => $context->instanceid, 'userid' => $contextlist->get_user()->id]);
            }
        }
    }

    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context->contextlevel == CONTEXT_COURSE) {
            $userlist->add_from_sql('userid', 'SELECT DISTINCT userid FROM {local_pingpong_projects} WHERE courseid = :courseid',
                ['courseid' => $context->instanceid]);
        }
    }

    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel == CONTEXT_COURSE) {
            foreach ($userlist->get_userids() as $userid) {
                $DB->delete_records('local_pingpong_projects', ['courseid' => $context->instanceid, 'userid' => $userid]);
            }
        }
    }
}
