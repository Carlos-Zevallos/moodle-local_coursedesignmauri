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
 * Form to configure and apply a course template inside a Moodle course.
 *
 * @package    local_coursedesignmauri
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_coursedesignmauri\form;

use context_course;
use context_user;
use local_coursedesignmauri\template_manager;
use moodleform;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Moodle form for applying a course template.
 */
class apply_form extends moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    protected function definition(): void {
        $mform = $this->_form;
        $course = $this->_customdata['course'];
        $templates = $this->_customdata['templates'] ?? [];
        $selectedtemplate = $this->_customdata['selectedtemplate'];
        $hasexisting = !empty($this->_customdata['hasexisting']);
        $teachers = $this->_customdata['teachers'] ?? [];
        $hasmultipleteachers = !empty($this->_customdata['hasmultipleteachers']);
        $availableformats = $this->_customdata['availableformats'] ?? ['onetopic' => false, 'tiles' => false];
        $trialstate = $this->_customdata['trialstate'] ?? template_manager::get_trial_state();
        $coursecontext = context_course::instance($course->id);

        $mform->addElement('hidden', 'id', $course->id);
        $mform->setType('id', PARAM_INT);

        // Optional saved template selector if templates exist.
        if (!empty($templates)) {
            $mform->addElement('header', 'templateselectionhdr', get_string('selecttemplateheader', 'local_coursedesignmauri'));
            $options = [];
            foreach ($templates as $tpl) {
                $label = format_string($tpl->name);
                if (!empty($tpl->isdefault)) {
                    $label .= ' (' . get_string('defaultbadge', 'local_coursedesignmauri') . ')';
                }
                $options[$tpl->id] = $label;
            }
            $mform->addElement('select', 'templateid', get_string('savedtemplate', 'local_coursedesignmauri'), $options, [
                'data-coursedesignmauri-selector' => '1',
            ]);
            $mform->setDefault('templateid', $selectedtemplate->id ?? 0);
            $mform->addHelpButton('templateid', 'savedtemplate', 'local_coursedesignmauri');
        } else {
            $mform->addElement('hidden', 'templateid', 0);
            $mform->setType('templateid', PARAM_INT);
        }

        // Section structure configuration:
        // - Single teacher: Por semanas (17) o Por unidades.
        // - Multiple teachers (>1): ONLY Pestaña o Mosaico.
        $mform->addElement('header', 'structurehdr', get_string('structureheader', 'local_coursedesignmauri'));

        $renewaldate = userdate((int) ($trialstate['expiresat'] ?? time()), get_string('strftimedatefullshort', 'langconfig'));

        if (!empty($trialstate['isfirstday'])) {
            $mform->addElement(
                'static',
                'trialstructurenotice',
                get_string('trialfreemodetitle', 'local_coursedesignmauri'),
                '<div class="alert alert-info mb-0">'
                . '<strong>' . s(get_string('trialfreemodetitle', 'local_coursedesignmauri')) . ':</strong> '
                . get_string('trialfreeday1notice', 'local_coursedesignmauri', (object) [
                    'days' => template_manager::TRIAL_DAYS,
                    'date' => $renewaldate,
                ])
                . '</div>'
            );
        } else if (!empty($trialstate['isnearexpiry'])) {
            $mform->addElement(
                'static',
                'trialstructurenotice',
                get_string('trialnoticetitle', 'local_coursedesignmauri'),
                '<div class="alert alert-warning mb-0">'
                . '<strong>' . s(get_string('trialnoticetitle', 'local_coursedesignmauri')) . ':</strong> '
                . get_string('trialnearexpirynotice', 'local_coursedesignmauri', (object) [
                    'days' => (int) $trialstate['remainingdays'],
                    'date' => $renewaldate,
                ])
                . '</div>'
            );
        } else if (!empty($trialstate['isexpired'])) {
            $mform->addElement(
                'static',
                'trialstructurenotice',
                get_string('trialnoticetitle', 'local_coursedesignmauri'),
                '<div class="alert alert-danger mb-0">'
                . '<strong>' . s(get_string('trialnoticetitle', 'local_coursedesignmauri')) . ':</strong> '
                . get_string('trialnoticestructure', 'local_coursedesignmauri', $renewaldate)
                . '</div>'
            );
        }

