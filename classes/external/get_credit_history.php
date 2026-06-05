<?php

/**
 * External function to get credit history for a list of emails.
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

class get_credit_history extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'emails' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Email address'),
                'List of user emails',
                VALUE_DEFAULT,
                []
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

        // Fetch users
        $users = $DB->get_records_select('user', "email {$inemails} AND deleted=0", $dbparams, '', 'id, email');
        
        if (empty($users)) {
            return [];
        }

        $userids = array_keys($users);
        list($inuserids, $useridparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'userid');

        $sql = "SELECT id, userid, amount, remainingamount, txntype, category, source, status, effectivetime, expirytime, note, timecreated, timemodified
                  FROM {local_credit_txn}
                 WHERE userid {$inuserids}
              ORDER BY timecreated DESC, id DESC";

        $records = $DB->get_records_sql($sql, $useridparams);

        $histories = [];
        foreach ($users as $user) {
            $histories[$user->email] = [];
        }

        foreach ($records as $record) {
            $useremail = $users[$record->userid]->email ?? '';
            if ($useremail) {
                $histories[$useremail][] = [
                    'id' => (int)$record->id,
                    'amount' => (float)$record->amount,
                    'remainingamount' => (float)$record->remainingamount,
                    'txntype' => $record->txntype ?? '',
                    'category' => $record->category ?? '',
                    'source' => $record->source ?? '',
                    'status' => $record->status ?? '',
                    'effectivetime' => $record->effectivetime ? (int)$record->effectivetime : 0,
                    'expirytime' => $record->expirytime ? (int)$record->expirytime : 0,
                    'note' => $record->note ?? '',
                    'timecreated' => (int)$record->timecreated,
                    'timemodified' => (int)$record->timemodified,
                ];
            }
        }

        $result = [];
        foreach ($histories as $email => $userhistories) {
            $result[] = [
                'email' => $email,
                'histories' => $userhistories,
            ];
        }

        return $result;
    }

    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_single_structure([
                'email' => new external_value(PARAM_TEXT, 'Email address'),
                'histories' => new external_multiple_structure(
                    new external_single_structure([
                        'id' => new external_value(PARAM_INT, 'Transaction ID'),
                        'amount' => new external_value(PARAM_FLOAT, 'Amount'),
                        'remainingamount' => new external_value(PARAM_FLOAT, 'Remaining amount'),
                        'txntype' => new external_value(PARAM_TEXT, 'Transaction type'),
                        'category' => new external_value(PARAM_TEXT, 'Category'),
                        'source' => new external_value(PARAM_TEXT, 'Source'),
                        'status' => new external_value(PARAM_TEXT, 'Status'),
                        'effectivetime' => new external_value(PARAM_INT, 'Effective time'),
                        'expirytime' => new external_value(PARAM_INT, 'Expiry time'),
                        'note' => new external_value(PARAM_TEXT, 'Note', VALUE_OPTIONAL),
                        'timecreated' => new external_value(PARAM_INT, 'Time created'),
                        'timemodified' => new external_value(PARAM_INT, 'Time modified'),
                    ])
                )
            ])
        );
    }
}
