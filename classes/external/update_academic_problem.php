<?php
namespace local_ws_activity\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

class update_academic_problem extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'Problem ID'),
            'title' => new external_value(PARAM_TEXT, 'Title of problem'),
            'problem_type' => new external_value(PARAM_ALPHANUM, 'Type (speaking, listening, homework, behavior)'),
            'status' => new external_value(PARAM_INT, 'Status (0: open, 1: resolved)'),
            'note' => new external_value(PARAM_TEXT, 'Note', VALUE_DEFAULT, ''),
            'resolution_note' => new external_value(PARAM_TEXT, 'Resolution note', VALUE_DEFAULT, ''),
        ]);
    }

    public static function execute($id, $title, $problem_type, $status, $note = '', $resolution_note = '') {
        global $DB, $USER;
        
        $params = self::validate_parameters(self::execute_parameters(), [
            'id' => $id,
            'title' => $title,
            'problem_type' => $problem_type,
            'status' => $status,
            'note' => $note,
            'resolution_note' => $resolution_note,
        ]);
        
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ws_activity:manage', $context);

        $problem = $DB->get_record('local_acad_problem', ['id' => $params['id']], '*', MUST_EXIST);

        $update = new \stdClass();
        $update->id = $problem->id;
        $update->title = $params['title'];
        $update->problem_type = $params['problem_type'];
        $update->status = $params['status'];
        $update->note = $params['note'];
        $update->resolution_note = $params['resolution_note'];
        
        $update->timemodified = time();
        $update->usermodified = $USER->id;

        $DB->update_record('local_acad_problem', $update);

        // Sync profile fields
        require_once(__DIR__ . '/../../../academic_problem/classes/manager.php');
        \local_academic_problem\manager::sync_profile_fields($problem->userid);

        return true;
    }

    public static function execute_returns() {
        return new external_value(PARAM_BOOL, 'Success flag');
    }
}
