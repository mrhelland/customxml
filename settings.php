<?php
defined('MOODLE_INTERNAL') || die();

$settings = new admin_settingpage('gradeexport_customxml', get_string('pluginname', 'gradeexport_customxml'));

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configcheckbox(
        'gradeexport_customxml/includefeedback',
        get_string('includefeedback', 'gradeexport_customxml'),
        '',
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'gradeexport_customxml/excludesuspended',
        get_string('excludesuspended', 'gradeexport_customxml'),
        '',
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'gradeexport_customxml/exportnewonly',
        get_string('exportnewonly', 'gradeexport_customxml'),
        '',
        0
    ));

    $settings->add(new admin_setting_configselect(
        'gradeexport_customxml/decimals',
        get_string('decimals', 'gradeexport_customxml'),
        '',
        2,
        [0 => '0', 1 => '1', 2 => '2']
    ));
}
