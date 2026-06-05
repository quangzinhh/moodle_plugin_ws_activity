<?php
namespace local_ws_activity\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

class get_academic_problems_by_email extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'email' => new external_value(PARAM_EMAIL, 'User email'),
        ]);
    }

    public static function execute($email) {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), ['email' => $email]);
        
        $context = \context_system::instance();
        self::validate_context($context);

        $user = $DB->get_record('user', ['email' => $params['email'], 'deleted' => 0], '*', IGNORE_MISSING);
        if (!$user) {
            throw new \moodle_exception('invaliduser');
        }

        $sql = "SELECT p.*, cu.email as creator_email
                FROM {local_acad_problem} p
                LEFT JOIN {user} cu ON cu.id = p.createdby
                WHERE p.userid = ?
                ORDER BY p.timecreated DESC";
        $problems = $DB->get_records_sql($sql, [$user->id]);

        $results = [];
        foreach ($problems as $p) {
            $results[] = [
                'id' => (int)$p->id,
                'title' => $p->title,
                'problem_type' => $p->problem_type,
                'note' => $p->note,
                'status' => (int)$p->status,
                'resolution_note' => $p->resolution_note,
                'timecreated' => (int)$p->timecreated,
                'creator_email' => $p->creator_email ? $p->creator_email : '',
            ];
        }

        return $results;
    }

    public static function execute_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Problem ID'),
                'title' => new external_value(PARAM_TEXT, 'Title'),
                'problem_type' => new external_value(PARAM_ALPHANUM, 'Type'),
                'note' => new external_value(PARAM_TEXT, 'Note'),
                'status' => new external_value(PARAM_INT, 'Status (0: open, 1: resolved)'),
                'resolution_note' => new external_value(PARAM_TEXT, 'Resolution note'),
                'timecreated' => new external_value(PARAM_INT, 'Time created'),
                'creator_email' => new external_value(PARAM_EMAIL, 'Creator email', VALUE_OPTIONAL),
            ])
        );
    }
}
