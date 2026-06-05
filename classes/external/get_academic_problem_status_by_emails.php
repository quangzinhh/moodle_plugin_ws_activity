<?php
namespace local_ws_activity\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

class get_academic_problem_status_by_emails extends external_api {
    public static function execute_parameters() {
        return new external_function_parameters([
            'emails' => new external_multiple_structure(
                new external_value(PARAM_EMAIL, 'User email')
            ),
        ]);
    }

    public static function execute($emails) {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), ['emails' => $emails]);
        
        $context = \context_system::instance();
        self::validate_context($context);

        $results = [];
        if (empty($params['emails'])) {
            return $results;
        }

        list($in, $inparams) = $DB->get_in_or_equal($params['emails'], SQL_PARAMS_NAMED);
        
        $sql = "SELECT u.email, u.id as userid,
                       COUNT(p.id) as total_problems,
                       SUM(CASE WHEN p.status = 0 THEN 1 ELSE 0 END) as open_problems
                FROM {user} u
                LEFT JOIN {local_acad_problem} p ON p.userid = u.id
                WHERE u.email $in AND u.deleted = 0
                GROUP BY u.email, u.id";
                
        $records = $DB->get_records_sql($sql, $inparams);
        
        foreach ($params['emails'] as $email) {
            $record = null;
            foreach ($records as $r) {
                if (strtolower($r->email) === strtolower($email)) {
                    $record = $r;
                    break;
                }
            }
            
            if ($record) {
                $total = (int)$record->total_problems;
                $open = (int)$record->open_problems;
                $results[] = [
                    'email' => $record->email,
                    'has_problem' => $open > 0,
                    'total_problems' => $total,
                    'open_problems' => $open
                ];
            } else {
                $results[] = [
                    'email' => $email,
                    'has_problem' => false,
                    'total_problems' => 0,
                    'open_problems' => 0
                ];
            }
        }

        return $results;
    }

    public static function execute_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'email' => new external_value(PARAM_EMAIL, 'User email'),
                'has_problem' => new external_value(PARAM_BOOL, 'Has any open problems'),
                'total_problems' => new external_value(PARAM_INT, 'Total problems count'),
                'open_problems' => new external_value(PARAM_INT, 'Open problems count'),
            ])
        );
    }
}
