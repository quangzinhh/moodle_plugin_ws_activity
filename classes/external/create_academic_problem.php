<?php
namespace local_ws_activity\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

class create_academic_problem extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'email' => new external_value(PARAM_EMAIL, 'User email'),
            'title' => new external_value(PARAM_TEXT, 'Title of problem'),
            'problem_type' => new external_value(PARAM_ALPHANUM, 'Type (speaking, listening, homework, behavior)'),
            'note' => new external_value(PARAM_TEXT, 'Note', VALUE_DEFAULT, ''),
            'status' => new external_value(PARAM_INT, 'Status (0: open, 1: resolved)', VALUE_DEFAULT, 0),
            'resolution_note' => new external_value(PARAM_TEXT, 'Resolution note', VALUE_DEFAULT, ''),
            'creator_email' => new external_value(PARAM_EMAIL, 'Email of creator (optional)', VALUE_DEFAULT, ''),
        ]);
    }

    public static function execute($email, $title, $problem_type, $note = '', $status = 0, $resolution_note = '', $creator_email = '') {
        global $DB, $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'email' => $email,
            'title' => $title,
            'problem_type' => $problem_type,
            'note' => $note,
            'status' => $status,
            'resolution_note' => $resolution_note,
            'creator_email' => $creator_email,
        ]);
        
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ws_activity:manage', $context);

        $user = $DB->get_record('user', ['email' => $params['email'], 'deleted' => 0], '*', IGNORE_MISSING);
        if (!$user) {
            throw new \moodle_exception('invaliduser');
        }

        $creator_id = $USER->id;
        if (!empty($params['creator_email'])) {
            $creator = $DB->get_record('user', ['email' => $params['creator_email'], 'deleted' => 0]);
            if ($creator) {
                $creator_id = $creator->id;
            }
        }

        $record = new \stdClass();
        $record->userid = $user->id;
        $record->title = $params['title'];
        $record->problem_type = $params['problem_type'];
        $record->note = $params['note'];
        $record->status = $params['status'];
        $record->resolution_note = $params['resolution_note'];
        $record->timecreated = time();
        $record->createdby = $creator_id;
        $record->timemodified = time();
        $record->usermodified = $USER->id;

        $record->id = $DB->insert_record('local_acad_problem', $record);

        // Sync profile fields
        require_once(__DIR__ . '/../../../academic_problem/classes/manager.php');
        \local_academic_problem\manager::sync_profile_fields($record->userid);

        return $record->id;
    }

    public static function execute_returns() {
        return new external_value(PARAM_INT, 'The new problem ID');
    }
}
