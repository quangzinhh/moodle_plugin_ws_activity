<?php

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ws_activity_create_url' => [
        'classname' => 'local_ws_activity\\external\\create_url',
        'description' => 'Create a URL resource in a course',
        'type' => 'write',
        'capabilities' => 'local/ws_activity:manage',
        'ajax' => false,
    ],
    'local_ws_activity_create_section' => [
        'classname' => 'local_ws_activity\\external\\create_section',
        'description' => 'Create a course section at the end',
        'type' => 'write',
        'capabilities' => 'local/ws_activity:manage',
        'ajax' => false,
    ],
    'local_ws_activity_get_latest_study_dates' => [
        'classname' => 'local_ws_activity\\external\\get_latest_study_dates',
        'description' => 'Get latest study dates for a list of emails',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => false,
    ],
    'local_ws_activity_get_topup_credit_history' => [
        'classname' => 'local_ws_activity\\external\\get_topup_credit_history',
        'description' => 'Get topup credit history with expiry dates for a user by email',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => false,
    ],
    'local_ws_activity_get_credit_history' => [
        'classname' => 'local_ws_activity\\external\\get_credit_history',
        'description' => 'Get credit history for a list of emails',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => false,
    ],
    'local_ws_activity_get_academic_problem_status_by_emails' => [
        'classname' => 'local_ws_activity\\external\\get_academic_problem_status_by_emails',
        'description' => 'Get academic problem status for a list of emails',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => false,
    ],
    'local_ws_activity_get_academic_problems_by_email' => [
        'classname' => 'local_ws_activity\\external\\get_academic_problems_by_email',
        'description' => 'Get all academic problems for a user by email',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => false,
    ],
    'local_ws_activity_create_academic_problem' => [
        'classname' => 'local_ws_activity\\external\\create_academic_problem',
        'description' => 'Create a new academic problem',
        'type' => 'write',
        'capabilities' => 'local/ws_activity:manage',
        'ajax' => false,
    ],
    'local_ws_activity_update_academic_problem' => [
        'classname' => 'local_ws_activity\\external\\update_academic_problem',
        'description' => 'Update an academic problem',
        'type' => 'write',
        'capabilities' => 'local/ws_activity:manage',
        'ajax' => false,
    ],
    'local_ws_activity_delete_academic_problem' => [
        'classname' => 'local_ws_activity\\external\\delete_academic_problem',
        'description' => 'Delete an academic problem',
        'type' => 'write',
        'capabilities' => 'local/ws_activity:manage',
        'ajax' => false,
    ],
    'local_ws_activity_get_credit_consumption_rate' => [
        'classname' => 'local_ws_activity\\external\\get_credit_consumption_rate',
        'description' => 'Get credit consumption rate for users between two months',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => false,
    ],
];

$services = [
    'WS Activity API' => [
        'functions' => [
            'local_ws_activity_create_url',
            'local_ws_activity_create_section',
            'local_ws_activity_get_latest_study_dates',
            'local_ws_activity_get_topup_credit_history',
            'local_ws_activity_get_credit_history',
            'local_ws_activity_get_academic_problem_status_by_emails',
            'local_ws_activity_get_academic_problems_by_email',
            'local_ws_activity_create_academic_problem',
            'local_ws_activity_update_academic_problem',
            'local_ws_activity_delete_academic_problem',
            'local_ws_activity_get_credit_consumption_rate',
        ],
        'restrictedusers' => 0,
        'enabled' => 1,
        'shortname' => 'ws_activity_api'
    ],
];
