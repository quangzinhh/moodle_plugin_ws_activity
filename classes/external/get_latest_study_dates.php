<?php

/**
 * External function to get the latest study dates for given emails.
 *
 * @package   local_ws_activity
 */

declare(strict_types=1);

namespace local_ws_activity\external;

use context_system;
use external_api;
use external_function_parameters;
use external_multiple_structure;
use external_single_structure;
use external_value;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

class get_latest_study_dates extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'emails' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Email address'),
                'List of user emails'
            ),
        ]);
    }

    public static function execute(array $emails): array {
        global $DB;

        $params = external_api::validate_parameters(self::execute_parameters(), [
            'emails' => $emails,
        ]);

        $context = context_system::instance();
        self::validate_context($context);

        $validatedemails = $params['emails'];

        if (empty($validatedemails)) {
            return [];
        }

        list($inemails, $dbparams) = $DB->get_in_or_equal($validatedemails, SQL_PARAMS_NAMED, 'email');

        // Fetch all users matching the emails
        $users = $DB->get_records_select('user', "email {$inemails}", $dbparams, '', 'id, email');
        
        if (!$users) {
            return [];
        }

        $userids = array_keys($users);
        list($inuserids, $useridparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'userid');

        // Get latest study dates
        $datesql = "
            SELECT
                u.id AS userid,
                MAX(bo.courseendtime) AS latest_study_date
            FROM {user} u
            JOIN {logstore_standard_log} l ON u.id = l.userid
            JOIN {booking_options} bo ON bo.id = l.objectid
            WHERE u.id {$inuserids}
              AND l.component = 'mod_booking'
              AND l.action = 'booked'
              AND bo.courseendtime <= UNIX_TIMESTAMP()
              AND NOT EXISTS (
                  SELECT 1
                  FROM {logstore_standard_log} l2
                  WHERE l2.component = 'mod_booking'
                    AND l2.action = 'cancelled'
                    AND l2.userid = l.userid
                    AND l2.objectid = l.objectid
                    AND l2.timecreated > l.timecreated
              )
            GROUP BY u.id
        ";
        $dates = $DB->get_records_sql($datesql, $useridparams);

        // Fetch custom profile fields (credits and credits_history)
        $customfieldsql = "
            SELECT
                d.id AS dataid,
                d.userid,
                f.shortname,
                d.data
            FROM {user_info_data} d
            JOIN {user_info_field} f ON d.fieldid = f.id
            WHERE d.userid {$inuserids}
              AND f.shortname IN ('credits', 'credits_history')
        ";
        $customfields = $DB->get_records_sql($customfieldsql, $useridparams);
        
        $userfields = [];
        foreach ($customfields as $cf) {
            if (!isset($userfields[$cf->userid])) {
                $userfields[$cf->userid] = [];
            }
            $userfields[$cf->userid][$cf->shortname] = $cf->data;
        }

        $result = [];
        foreach ($users as $user) {
            $item = [
                'email' => $user->email,
                'latest_study_date' => '',
                'credits' => $userfields[$user->id]['credits'] ?? '',
                'credits_history' => $userfields[$user->id]['credits_history'] ?? '',
            ];
            
            if (isset($dates[$user->id]) && $dates[$user->id]->latest_study_date !== null) {
                $item['latest_study_date'] = (string)$dates[$user->id]->latest_study_date;
            }
            
            $result[] = $item;
        }

        return $result;
    }

    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_single_structure([
                'email' => new external_value(PARAM_TEXT, 'Email address'),
                'latest_study_date' => new external_value(PARAM_RAW, 'Latest study date', VALUE_OPTIONAL),
                'credits' => new external_value(PARAM_RAW, 'Credits remaining', VALUE_OPTIONAL),
                'credits_history' => new external_value(PARAM_RAW, 'Credit transaction history', VALUE_OPTIONAL),
            ])
        );
    }
}