        if ($hasmultipleteachers) {
            $teachernames = array_map(static function ($t) {
                return s($t->fullname);
            }, $teachers);
            $mform->addElement(
                'static',
                'multipleteachersnotice',
                get_string('multipleteacherslabel', 'local_coursedesignmauri'),
                '<div class="alert alert-success mb-0">'
                . get_string('multipleteachersdesc', 'local_coursedesignmauri', (object) [
                    'count' => count($teachers),
                    'names' => implode(', ', $teachernames),
                ])
                . '</div>'
            );

            $structureoptions = [
                template_manager::STRUCTURE_TABS => get_string('structuretabs', 'local_coursedesignmauri'),
                template_manager::STRUCTURE_TILES => get_string('structuretiles', 'local_coursedesignmauri'),
            ];
            $defaultstructure = $this->_customdata['defaultmultistructure'] ?? template_manager::STRUCTURE_TABS;
        } else {
            $structureoptions = [
                template_manager::STRUCTURE_WEEKS => get_string('structureweeks', 'local_coursedesignmauri'),
                template_manager::STRUCTURE_UNITS => get_string('structureunits', 'local_coursedesignmauri'),
            ];
            $defaultstructure = $selectedtemplate->structuretype ?? template_manager::STRUCTURE_WEEKS;
        }

        $mform->addElement('select', 'structuretype', get_string('structuretype', 'local_coursedesignmauri'), $structureoptions);
        $mform->setDefault('structuretype', $defaultstructure);
        $mform->addHelpButton('structuretype', 'structuretype', 'local_coursedesignmauri');

        if ($hasmultipleteachers) {
            $tabsengine = !empty($availableformats['onetopic'])
                ? get_string('engine_onetopic', 'local_coursedesignmauri')
                : get_string('engine_builtin_tabs', 'local_coursedesignmauri');
            $mform->addElement(
                'static',
                'tabsinfo',
                get_string('tabsautocreatedlabel', 'local_coursedesignmauri'),
                '<div class="alert alert-info mb-0">'
                . get_string('tabsautocreateddesc', 'local_coursedesignmauri', (object) [
                    'count' => count($teachers),
                    'weeks' => template_manager::DEFAULT_WEEKS,
                    'engine' => $tabsengine,
                ])
                . '</div>'
            );
            $mform->hideIf('tabsinfo', 'structuretype', 'neq', template_manager::STRUCTURE_TABS);

            $tilesengine = get_string('engine_builtin_tiles', 'local_coursedesignmauri');
            $mform->addElement(
                'static',
                'tilesinfo',
                get_string('tilesautocreatedlabel', 'local_coursedesignmauri'),
                '<div class="alert alert-info mb-0">'
                . get_string('tilesautocreateddesc', 'local_coursedesignmauri', (object) [
                    'count' => count($teachers),
                    'weeks' => template_manager::DEFAULT_WEEKS,
                    'engine' => $tilesengine,
                ])
                . '</div>'
            );
            $mform->hideIf('tilesinfo', 'structuretype', 'neq', template_manager::STRUCTURE_TILES);

            // Second selector inside Pestaña/Mosaico: Por semanas (17 automáticas) o Por unidades (4 por defecto).
            $suboptions = [
                template_manager::STRUCTURE_WEEKS => get_string('structureweeks', 'local_coursedesignmauri'),
                template_manager::STRUCTURE_UNITS => get_string(
                    'structureunitsdefault',
                    'local_coursedesignmauri',
                    template_manager::DEFAULT_UNITS
                ),
            ];
            $mform->addElement(
                'select',
                'substructuretype',
                get_string('substructuretype', 'local_coursedesignmauri'),
                $suboptions
            );
            $mform->setDefault('substructuretype', $this->_customdata['defaultsubstructure'] ?? template_manager::STRUCTURE_WEEKS);
            $mform->addHelpButton('substructuretype', 'substructuretype', 'local_coursedesignmauri');

            $mform->addElement(
                'static',
                'multiweeksinfo',
                get_string('weeksautocreatedlabel', 'local_coursedesignmauri'),
                '<div class="alert alert-info mb-0">'
                . get_string('multiweeksautocreateddesc', 'local_coursedesignmauri', template_manager::DEFAULT_WEEKS)
                . '</div>'
            );
            $mform->hideIf('multiweeksinfo', 'substructuretype', 'neq', template_manager::STRUCTURE_WEEKS);

            $mform->addElement('text', 'unitcount', get_string('unitcount', 'local_coursedesignmauri'), ['size' => 4]);
            $mform->setType('unitcount', PARAM_INT);
            $mform->setDefault('unitcount', $this->_customdata['defaultunitcount'] ?? template_manager::DEFAULT_UNITS);
            $mform->addHelpButton('unitcount', 'unitcount', 'local_coursedesignmauri');
            $mform->hideIf('unitcount', 'substructuretype', 'neq', template_manager::STRUCTURE_UNITS);
        } else {
            $mform->addElement(
                'static',
                'weeksinfo',
                get_string('weeksautocreatedlabel', 'local_coursedesignmauri'),
                '<div class="alert alert-info mb-0">'
                . get_string('weeksautocreateddesc', 'local_coursedesignmauri', template_manager::DEFAULT_WEEKS)
                . '</div>'
            );
            $mform->hideIf('weeksinfo', 'structuretype', 'neq', template_manager::STRUCTURE_WEEKS);

            $mform->addElement('advcheckbox', 'nameweeks', get_string('nameweeks', 'local_coursedesignmauri'));
            $mform->setDefault('nameweeks', 1);
            $mform->addHelpButton('nameweeks', 'nameweeks', 'local_coursedesignmauri');
            $mform->hideIf('nameweeks', 'structuretype', 'neq', template_manager::STRUCTURE_WEEKS);

            $mform->addElement('text', 'unitcount', get_string('unitcount', 'local_coursedesignmauri'), ['size' => 4]);
            $mform->setType('unitcount', PARAM_INT);
            $mform->setDefault('unitcount', $selectedtemplate->unitcount ?? template_manager::DEFAULT_UNITS);
            $mform->addHelpButton('unitcount', 'unitcount', 'local_coursedesignmauri');
            $mform->hideIf('unitcount', 'structuretype', 'neq', template_manager::STRUCTURE_UNITS);
        }

