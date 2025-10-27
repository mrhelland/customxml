<?php
require('../../config.php');
require_once($CFG->dirroot . '/grade/export/customxml/classes/exporter.php');

$courseid = required_param('id', PARAM_INT);
require_login($courseid);
$context = context_course::instance($courseid);
require_capability('gradeexport/customxml:view', $context);

$options = [
    'includefeedback' => optional_param('includefeedback', 0, PARAM_BOOL),
    'excludesuspended' => optional_param('excludesuspended', 0, PARAM_BOOL),
    'exportnewonly' => optional_param('exportnewonly', 0, PARAM_BOOL),
    'exportafterdate' => optional_param('exportafterdate', 0, PARAM_INT),
    'decimals' => optional_param('decimals', 2, PARAM_INT),
    'displaytypes' => optional_param_array('displaytypes', [], PARAM_BOOL),
];

$xml = \gradeexport_customxml\exporter::export_course_xml($courseid, $options);
$filename = clean_filename('gradebook_' . $courseid . '_' . date('Ymd_His') . '.xml');

header('Content-Type: application/xml; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
echo $xml;
exit;
