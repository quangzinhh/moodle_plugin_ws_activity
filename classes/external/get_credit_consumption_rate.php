<?php

/**
 * External function to get credit consumption rate.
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

class get_credit_consumption_rate extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'start_time' => new external_value(PARAM_INT, 'Start time (timestamp) of the period (Month A)'),
            'end_time' => new external_value(PARAM_INT, 'End time (timestamp) of the period (Month B)'),
            'emails' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Email address'),
                'List of user emails (optional). If empty, calculates for all users.',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    public static function execute(int $start_time, int $end_time, array $emails = []): array {
        global $DB;

        $params = external_api::validate_parameters(self::execute_parameters(), [
            'start_time' => $start_time,
            'end_time' => $end_time,
            'emails' => $emails,
        ]);

        $context = context_system::instance();
        self::validate_context($context);

        $validatedemails = $params['emails'];
        $starttime = $params['start_time'];
        $endtime = $params['end_time'];

        $useridssql = "";
        $useridsparams = [];

        if (!empty($validatedemails)) {
            list($inemails, $dbparams) = $DB->get_in_or_equal($validatedemails, SQL_PARAMS_NAMED, 'email');
            $users = $DB->get_records_select('user', "email {$inemails} AND deleted=0", $dbparams, '', 'id');
            if (empty($users)) {
                return [
                    'expected_credit' => 0.0,
                    'consumed_credit' => 0.0,
                    'rate' => 0.0,
                ];
            }
            $userids = array_keys($users);
            list($useridssql, $useridsparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'userid');
        }

        // Generate target months based on start_time and end_time
        $target_months = [];
        $target_current = new \DateTime();
        $target_current->setTimestamp($starttime);
        $target_current->setDate((int)$target_current->format('Y'), (int)$target_current->format('m'), 1);
        $m_end = (new \DateTime())->setTimestamp($endtime)->format('Y-m');

        while ($target_current->format('Y-m') <= $m_end) {
            $target_months[] = $target_current->format('Y-m');
            $target_current->modify('+1 month');
        }
        $target_months = array_unique($target_months);

        // 1. Calculate Expected Credit
        $topupsql = "SELECT id, amount, effectivetime, expirytime 
                       FROM {local_credit_txn}
                      WHERE txntype = 'topup'
                        AND expirytime IS NOT NULL
                        AND expirytime > 0";
        if (!empty($useridssql)) {
            $topupsql .= " AND userid {$useridssql}";
        }

        $topup_records = $DB->get_records_sql($topupsql, $useridsparams);
        $expected_credit = 0.0;

        foreach ($topup_records as $record) {
            $amount = (float)$record->amount;
            $eff_time = (int)$record->effectivetime;
            $exp_time = (int)$record->expirytime;

            if ($eff_time >= $exp_time || $exp_time == 0) {
                continue;
            }

            $start_y = (int)date('Y', $eff_time);
            $start_m = (int)date('m', $eff_time);
            $end_y = (int)date('Y', $exp_time);
            $end_m = (int)date('m', $exp_time);

            $months_count = (($end_y - $start_y) * 12) + ($end_m - $start_m);
            if ($months_count <= 0) {
                $months_count = 1;
            }

            $current = new \DateTime();
            $current->setTimestamp($eff_time);
            $current->setDate((int)$current->format('Y'), (int)$current->format('m'), 1);

            $covered_months = [];
            for ($i = 0; $i < $months_count; $i++) {
                $covered_months[] = $current->format('Y-m');
                $current->modify('+1 month');
            }

            if ($months_count > 0) {
                $monthly_expected = $amount / $months_count;
                foreach ($covered_months as $m) {
                    if (in_array($m, $target_months)) {
                        $expected_credit += $monthly_expected;
                    }
                }
            }
        }

        // 2. Calculate Actual Consumed Credit
        // Notice we query between starttime and endtime exactly.
        $consumesql = "SELECT id, txntype, amount 
                         FROM {local_credit_txn}
                        WHERE timecreated >= :starttime 
                          AND timecreated <= :endtime
                          AND txntype IN ('deduct', 'refund', 'consume')";
        
        $consumeparams = array_merge($useridsparams, [
            'starttime' => $starttime,
            'endtime' => $endtime
        ]);

        if (!empty($useridssql)) {
            $consumesql .= " AND userid {$useridssql}";
        }

        $consume_records = $DB->get_records_sql($consumesql, $consumeparams);
        $consumed_credit = 0.0;
        
        foreach ($consume_records as $record) {
            $amount = (float)$record->amount;
            if ($record->txntype === 'refund') {
                $consumed_credit -= abs($amount);
            } else {
                // assume deduct or consume
                $consumed_credit += abs($amount);
            }
        }

        // 3. Calculate Rate
        $rate = 0.0;
        if ($expected_credit > 0) {
            $rate = $consumed_credit / $expected_credit;
        }

        return [
            'expected_credit' => round($expected_credit, 2),
            'consumed_credit' => round($consumed_credit, 2),
            'rate' => round($rate, 4),
        ];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'expected_credit' => new external_value(PARAM_FLOAT, 'Total expected credit consumption'),
            'consumed_credit' => new external_value(PARAM_FLOAT, 'Total actual credit consumed (minus refunds)'),
            'rate' => new external_value(PARAM_FLOAT, 'Consumption rate (consumed_credit / expected_credit)'),
        ]);
    }
}
