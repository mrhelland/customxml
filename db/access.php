<?php
/**
 * Capability definitions for the Custom XML grade export plugin.
 *
 * @category   access
 * @copyright  2025
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Define capabilities.
 *
 * Only teachers, editing teachers, and managers can export grades to Custom XML.
 * This action exposes personal student information, hence RISK_PERSONAL.
 */
$capabilities = [
    'gradeexport/customxml:view' => [
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'read',
        'contextlevel' => CONTEXT_COURSE,
        'archetypes' => [
            'teacher' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
            'manager' => CAP_ALLOW
        ],
        'clonepermissionsfrom' => 'gradeexport/xml:view'
    ],

    'gradeexport/customxml:publish' => [
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'read',
        'contextlevel' => CONTEXT_COURSE,
        'archetypes' => [
            'manager' => CAP_ALLOW
        ],
        'clonepermissionsfrom' => 'gradeexport/xml:publish'
    ]
];
