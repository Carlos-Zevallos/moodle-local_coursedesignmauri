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
 * Page for applying a course template inside a Moodle course.
 *
 * @package    local_coursedesignmauri
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_coursedesignmauri\ai_course_builder;
use local_coursedesignmauri\form\apply_form;
use local_coursedesignmauri\template_manager;

$courseid = required_param('id', PARAM_INT);
$templateid = optional_param('templateid', 0, PARAM_INT);
$yachaidone = optional_param('yachaidone', 0, PARAM_INT);
$sectionsbuilt = optional_param('sections', 0, PARAM_INT);
$activitiesbuilt = optional_param('activities', 0, PARAM_INT);

$course = get_course($courseid);
require_login($course);

$context = context_course::instance($course->id);
require_capability('local/coursedesignmauri:apply', $context);

template_manager::repair_course_integrity((int) $course->id);
$course = get_course($course->id);

$courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
if ($yachaidone === 1) {
    $aimsg = get_string('aicoursecreatedsuccess', 'local_coursedesignmauri', (object) [
        'sections' => max(1, $sectionsbuilt),
        'activities' => max(0, $activitiesbuilt),
    ]);
    redirect(
        $courseurl,
        $aimsg . ' ' . get_string('aiverificationnotice', 'local_coursedesignmauri'),
        null,
        \core\output\notification::NOTIFY_WARNING
    );
}

$pageurl = new moodle_url('/local/coursedesignmauri/apply.php', ['id' => $course->id]);
if ($templateid > 0) {
    $pageurl->param('templateid', $templateid);
}

$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('applypagetitle', 'local_coursedesignmauri', format_string($course->shortname)));
$PAGE->set_heading(format_string($course->fullname));

$templates = template_manager::get_templates();
$selectedtemplate = null;
if ($templateid > 0) {
    $selectedtemplate = template_manager::get_template($templateid);
}
if (!$selectedtemplate) {
    $selectedtemplate = template_manager::get_default_template();
}

$teachers = template_manager::get_course_teachers($course);
$hasmultipleteachers = count($teachers) > 1;
$aiavailable = (!$hasmultipleteachers && ai_course_builder::is_ai_available($course));
$availableformats = template_manager::get_available_formats();
$existinglayout = template_manager::get_course_layout((int) $course->id);
$defaultmultistructure = ($existinglayout && $existinglayout->displaymode === template_manager::STRUCTURE_TILES)
    ? template_manager::STRUCTURE_TILES
    : template_manager::STRUCTURE_TABS;
$defaultsubstructure = template_manager::STRUCTURE_WEEKS;
$defaultmultiunitcount = template_manager::DEFAULT_UNITS;
if ($existinglayout && !empty($existinglayout->layoutjson)) {
    $decodedgroups = json_decode((string) $existinglayout->layoutjson, true);
    if (is_array($decodedgroups) && !empty($decodedgroups[0]['substructuretype'])) {
        $defaultsubstructure = ($decodedgroups[0]['substructuretype'] === template_manager::STRUCTURE_UNITS)
            ? template_manager::STRUCTURE_UNITS
            : template_manager::STRUCTURE_WEEKS;
        if ($defaultsubstructure === template_manager::STRUCTURE_UNITS && !empty($decodedgroups[0]['childcount'])) {
            $defaultmultiunitcount = (int) $decodedgroups[0]['childcount'];
        }
    }
}

$hasexisting = false;
if (!($course->format === 'tiles' && !class_exists('Mustache_Engine'))) {
    [$existingwelcome0, $existingsyllabus0] = template_manager::find_existing_section_items(
        $course,
        0,
        (string) $selectedtemplate->welcometitle,
        (string) $selectedtemplate->syllabustitle
    );
    [$existingwelcome1, $existingsyllabus1] = template_manager::find_existing_section_items(
        $course,
        1,
        (string) $selectedtemplate->welcometitle,
        (string) $selectedtemplate->syllabustitle
    );
    $hasexisting = ($existingwelcome0 !== null || $existingsyllabus0 !== null
        || $existingwelcome1 !== null || $existingsyllabus1 !== null);
}

$customdata = [
    'course' => $course,
    'templates' => $templates,
    'selectedtemplate' => $selectedtemplate,
    'hasexisting' => $hasexisting,
    'teachers' => $teachers,
    'hasmultipleteachers' => $hasmultipleteachers,
    'availableformats' => $availableformats,
    'defaultmultistructure' => $defaultmultistructure,
    'defaultsubstructure' => $defaultsubstructure,
    'defaultunitcount' => $defaultmultiunitcount,
    'aiavailable' => $aiavailable,
];

$mform = new apply_form(null, $customdata);

if ($mform->is_cancelled()) {
    redirect($courseurl);
}

