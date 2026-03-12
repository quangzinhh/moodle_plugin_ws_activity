<?php

/**
 * External function to create a URL resource.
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
use moodle_url;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/course/lib.php');

class create_url extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID', VALUE_REQUIRED),
            'name' => new external_value(PARAM_TEXT, 'Activity name', VALUE_REQUIRED),
            'externalurl' => new external_value(PARAM_URL, 'External URL', VALUE_REQUIRED),
            'intro' => new external_value(PARAM_RAW, 'Intro text', VALUE_DEFAULT, ''),
            'section' => new external_value(PARAM_INT, 'Section number (0 = general)', VALUE_DEFAULT, 0),
            'visible' => new external_value(PARAM_BOOL, 'Visible to students', VALUE_DEFAULT, true),
            'cmidnumber' => new external_value(PARAM_ALPHANUMEXT, 'CM ID number', VALUE_DEFAULT, ''),
        ]);
    }

    public static function execute(
        int $courseid,
        string $name,
        string $externalurl,
        string $intro = '',
        int $section = 0,
        bool $visible = true,
        string $cmidnumber = ''
    ): array {
        $params = external_api::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'name' => $name,
            'externalurl' => $externalurl,
            'intro' => $intro,
            'section' => $section,
            'visible' => $visible,
            'cmidnumber' => $cmidnumber,
        ]);

        $context = context_course::instance($params['courseid']);
        self::validate_context($context);

        if (!has_capability('local/ws_activity:manage', $context) || !has_capability('mod/url:addinstance', $context)) {
            throw new moodle_exception('nopermissions', 'error');
        }

        global $DB;

        $course = get_course($params['courseid']);
        $module = $DB->get_record('modules', ['name' => 'url'], '*', MUST_EXIST);

        $data = new stdClass();
        $data->course = $course->id;
        $data->name = $params['name'];
        $data->intro = $params['intro'];
        $data->introformat = FORMAT_HTML;
        $data->externalurl = $params['externalurl'];
        $data->display = 0;
        $data->displayoptions = '';
        $data->section = $params['section'];
        $data->visible = $params['visible'] ? 1 : 0;
        $data->cmidnumber = $params['cmidnumber'];
        $data->modulename = 'url';
        $data->module = (int)$module->id;
        $data->instance = 0;
        $data->add = 'url';
        $data->showdescription = 0;

        course_create_sections_if_missing($course, $data->section);

        $moduleinfo = add_moduleinfo($data, $course, null);

        course_add_cm_to_section((int)$course->id, (int)$moduleinfo->coursemodule, (int)$data->section, null, 'url');
        rebuild_course_cache((int)$course->id, true);

        $cmviewurl = (new moodle_url('/mod/url/view.php', ['id' => (int)$moduleinfo->coursemodule]))->out(false);

        return [
            'status' => true,
            'cmid' => (int)$moduleinfo->coursemodule,
            'instanceid' => (int)$moduleinfo->instance,
            'section' => (int)$data->section,
            'cmurl' => $cmviewurl,
        ];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(PARAM_BOOL, 'True if created'),
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'instanceid' => new external_value(PARAM_INT, 'URL instance ID'),
            'section' => new external_value(PARAM_INT, 'Section number'),
            'cmurl' => new external_value(PARAM_URL, 'Course module view URL'),
        ]);
    }
}