        // Item 1: Editable "Bienvenidos al curso" announcement with institutional and school logo boxes.
        $mform->addElement('header', 'welcomehdr', get_string('welcomeheader', 'local_coursedesignmauri'));

        if (!empty($trialstate['isfirstday'])) {
            $mform->addElement(
                'static',
                'trialwelcomenotice',
                get_string('trialfreemodetitle', 'local_coursedesignmauri'),
                '<div class="alert alert-info mb-0">'
                . '<strong>' . s(get_string('trialfreemodetitle', 'local_coursedesignmauri')) . ':</strong> '
                . get_string('trialfreeday1notice', 'local_coursedesignmauri', (object) [
                    'days' => template_manager::TRIAL_DAYS,
                    'date' => $renewaldate,
                ])
                . '</div>'
            );
        } else if (!empty($trialstate['isnearexpiry'])) {
            $mform->addElement(
                'static',
                'trialwelcomenotice',
                get_string('trialnoticetitle', 'local_coursedesignmauri'),
                '<div class="alert alert-warning mb-0">'
                . '<strong>' . s(get_string('trialnoticetitle', 'local_coursedesignmauri')) . ':</strong> '
                . get_string('trialnearexpirynotice', 'local_coursedesignmauri', (object) [
                    'days' => (int) $trialstate['remainingdays'],
                    'date' => $renewaldate,
                ])
                . '</div>'
            );
        } else if (!empty($trialstate['isexpired'])) {
            $mform->addElement(
                'static',
                'trialwelcomenotice',
                get_string('trialnoticetitle', 'local_coursedesignmauri'),
                '<div class="alert alert-danger mb-0">'
                . '<strong>' . s(get_string('trialnoticetitle', 'local_coursedesignmauri')) . ':</strong> '
                . get_string('trialnoticewelcome', 'local_coursedesignmauri', $renewaldate)
                . '</div>'
            );
        }

