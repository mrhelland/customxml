<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/grade/export/lib.php');

/**
 * Custom XML grade export form (legacy two-step model for Moodle 4.5).
 *
 * @package    gradeexport_customxml
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gradeexport_customxml_form extends grade_export_form {

    /**
     * Define the form fields for export options.
     *
     * @param MoodleQuickForm $mform
     */
    public function definition() {
        $mform = $this->_form;        
        parent::definition();
        
        // $mform->addElement('html', html_writer::div(
        //     get_string('intro', 'gradeexport_customxml'),
        //     'text-muted mb-3'
        // ));

        // // --- Include feedback ---
        // $mform->addElement('advcheckbox', 'includefeedback',
        //     get_string('includefeedback', 'gradeexport_customxml'));
        // $mform->setDefault('includefeedback', 1);

        // // --- Exclude suspended users ---
        // $mform->addElement('advcheckbox', 'excludesuspended',
        //     get_string('excludesuspended', 'gradeexport_customxml'));
        // $mform->setDefault('excludesuspended', 1);

        // // --- Export only new or updated grades ---
        // $mform->addElement('advcheckbox', 'exportnewonly',
        //     get_string('exportnewonly', 'gradeexport_customxml'));
        // $mform->setDefault('exportnewonly', 0);

        // --- Cutoff date (use a unique name!) ---
        $mform->addElement('date_selector', 'exportcutoffdate',
            get_string('exportcutoffdate', 'gradeexport_customxml'));
        $mform->setDefault('exportcutoffdate', strtotime('today'));
        // Add Moodle-style tooltip/help icon.
        $mform->addHelpButton('exportcutoffdate', 'exportcutoffdate', 'gradeexport_customxml');

        // // --- Display types ---
        // $group = [];
        // $group[] = $mform->createElement('checkbox', 'real', '', get_string('real', 'grades'));
        // $group[] = $mform->createElement('checkbox', 'percentage', '', get_string('percentage', 'grades'));
        // $group[] = $mform->createElement('checkbox', 'letter', '', get_string('letter', 'grades'));
        // $mform->addGroup($group, 'displaytypes',
        //     get_string('displaytypes', 'gradeexport_customxml'), ' ', false);

        // // --- Decimal places ---
        // $mform->addElement('select', 'decimals',
        //     get_string('decimals', 'gradeexport_customxml'),
        //     [0 => 0, 1 => 1, 2 => 2]);
        // $mform->setDefault('decimals', 2);

        // $this->add_action_buttons(true,
        //     get_string('export', 'gradeexport_customxml'));
    }
}

