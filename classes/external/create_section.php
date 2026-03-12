<?php

/**
 * External function to create a course section at the end.
 *
 * @package   local_ws_activity
 */

declare(strict_types=1);

namespace local_ws_activity\external;

use context_course;
use external_api;
use external_function_parameters;
use external_single_structure;
use external_value;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/course/lib.php');

class create_section extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID', VALUE_REQUIRED),
            'name' => new external_value(PARAM_TEXT, 'Section name', VALUE_DEFAULT, ''),
            'summary' => new external_value(PARAM_RAW, 'Section summary', VALUE_DEFAULT, ''),
            'summaryformat' => new external_value(PARAM_INT, 'Summary format', VALUE_DEFAULT, FORMAT_HTML),
            'visible' => new external_value(PARAM_BOOL, 'Visible to students', VALUE_DEFAULT, true),
        ]);
    }

    public static function execute(
        int $courseid,
        string $name = '',
        string $summary = '',
        int $summaryformat = FORMAT_HTML,
        bool $visible = true
    ): array {
        $params = external_api::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'name' => $name,
            'summary' => $summary,
            'summaryformat' => $summaryformat,
            'visible' => $visible,
        ]);

        $context = context_course::instance($params['courseid']);
        self::validate_context($context);

        if (!has_capability('local/ws_activity:manage', $context) || !has_capability('moodle/course:update', $context)) {
            throw new moodle_exception('nopermissions', 'error');
        }

        $section = course_create_section($params['courseid'], 0);

        $data = [];

        if ($params['name'] !== '') {
            $data['name'] = $params['name'];
        }
        if ($params['summary'] !== '') {
            $data['summary'] = $params['summary'];
            $data['summaryformat'] = $params['summaryformat'];
        }
        $data['visible'] = $params['visible'] ? 1 : 0;

        course_update_section($params['courseid'], $section, $data);

        return [
            'status' => true,
            'sectionid' => (int)$section->id,
            'sectionnum' => (int)$section->section,
        ];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(PARAM_BOOL, 'True if created'),
            'sectionid' => new external_value(PARAM_INT, 'Section ID'),
            'sectionnum' => new external_value(PARAM_INT, 'Section number'),
        ]);
    }
}