        if (template_manager::are_logos_enabled()) {
            $previewboxstyle = 'width: 140px; height: 90px; background: #fff; border: 2px dashed #6c9bd2; '
                . 'border-radius: 6px; padding: 6px; display: flex; align-items: center; justify-content: center; '
                . 'text-align: center;';
            $mform->addElement(
                'static',
                'welcomelogopreview',
                get_string('welcomelogoslayout', 'local_coursedesignmauri'),
                '<div class="local-cdm-form-logo-preview p-3 bg-light border rounded">'
                . '<div class="d-flex justify-content-between align-items-center mb-2" style="gap: 1rem;">'
                . '<div class="local-cdm-logo-box" style="' . $previewboxstyle . '">'
                . '<span class="small text-muted">' . s(get_string('addinstitutionallogo', 'local_coursedesignmauri')) . '</span>'
                . '</div>'
                . '<div class="local-cdm-logo-box" style="' . $previewboxstyle . '">'
                . '<span class="small text-muted">' . s(get_string('addschoollogo', 'local_coursedesignmauri')) . '</span>'
                . '</div>'
                . '</div>'
                . '<div class="text-center small text-muted">'
                . s(get_string('welcomelogoslayoutdesc', 'local_coursedesignmauri'))
                . '</div>'
                . '</div>'
            );

            $logofileoptions = [
                'subdirs' => 0,
                'maxbytes' => $course->maxbytes ?? 0,
                'maxfiles' => 1,
                'accepted_types' => ['web_image'],
            ];
            $mform->addElement(
                'filemanager',
                'logoinstitutional',
                get_string('logoinstitutional', 'local_coursedesignmauri'),
                null,
                $logofileoptions
            );
            $mform->addHelpButton('logoinstitutional', 'logoinstitutional', 'local_coursedesignmauri');

            $mform->addElement(
                'filemanager',
                'logoschool',
                get_string('logoschool', 'local_coursedesignmauri'),
                null,
                $logofileoptions
            );
            $mform->addHelpButton('logoschool', 'logoschool', 'local_coursedesignmauri');
        }

        $mform->addElement('text', 'welcometitle', get_string('welcometitle', 'local_coursedesignmauri'), ['size' => 60]);
        $mform->setType('welcometitle', PARAM_TEXT);
        $mform->addRule('welcometitle', get_string('required'), 'required', null, 'client');
        $mform->setDefault(
            'welcometitle',
            $selectedtemplate->welcometitle ?? get_string('defaultwelcometitle', 'local_coursedesignmauri')
        );

        $editoroptions = [
            'maxfiles' => EDITOR_UNLIMITED_FILES,
            'maxbytes' => $course->maxbytes ?? 0,
            'trusttext' => false,
            'context' => $coursecontext,
            'noclean' => true,
        ];
        $mform->addElement(
            'editor',
            'welcomecontent_editor',
            get_string('welcomecontent', 'local_coursedesignmauri'),
            ['rows' => 8],
            $editoroptions
        );
        $mform->setType('welcomecontent_editor', PARAM_RAW);
        $mform->addHelpButton('welcomecontent_editor', 'welcomecontent', 'local_coursedesignmauri');

        // Item 2: "Sílabo" file resource.
        $mform->addElement('header', 'syllabushdr', get_string('syllabusheader', 'local_coursedesignmauri'));

        $mform->addElement('text', 'syllabustitle', get_string('syllabustitle', 'local_coursedesignmauri'), ['size' => 60]);
        $mform->setType('syllabustitle', PARAM_TEXT);
        $mform->addRule('syllabustitle', get_string('required'), 'required', null, 'client');
        $mform->setDefault(
            'syllabustitle',
            $selectedtemplate->syllabustitle ?? get_string('defaultsyllabustitle', 'local_coursedesignmauri')
        );

