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

        // Get latest study dates – only sessions the user actually attended (TA marked status=1).
        // Uses booking_answers (latest record per userid+optionid) joined with the last log entry
        // to ensure the booking was not cancelled, mirroring the attendance-check SQL reference.
        $datesql = "
            SELECT
                u.id           AS userid,
                MAX(bo.courseendtime) AS latest_study_date
            FROM {user} u

            -- Latest booking_answers row per (userid, optionid)
            JOIN (
                SELECT x.*
                FROM {booking_answers} x
                JOIN (
                    SELECT userid, optionid, MAX(timemodified) AS max_timemodified
                    FROM {booking_answers}
                    GROUP BY userid, optionid
                ) m ON m.userid          = x.userid
                    AND m.optionid        = x.optionid
                    AND m.max_timemodified = x.timemodified
            ) ba ON ba.userid = u.id

            JOIN {booking_options} bo ON bo.id = ba.optionid

            -- Last logstore event (booked or cancelled) per (affecteduser, optionid)
            JOIN (
                SELECT l2.affecteduserid, l2.optionid, l2.eventname
                FROM (
                    SELECT
                        COALESCE(NULLIF(l.relateduserid, 0), l.userid) AS affecteduserid,
                        l.objectid                                     AS optionid,
                        MAX(l.timecreated)                             AS maxtime
                    FROM {logstore_standard_log} l
                    WHERE l.component = 'mod_booking'
                      AND l.objectid IS NOT NULL
                      AND (l.eventname LIKE '%booked%' OR l.eventname LIKE '%cancel%')
                    GROUP BY
                        COALESCE(NULLIF(l.relateduserid, 0), l.userid),
                        l.objectid
                ) mx
                JOIN (
                    SELECT
                        COALESCE(NULLIF(relateduserid, 0), userid) AS affecteduserid,
                        objectid                                   AS optionid,
                        timecreated,
                        eventname
                    FROM {logstore_standard_log}
                    WHERE component = 'mod_booking'
                      AND objectid IS NOT NULL
                      AND (eventname LIKE '%booked%' OR eventname LIKE '%cancel%')
                ) l2 ON l2.affecteduserid = mx.affecteduserid
                     AND l2.optionid      = mx.optionid
                     AND l2.timecreated   = mx.maxtime
            ) lastlog ON lastlog.affecteduserid = u.id
                      AND lastlog.optionid      = ba.optionid

            WHERE u.id {$inuserids}
              AND bo.courseendtime <= UNIX_TIMESTAMP()
              -- Last event must be a booking (not a cancellation)
              AND lastlog.eventname LIKE '%booked%'
              -- TA confirmed attendance (status 1 = Complete)
              AND ba.status = 1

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
