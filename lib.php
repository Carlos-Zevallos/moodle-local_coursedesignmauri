<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Navigation hooks and callbacks for local_coursedesignmauri.
 *
 * @package    local_coursedesignmauri
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Adds "Usar plantilla" to course navigation, injects the course button,
 * binds drag-and-drop welcome logo boxes, and displays the 2-month notice if due.
 *
 * @param navigation_node $navigation Course navigation node.
 * @param stdClass $course Course record.
 * @param context_course $context Course context.
 * @return void
 */
function local_coursedesignmauri_extend_navigation_course(
    navigation_node $navigation,
    stdClass $course,
    context_course $context
): void {
    global $PAGE;

    if (!isloggedin() || isguestuser()) {
        return;
    }

    $oncourseview = isset($PAGE->course->id)
        && (int) $PAGE->course->id === (int) $course->id
        && strpos((string) $PAGE->pagetype, 'course-view-') === 0;

    // Render built-in Pestañas / Mosaicos view for multi-teacher courses when native onetopic/tiles is absent.
    if ($oncourseview && $course->format === 'topics' && !$PAGE->user_is_editing()) {
        $layout = \local_coursedesignmauri\template_manager::get_course_layout((int) $course->id);
        if ($layout && empty($layout->nativeformat) && !empty($layout->layoutjson)) {
            $groups = json_decode((string) $layout->layoutjson, true);
            if (is_array($groups) && count($groups) > 1) {
                $strings = [
                    'backtotiles' => get_string('backtotiles', 'local_coursedesignmauri'),
                    'allweeks' => get_string('allweeks', 'local_coursedesignmauri'),
                    'allunits' => get_string('allunits', 'local_coursedesignmauri'),
                    'weeklabelprefix' => get_string('weekprefix', 'local_coursedesignmauri'),
                    'unitlabelprefix' => get_string('unitprefix', 'local_coursedesignmauri'),
                    'tilemetaweeks' => get_string('appliedweeksmsg', 'local_coursedesignmauri', '{count}'),
                    'tilemetaunits' => get_string('appliedunitsmsg', 'local_coursedesignmauri', '{count}'),
                    'opentile' => get_string('opentile', 'local_coursedesignmauri'),
                ];
                $PAGE->requires->js_call_amd(
                    'local_coursedesignmauri/multiteacher_view',
                    'init',
                    [(int) $course->id, (string) $layout->displaymode, $groups, $strings]
                );
            }
        }
    }

    $trialstate = \local_coursedesignmauri\template_manager::get_trial_state();
    $logosenabled = \local_coursedesignmauri\template_manager::are_logos_enabled();
    $trialcfg = [
        'logosEnabled' => $logosenabled,
        'canEditLogos' => ($logosenabled && empty($trialstate['isexpired'])),
    ];

    if (!has_capability('local/coursedesignmauri:apply', $context)) {
        if ($oncourseview) {
            $PAGE->requires->js_call_amd(
                'local_coursedesignmauri/course_button',
                'initWelcomeLayout',
                [$logosenabled]
            );
        }
        return;
    }

    $applyurl = new moodle_url('/local/coursedesignmauri/apply.php', ['id' => $course->id]);

    $navigation->add(
        get_string('usetemplate', 'local_coursedesignmauri'),
        $applyurl,
        navigation_node::TYPE_SETTING,
        null,
        'local_coursedesignmauri_apply',
        new pix_icon('i/settings', '')
    );

    if ($oncourseview) {
        $uploadurl = ($logosenabled && empty($trialstate['isexpired']))
            ? (new moodle_url('/local/coursedesignmauri/upload_logo.php'))->out(false)
            : '';
        $extracfg = array_merge($trialcfg, [
            'uploadUrl' => $uploadurl,
            'courseId' => (int) $course->id,
            'sesskey' => sesskey(),
            'dropHint' => get_string('logodrophint', 'local_coursedesignmauri'),
            'invalidImage' => get_string('errorinvalidlogoimage', 'local_coursedesignmauri'),
        ]);

        $PAGE->requires->js_call_amd(
            'local_coursedesignmauri/course_button',
            'init',
            [
                $applyurl->out(false),
                get_string('usetemplatebutton', 'local_coursedesignmauri'),
                $extracfg,
            ]
        );
    }
}
