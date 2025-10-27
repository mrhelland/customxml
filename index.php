<?php
require('../../../config.php');
require_once($CFG->dirroot . '/grade/export/lib.php');
require_once($CFG->dirroot . '/grade/export/customxml/export_form.php');

$courseid = required_param('id', PARAM_INT);
$COURSE = get_course($courseid);
$context = context_course::instance($courseid);

require_login($courseid);
require_capability('gradeexport/customxml:view', $context);

// --- Page setup ---
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/grade/export/customxml/index.php', ['id' => $courseid]));
$PAGE->set_title(get_string('pluginname', 'gradeexport_customxml'));
$PAGE->set_heading(format_string($COURSE->fullname));
$PAGE->set_pagelayout('report');
$PAGE->navbar->add(get_string('export', 'grades'), new moodle_url('/grade/export/index.php', ['id' => $courseid]));
$PAGE->navbar->add(get_string('pluginname', 'gradeexport_customxml'));



// --- Create the form ---
$mform = new gradeexport_customxml_form(
    new moodle_url('/grade/export/customxml/index.php', ['id' => $courseid]),
    ['id' => $courseid, 'multipledisplaytypes' => true]
);
debugging('Form class: ' . get_class($mform), DEBUG_DEVELOPER);



// --- Handle form actions ---
if ($mform->is_cancelled()) {
    redirect(new moodle_url('/grade/report/index.php', ['id' => $courseid]));
} else if ($data = $mform->get_data()) {
    print_object($data);
    // Forward submitted options to export.php.
    $params = ['id' => $courseid];
    foreach ((array)$data as $key => $val) {
        if (is_scalar($val)) {
            $params[$key] = $val;
        } else if (is_array($val)) {
            foreach ($val as $k => $v) {
                if ($v) {
                    $params["{$key}[{$k}]"] = 1;
                }
            }
        }
    }
    redirect(new moodle_url('/grade/export/customxml/export.php', $params));
}

// --- Standard export header with tabs ---
print_grade_page_head($courseid, 'export', 'customxml', get_string('pluginname', 'gradeexport_customxml'));

// --- Display form ---
$mform->display();
echo $OUTPUT->footer();
