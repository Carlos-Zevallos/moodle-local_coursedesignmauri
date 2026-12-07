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
 * Administration page to manage reusable course templates.
 *
 * @package    local_coursedesignmauri
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_coursedesignmauri\template_manager;

admin_externalpage_setup('local_coursedesignmauri_manage');

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

$manageurl = new moodle_url('/local/coursedesignmauri/manage.php');

if ($action === 'delete' && $id > 0) {
    require_sesskey();
    template_manager::delete_template($id);
    redirect($manageurl, get_string('templatedeleted', 'local_coursedesignmauri'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($action === 'setdefault' && $id > 0) {
    require_sesskey();
    $tpl = template_manager::get_template($id);
    if ($tpl) {
        $tpl->isdefault = 1;
        template_manager::save_template($tpl);
        redirect(
            $manageurl,
            get_string('templatedefaultset', 'local_coursedesignmauri'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
}

if ($action === 'activatelicense') {
    require_sesskey();
    set_config('licenseactive', 1, 'local_coursedesignmauri');
    redirect(
        $manageurl,
        get_string('licenseactivatedmsg', 'local_coursedesignmauri'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

if ($action === 'deactivatelicense') {
    require_sesskey();
    set_config('licenseactive', 0, 'local_coursedesignmauri');
    redirect(
        $manageurl,
        get_string('licensedeactivatedmsg', 'local_coursedesignmauri'),
        null,
        \core\output\notification::NOTIFY_INFO
    );
}

if ($action === 'enablelogos') {
    require_sesskey();
    set_config('enablelogos', 1, 'local_coursedesignmauri');
    redirect(
        $manageurl,
        get_string('logosstatusenabledmsg', 'local_coursedesignmauri'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

if ($action === 'disablelogos') {
    require_sesskey();
    set_config('enablelogos', 0, 'local_coursedesignmauri');
    redirect(
        $manageurl,
        get_string('logosstatusdisabledmsg', 'local_coursedesignmauri'),
        null,
        \core\output\notification::NOTIFY_INFO
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('managetemplates', 'local_coursedesignmauri'));

$trialstate = template_manager::get_trial_state();
$licenseactive = $trialstate['licenseactive'];
$trialexpired = $trialstate['isexpired'];
$remainingdays = $trialstate['remainingdays'];
$renewaldate = userdate((int) $trialstate['expiresat'], get_string('strftimedatefullshort', 'langconfig'));

if ($licenseactive) {
    $statusclass = 'alert alert-success d-flex align-items-center justify-content-between';
    $statustext = get_string('licensestatusactive', 'local_coursedesignmauri');
    $toggleurl = new moodle_url('/local/coursedesignmauri/manage.php', ['action' => 'deactivatelicense', 'sesskey' => sesskey()]);
    $togglelabel = get_string('deactivatelicense', 'local_coursedesignmauri');
    $togglebtnclass = 'btn btn-sm btn-outline-secondary';
} else if ($trialexpired) {
    $statusclass = 'alert alert-danger d-flex align-items-center justify-content-between';
    $statustext = get_string('trialnoticestructure', 'local_coursedesignmauri', $renewaldate);
    $toggleurl = new moodle_url('/local/coursedesignmauri/manage.php', ['action' => 'activatelicense', 'sesskey' => sesskey()]);
    $togglelabel = get_string('activatelicense', 'local_coursedesignmauri');
    $togglebtnclass = 'btn btn-sm btn-primary';
} else {
    $statusclass = 'alert alert-info d-flex align-items-center justify-content-between';
    $statustext = get_string('licensestatustrial', 'local_coursedesignmauri', (object) [
        'days' => $remainingdays,
        'date' => $renewaldate,
    ]);
    $toggleurl = new moodle_url('/local/coursedesignmauri/manage.php', ['action' => 'activatelicense', 'sesskey' => sesskey()]);
    $togglelabel = get_string('activatelicense', 'local_coursedesignmauri');
    $togglebtnclass = 'btn btn-sm btn-outline-primary';
}

echo html_writer::div(
    html_writer::span($statustext) . ' ' . html_writer::link($toggleurl, $togglelabel, ['class' => $togglebtnclass]),
    $statusclass . ' mb-3'
);

$logosenabled = template_manager::are_logos_enabled();
if ($logosenabled) {
    $logosclass = 'alert alert-secondary d-flex align-items-center justify-content-between';
    $logostext = get_string('logosstatusenabled', 'local_coursedesignmauri');
    $logosurl = new moodle_url('/local/coursedesignmauri/manage.php', ['action' => 'disablelogos', 'sesskey' => sesskey()]);
    $logoslabel = get_string('disablelogosbtn', 'local_coursedesignmauri');
    $logosbtnclass = 'btn btn-sm btn-outline-danger';
} else {
    $logosclass = 'alert alert-secondary d-flex align-items-center justify-content-between';
    $logostext = get_string('logosstatusdisabled', 'local_coursedesignmauri');
    $logosurl = new moodle_url('/local/coursedesignmauri/manage.php', ['action' => 'enablelogos', 'sesskey' => sesskey()]);
    $logoslabel = get_string('enablelogosbtn', 'local_coursedesignmauri');
    $logosbtnclass = 'btn btn-sm btn-outline-primary';
}

echo html_writer::div(
    html_writer::span($logostext) . ' ' . html_writer::link($logosurl, $logoslabel, ['class' => $logosbtnclass]),
    $logosclass . ' mb-3'
);

if (!$trialexpired) {
    echo html_writer::div(
        html_writer::link(
            new moodle_url('/local/coursedesignmauri/edit.php'),
            get_string('createtemplate', 'local_coursedesignmauri'),
            ['class' => 'btn btn-primary']
        ),
        'mb-3'
    );
}

$templates = template_manager::get_templates();

if (empty($templates)) {
    echo $OUTPUT->notification(get_string('notemplates', 'local_coursedesignmauri'), \core\output\notification::NOTIFY_INFO);
} else {
    $table = new html_table();
    $table->head = [
        get_string('templatename', 'local_coursedesignmauri'),
        get_string('structuretype', 'local_coursedesignmauri'),
        get_string('welcometitle', 'local_coursedesignmauri'),
        get_string('syllabustitle', 'local_coursedesignmauri'),
        get_string('actions'),
    ];
    $table->attributes['class'] = 'generaltable table table-striped';

    foreach ($templates as $tpl) {
        $namehtml = format_string($tpl->name);
        if (!empty($tpl->isdefault)) {
            $namehtml .= ' ' . html_writer::tag('span', get_string('defaultbadge', 'local_coursedesignmauri'), [
                'class' => 'badge badge-success bg-success text-white',
            ]);
        }

        if ($tpl->structuretype === template_manager::STRUCTURE_WEEKS) {
            $structuredesc = get_string('structureweekssummary', 'local_coursedesignmauri', template_manager::DEFAULT_WEEKS);
        } else {
            $structuredesc = get_string('structureunitssummary', 'local_coursedesignmauri', (int) $tpl->unitcount);
        }

        $actions = [];
        $actions[] = html_writer::link(
            new moodle_url('/local/coursedesignmauri/edit.php', ['id' => $tpl->id]),
            get_string('edit'),
            ['class' => 'btn btn-sm btn-outline-primary mr-1 me-1']
        );

        if (empty($tpl->isdefault)) {
            $actions[] = html_writer::link(
                new moodle_url('/local/coursedesignmauri/manage.php', [
                    'action' => 'setdefault',
                    'id' => $tpl->id,
                    'sesskey' => sesskey(),
                ]),
                get_string('makedefault', 'local_coursedesignmauri'),
                ['class' => 'btn btn-sm btn-outline-secondary mr-1 me-1']
            );
        }

        $deleteurl = new moodle_url('/local/coursedesignmauri/manage.php', [
            'action' => 'delete',
            'id' => $tpl->id,
            'sesskey' => sesskey(),
        ]);
        $confirmaction = new confirm_action(get_string('confirmdelete', 'local_coursedesignmauri'));
        $actions[] = $OUTPUT->action_link(
            $deleteurl,
            get_string('delete'),
            $confirmaction,
            ['class' => 'btn btn-sm btn-outline-danger']
        );

        $table->data[] = [
            $namehtml,
            s($structuredesc),
            format_string($tpl->welcometitle),
            format_string($tpl->syllabustitle),
            implode(' ', $actions),
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
