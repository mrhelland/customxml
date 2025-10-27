<?php
/**
 * Custom XML Grade Exporter for Moodle 4.5
 *
 * Generates a complete gradebook export in XML format, including course,
 * student, activity, and grade information with optional filtering.
 *
 * @package    gradeexport_customxml
 * @copyright  2025
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace gradeexport_customxml;

defined('MOODLE_INTERNAL') || die();

use context_course;
use SimpleXMLElement;
use grade_item;
use core_user;
use moodle_exception;

/**
 * Main exporter class.
 */
class exporter {

    /**
     * Export the specified course's gradebook as XML.
     *
     * @param int $courseid  Course ID.
     * @param array $options Export options.
     * @return string XML document string.
     * @throws moodle_exception If user lacks permission or data fetch fails.
     */
    public static function export_course_xml(int $courseid, array $options): string {
        global $DB, $CFG;

        require_login($courseid);
        $context = context_course::instance($courseid);
        require_capability('gradeexport/customxml:view', $context);

        $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

        // === Root element ===
        $xml = new SimpleXMLElement('<gradebook/>');

        // === Course ===
        $coursexml = $xml->addChild('course');
        $coursexml->addAttribute('id', $course->id);
        $coursexml->addChild('fullname', format_string($course->fullname));
        $coursexml->addChild('shortname', format_string($course->shortname));

        // === Students ===
        $students = self::get_enrolled_students($courseid, !empty($options['excludesuspended']));
        $studentsxml = $xml->addChild('students');
        $studentsxml->addAttribute('count', count($students));

        foreach ($students as $s) {
            $sx = $studentsxml->addChild('student');
            $sx->addAttribute('id', $s->id);
            $sx->addAttribute('idnumber', s($s->idnumber ?? ''));
            $sx->addChild('firstname', s($s->firstname));
            $sx->addChild('lastname', s($s->lastname));
            $sx->addChild('email', s($s->email));
            if ((int)$s->status !== 0) {
                $sx->addChild('suspended', 1);
            }
        }

        // === Activities (graded modules only) ===
        $gradeitems = $DB->get_records('grade_items', [
            'courseid' => $courseid,
            'itemtype' => 'mod'
        ]);
        $activitiesxml = $xml->addChild('activities');
        $activitiesxml->addAttribute('count', count($gradeitems));

        $modinfo = get_fast_modinfo($course);

        foreach ($gradeitems as $gi) {
            $ax = $activitiesxml->addChild('activity');
            $ax->addAttribute('id', $gi->id);
            $ax->addAttribute('idnumber', s($gi->idnumber ?? ''));
            $ax->addChild('name', format_string($gi->itemname));
            $ax->addChild('maxpoints', (float)$gi->grademax);

            // Safely retrieve module metadata.
            if (!empty($gi->itemmodule) && !empty($gi->iteminstance)) {
                $cm = $modinfo->instances[$gi->itemmodule][$gi->iteminstance] ?? null;
                if ($cm) {
                    $mod = $DB->get_record($gi->itemmodule, ['id' => $gi->iteminstance]);
                    if ($mod) {
                        if (!empty($mod->duedate)) {
                            $ax->addChild('duedate', userdate($mod->duedate));
                        }
                        if (!empty($mod->timecreated)) {
                            $ax->addChild('creationdate', userdate($mod->timecreated));
                        }
                    }
                }
            }
        }

        // === Results ===
        $resultsxml = $xml->addChild('results');
        $resultsxml->addAttribute('batch', 'xml_export_' . time());

        if ($gradeitems) {
            // Fetch all grades for this course in one query (optimized).
            list($insql, $params) = $DB->get_in_or_equal(array_keys($gradeitems), SQL_PARAMS_NAMED);
            $grades = $DB->get_records_select('grade_grades', "itemid $insql", $params);

            foreach ($grades as $g) {
                if (!isset($students[$g->userid])) {
                    continue; // Skip unenrolled.
                }
                $gi = $gradeitems[$g->itemid] ?? null;
                if (!$gi) {
                    continue;
                }

                $gradeitem = grade_item::fetch(['id' => $gi->id]);
                $student = $students[$g->userid];

                // Determine state.
                $state = 'unknown';
                if (!empty($g->timecreated)) {
                    $state = (!empty($g->timemodified) && $g->timemodified > $g->timecreated)
                        ? 'regraded' : 'new';
                }

                // Filtering logic.
                $lastchange = (int)($g->timemodified ?? $g->timecreated ?? 0);
                if (!empty($options['exportcutoffdate']) && $lastchange < (int)$options['exportcutoffdate']) {
                    continue;
                }
                if (!empty($options['exportnewonly']) && $state === 'unknown') {
                    continue;
                }

                // Build <result> node.
                $rx = $resultsxml->addChild('result');
                $rx->addChild('state', $state);
                $rx->addChild('assignment', format_string($gi->itemname));
                $rx->addChild('student', fullname($student));
                $rx->addChild('score', self::format_grade($g->finalgrade, $gradeitem, $options));

                if (!empty($options['includefeedback']) && !empty($g->feedback)) {
                    $rx->addChild('feedback', htmlspecialchars($g->feedback, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
                }
            }
        }

        return $xml->asXML();
    }

    /**
     * Retrieve enrolled students for a course.
     *
     * @param int $courseid
     * @param bool $excludeSuspended
     * @return array user records keyed by id
     */
    private static function get_enrolled_students(int $courseid, bool $excludeSuspended): array {
        global $DB;

        $sql = "SELECT DISTINCT u.id, u.idnumber, u.firstname, u.lastname, u.email, ue.status
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                  JOIN {user} u ON u.id = ue.userid
                 WHERE e.courseid = ?";
        $students = $DB->get_records_sql($sql, [$courseid]);

        if ($excludeSuspended) {
            $students = array_filter($students, static function($u) {
                return (int)$u->status === 0;
            });
        }

        return $students;
    }

    /**
     * Format grade value based on display preferences.
     *
     * @param float|null $finalgrade
     * @param grade_item $gradeitem
     * @param array $options
     * @return string
     */
    private static function format_grade($finalgrade, grade_item $gradeitem, array $options): string {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');

        if ($finalgrade === null || $finalgrade === '') {
            return '';
        }

        $displaytypes = $options['displaytypes'] ?? ['real' => true];
        $decimals = $options['decimals'] ?? 2;
        $pieces = [];

        foreach ($displaytypes as $type => $enabled) {
            if (!$enabled) {
                continue;
            }
            switch ($type) {
                case 'percentage':
                    $pieces[] = grade_format_gradevalue($finalgrade, $gradeitem, true, GRADE_DISPLAY_TYPE_PERCENTAGE, $decimals);
                    break;
                case 'letter':
                    $pieces[] = grade_format_gradevalue($finalgrade, $gradeitem, true, GRADE_DISPLAY_TYPE_LETTER, $decimals);
                    break;
                default:
                    $pieces[] = grade_format_gradevalue($finalgrade, $gradeitem, true, GRADE_DISPLAY_TYPE_REAL, $decimals);
                    break;
            }
        }

        return implode(' / ', $pieces);
    }
}
