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
];

$services = [
    'WS Activity API' => [
        'functions' => [
            'local_ws_activity_create_url',
            'local_ws_activity_create_section',
            'local_ws_activity_get_latest_study_dates'
        ],
        'restrictedusers' => 0,
        'enabled' => 1,
        'shortname' => 'ws_activity_api'
    ],
];
