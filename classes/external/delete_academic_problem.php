<?php
namespace local_ws_activity\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

class delete_academic_problem extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'Problem ID'),
        ]);
    }

    public static function execute($id) {
        global $DB;
        
        $params = self::validate_parameters(self::execute_parameters(), [
            'id' => $id,
        ]);
        
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ws_activity:manage', $context);

        $problem = $DB->get_record('local_acad_problem', ['id' => $params['id']]);
        if (!$problem) {
            return false;
        }

        $DB->delete_records('local_acad_problem', ['id' => $problem->id]);

        // Sync profile fields
        require_once(__DIR__ . '/../../../academic_problem/classes/manager.php');
        \local_academic_problem\manager::sync_profile_fields($problem->userid);

        return true;
    }

    public static function execute_returns() {
        return new external_value(PARAM_BOOL, 'Success flag');
    }
}