if ($data = $mform->get_data()) {
    $syllabusintro = trim((string) ($data->syllabusintro ?? ''));
    $syllabusintrohtml = $syllabusintro !== ''
        ? '<p>' . nl2br(s($syllabusintro)) . '</p>'
        : '';

    if (!empty($data->createwithai)) {
        $airesult = template_manager::apply_ai_course_from_syllabus($course, [
            'structuretype' => $data->structuretype ?? template_manager::STRUCTURE_WEEKS,
            'welcomeitemid' => $data->welcomecontent_editor['itemid'] ?? 0,
            'instlogodraftitemid' => $data->logoinstitutional ?? 0,
            'schoollogodraftitemid' => $data->logoschool ?? 0,
            'syllabustitle' => $data->syllabustitle,
            'syllabusintro' => $syllabusintrohtml,
            'syllabusdraftitemid' => $data->syllabusfile ?? 0,
            'existingaction' => $data->existingaction ?? 'update',
        ]);

        if (($airesult['engine'] ?? '') === 'yachai' && !empty($airesult['jobs'])) {
            $yachaicfg = [
                'courseId' => (int) $course->id,
                'sesskey' => sesskey(),
                'doneBaseUrl' => (new moodle_url('/local/coursedesignmauri/apply.php', [
                    'id' => $course->id,
                    'yachaidone' => 1,
                    'sections' => (int) $airesult['sections'],
                ]))->out(false),
                'fallbackUrl' => (new moodle_url('/local/coursedesignmauri/ai_fallback.php'))->out(false),
                'courseUrl' => $courseurl->out(false),
                'initialActivities' => (int) ($airesult['activities'] ?? 0),
                'jobs' => $airesult['jobs'],
                'noticeText' => get_string('aiverificationnotice', 'local_coursedesignmauri'),
                'workingLabel' => get_string('yachaiworking', 'local_coursedesignmauri'),
                'doneLabel' => get_string('yachaidone', 'local_coursedesignmauri'),
                'fallbackLabel' => get_string('yachaifallback', 'local_coursedesignmauri'),
            ];
            $PAGE->requires->js_call_amd('local_coursedesignmauri/course_button', 'runYachaiCourseJobs', [$yachaicfg]);

            echo $OUTPUT->header();
            echo $OUTPUT->heading(get_string('yachaiprogressheading', 'local_coursedesignmauri'));
            echo html_writer::div(
                get_string('aiverificationnotice', 'local_coursedesignmauri'),
                'alert alert-warning mb-3'
            );
            echo '<div id="local-cdm-yachai-progress" class="card p-4">'
                . '<h4 id="local-cdm-yachai-status" class="mb-3">'
                . s(get_string('aicreatingprogress', 'local_coursedesignmauri'))
                . '</h4>'
                . '<div class="progress mb-3" style="height: 22px;">'
                . '<div id="local-cdm-yachai-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" '
                . 'role="progressbar" style="width: 0%;">0%</div>'
                . '</div>'
                . '<ul id="local-cdm-yachai-steps" class="list-group mb-3"></ul>'
                . '<div>'
                . html_writer::link($courseurl, get_string('backtocourse', 'local_coursedesignmauri'), [
                    'id' => 'local-cdm-yachai-done-btn',
                    'class' => 'btn btn-primary d-none',
                ])
                . '</div>'
                . '</div>';
            echo $OUTPUT->footer();
            exit;
        }

        $aimsg = get_string('aicoursecreatedsuccess', 'local_coursedesignmauri', (object) [
            'sections' => $airesult['sections'],
            'activities' => $airesult['activities'],
        ]);
        redirect(
            $courseurl,
            $aimsg . ' ' . get_string('aiverificationnotice', 'local_coursedesignmauri'),
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }

    $result = template_manager::apply_to_course($course, [
        'structuretype' => $data->structuretype,
        'substructuretype' => $data->substructuretype ?? template_manager::STRUCTURE_WEEKS,
        'unitcount' => $data->unitcount ?? template_manager::DEFAULT_UNITS,
        'nameweeks' => $data->nameweeks ?? 1,
        'welcometitle' => $data->welcometitle,
        'welcomecontent' => $data->welcomecontent_editor['text'] ?? '',
        'welcomecontentformat' => $data->welcomecontent_editor['format'] ?? FORMAT_HTML,
        'welcomeitemid' => $data->welcomecontent_editor['itemid'] ?? 0,
        'instlogodraftitemid' => $data->logoinstitutional ?? 0,
        'schoollogodraftitemid' => $data->logoschool ?? 0,
        'syllabustitle' => $data->syllabustitle,
        'syllabusintro' => $syllabusintrohtml,
        'syllabusdraftitemid' => $data->syllabusfile ?? 0,
        'existingaction' => $data->existingaction ?? 'update',
    ]);

    if ($result['structuretype'] === template_manager::STRUCTURE_TABS) {
        $childdesc = (($result['substructuretype'] ?? template_manager::STRUCTURE_WEEKS) === template_manager::STRUCTURE_UNITS)
            ? get_string('appliedunitsmsg', 'local_coursedesignmauri', $result['childcount'])
            : get_string('appliedweeksmsg', 'local_coursedesignmauri', $result['childcount']);
        $successmsg = get_string('appliedtabsmsg', 'local_coursedesignmauri', (object) [
            'teachers' => $result['teachers'],
            'children' => $childdesc,
        ]);
    } else if ($result['structuretype'] === template_manager::STRUCTURE_TILES) {
        $childdesc = (($result['substructuretype'] ?? template_manager::STRUCTURE_WEEKS) === template_manager::STRUCTURE_UNITS)
            ? get_string('appliedunitsmsg', 'local_coursedesignmauri', $result['childcount'])
            : get_string('appliedweeksmsg', 'local_coursedesignmauri', $result['childcount']);
        $successmsg = get_string('appliedtilesmsg', 'local_coursedesignmauri', (object) [
            'teachers' => $result['teachers'],
            'children' => $childdesc,
        ]);
    } else {
        $structuremsg = ($result['structuretype'] === template_manager::STRUCTURE_WEEKS)
            ? get_string('appliedweeksmsg', 'local_coursedesignmauri', $result['sections'])
            : get_string('appliedunitsmsg', 'local_coursedesignmauri', $result['sections']);
        $successmsg = get_string('templateappliedsuccess', 'local_coursedesignmauri', $structuremsg);
    }

    redirect(
        $courseurl,
        $successmsg,
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$draftitemid = file_get_submitted_draft_itemid('syllabusfile');
if (!$draftitemid) {
    $draftitemid = file_get_unused_draft_itemid();
}
template_manager::prepare_existing_syllabus_draft(
    $course,
    $draftitemid,
    (string) $selectedtemplate->syllabustitle
);

$instdraftid = 0;
$schooldraftid = 0;
if (template_manager::are_logos_enabled()) {
    $instdraftid = file_get_submitted_draft_itemid('logoinstitutional');
    if (!$instdraftid) {
        $instdraftid = file_get_unused_draft_itemid();
    }
    $schooldraftid = file_get_submitted_draft_itemid('logoschool');
    if (!$schooldraftid) {
        $schooldraftid = file_get_unused_draft_itemid();
    }
    template_manager::prepare_welcome_logo_drafts(
        $course,
        $instdraftid,
        $schooldraftid,
        (string) $selectedtemplate->welcometitle
    );
}

$defaultstructure = $hasmultipleteachers
    ? $defaultmultistructure
    : ($selectedtemplate->structuretype ?? template_manager::STRUCTURE_WEEKS);

$defaultdata = (object) [
    'id' => $course->id,
    'templateid' => $selectedtemplate->id ?? 0,
    'structuretype' => $defaultstructure,
    'substructuretype' => $defaultsubstructure,
    'unitcount' => $hasmultipleteachers
        ? $defaultmultiunitcount
        : ($selectedtemplate->unitcount ?? template_manager::DEFAULT_UNITS),
    'nameweeks' => 1,
    'welcometitle' => $selectedtemplate->welcometitle,
    'welcomecontent_editor' => [
        'text' => template_manager::extract_welcome_body_html((string) $selectedtemplate->welcomecontent),
        'format' => $selectedtemplate->welcomecontentformat ?? FORMAT_HTML,
    ],
    'logoinstitutional' => $instdraftid,
    'logoschool' => $schooldraftid,
    'syllabustitle' => $selectedtemplate->syllabustitle,
    'syllabusintro' => trim(strip_tags((string) ($selectedtemplate->syllabusintro ?? ''))),
    'syllabusfile' => $draftitemid,
    'existingaction' => 'update',
];
$mform->set_data($defaultdata);

$switchurl = new moodle_url('/local/coursedesignmauri/apply.php', ['id' => $course->id]);
$PAGE->requires->js_call_amd('local_coursedesignmauri/course_button', 'initTemplateSwitcher', [$switchurl->out(false)]);
if ($aiavailable) {
    $PAGE->requires->js_call_amd(
        'local_coursedesignmauri/course_button',
        'initAiSyllabusButton',
        [get_string('aicreatingprogress', 'local_coursedesignmauri')]
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('applyheading', 'local_coursedesignmauri'));

if (has_capability('local/coursedesignmauri:manage', context_system::instance())) {
    $manageurl = new moodle_url('/local/coursedesignmauri/manage.php');
    echo html_writer::div(
        html_writer::link($manageurl, get_string('managetemplates', 'local_coursedesignmauri'), [
            'class' => 'btn btn-outline-secondary btn-sm',
        ]),
        'mb-3 text-right text-end'
    );
}

echo html_writer::div(get_string('applyintro', 'local_coursedesignmauri'), 'alert alert-secondary mb-4');

$mform->display();

echo $OUTPUT->footer();