        $mform->addElement(
            'textarea',
            'syllabusintro',
            get_string('syllabusintro', 'local_coursedesignmauri'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType('syllabusintro', PARAM_RAW);
        $mform->setDefault(
            'syllabusintro',
            strip_tags((string) ($selectedtemplate->syllabusintro ?? get_string('defaultsyllabusintro', 'local_coursedesignmauri')))
        );

        $filemanageroptions = [
            'subdirs' => 0,
            'maxbytes' => $course->maxbytes ?? 0,
            'maxfiles' => 1,
            'accepted_types' => '*',
        ];
        $mform->addElement(
            'filemanager',
            'syllabusfile',
            get_string('syllabusfile', 'local_coursedesignmauri'),
            null,
            $filemanageroptions
        );
        $mform->addRule('syllabusfile', get_string('errorsyllabusrequired', 'local_coursedesignmauri'), 'required', null, 'client');
        $mform->addHelpButton('syllabusfile', 'syllabusfile', 'local_coursedesignmauri');

        if ($hasexisting) {
            $mform->addElement('header', 'existinghdr', get_string('existingheader', 'local_coursedesignmauri'));
            $existingoptions = [
                'update' => get_string('existingactionupdate', 'local_coursedesignmauri'),
                'append' => get_string('existingactionappend', 'local_coursedesignmauri'),
            ];
            $mform->addElement(
                'select',
                'existingaction',
                get_string('existingaction', 'local_coursedesignmauri'),
                $existingoptions
            );
            $mform->setDefault('existingaction', 'update');
        } else {
            $mform->addElement('hidden', 'existingaction', 'update');
            $mform->setType('existingaction', PARAM_ALPHA);
        }

        if (!empty($trialstate['isexpired'])) {
            $lockedfields = [
                'templateid',
                'structuretype',
                'substructuretype',
                'unitcount',
                'nameweeks',
                'welcometitle',
                'welcomecontent_editor',
                'logoinstitutional',
                'logoschool',
                'syllabustitle',
                'syllabusintro',
                'syllabusfile',
                'existingaction',
            ];
            foreach ($lockedfields as $fieldname) {
                if ($mform->elementExists($fieldname)) {
                    $mform->freeze($fieldname);
                }
            }
            $mform->addElement('cancel', 'cancel', get_string('backtocourse', 'local_coursedesignmauri'));
        } else {
            $this->add_action_buttons(true, get_string('applytemplatebtn', 'local_coursedesignmauri'));
        }
    }

    /**
     * Validates trial lock, unit count, and mandatory syllabus upload across all formats.
     *
     * @param array $data Form data.
     * @param array $files Uploaded files.
     * @return array Validation errors.
     */
    public function validation($data, $files): array {
        global $USER;

        $errors = parent::validation($data, $files);
        if (template_manager::is_trial_expired()) {
            $errors['structuretype'] = get_string('errortrialexpiredlocked', 'local_coursedesignmauri');
            return $errors;
        }
        $hasmultipleteachers = !empty($this->_customdata['hasmultipleteachers']);
        $structuretype = (string) ($data['structuretype'] ?? '');
        $substructuretype = (string) ($data['substructuretype'] ?? template_manager::STRUCTURE_WEEKS);

        if ($hasmultipleteachers) {
            if ($structuretype !== template_manager::STRUCTURE_TABS
                && $structuretype !== template_manager::STRUCTURE_TILES) {
                $errors['structuretype'] = get_string('required');
            }
            if ($substructuretype !== template_manager::STRUCTURE_WEEKS
                && $substructuretype !== template_manager::STRUCTURE_UNITS) {
                $errors['substructuretype'] = get_string('required');
            }
            if ($substructuretype === template_manager::STRUCTURE_UNITS) {
                $unitcount = (int) ($data['unitcount'] ?? 0);
                if ($unitcount < 1 || $unitcount > 30) {
                    $errors['unitcount'] = get_string('errorunitcount', 'local_coursedesignmauri');
                }
            }
        } else if ($structuretype === template_manager::STRUCTURE_UNITS) {
            $unitcount = (int) ($data['unitcount'] ?? 0);
            if ($unitcount < 1 || $unitcount > 30) {
                $errors['unitcount'] = get_string('errorunitcount', 'local_coursedesignmauri');
            }
        }

        if (trim((string) ($data['welcomecontent_editor']['text'] ?? '')) === '') {
            $errors['welcomecontent_editor'] = get_string('required');
        }

        $draftitemid = (int) ($data['syllabusfile'] ?? 0);
        $hasfile = false;
        if ($draftitemid > 0 && !empty($USER->id)) {
            $fs = get_file_storage();
            $usercontext = context_user::instance($USER->id);
            $draftfiles = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftitemid, 'id', false);
            $hasfile = !empty($draftfiles);
        }
        if (!$hasfile) {
            $errors['syllabusfile'] = get_string('errorsyllabusrequired', 'local_coursedesignmauri');
        }

        return $errors;
    }
}
