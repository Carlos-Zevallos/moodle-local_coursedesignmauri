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
 * Form to create or edit reusable course templates.
 *
 * @package    local_coursedesignmauri
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_coursedesignmauri\form;

use context_system;
use local_coursedesignmauri\template_manager;
use moodleform;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Moodle form for creating and editing saved course templates.
 */
class template_form extends moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    protected function definition(): void {
        $mform = $this->_form;
        $systemcontext = context_system::instance();

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('header', 'generalhdr', get_string('templategeneral', 'local_coursedesignmauri'));

        $mform->addElement('text', 'name', get_string('templatename', 'local_coursedesignmauri'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('required'), 'required', null, 'client');

        $mform->addElement('textarea', 'description', get_string('templatedescription', 'local_coursedesignmauri'), [
            'rows' => 3,
            'cols' => 60,
        ]);
        $mform->setType('description', PARAM_TEXT);

        $mform->addElement('advcheckbox', 'isdefault', get_string('isdefault', 'local_coursedesignmauri'));
        $mform->setDefault('isdefault', 0);

        $mform->addElement('header', 'structurehdr', get_string('structureheader', 'local_coursedesignmauri'));

        $structureoptions = [
            template_manager::STRUCTURE_WEEKS => get_string('structureweeks', 'local_coursedesignmauri'),
            template_manager::STRUCTURE_UNITS => get_string('structureunits', 'local_coursedesignmauri'),
        ];
        $mform->addElement('select', 'structuretype', get_string('structuretype', 'local_coursedesignmauri'), $structureoptions);
        $mform->setDefault('structuretype', template_manager::STRUCTURE_WEEKS);

        $mform->addElement(
            'static',
            'weeksinfo',
            get_string('weeksautocreatedlabel', 'local_coursedesignmauri'),
            '<div class="alert alert-info mb-0">'
            . get_string('weeksautocreateddesc', 'local_coursedesignmauri', template_manager::DEFAULT_WEEKS)
            . '</div>'
        );
        $mform->hideIf('weeksinfo', 'structuretype', 'neq', template_manager::STRUCTURE_WEEKS);

        $mform->addElement('text', 'unitcount', get_string('unitcount', 'local_coursedesignmauri'), ['size' => 4]);
        $mform->setType('unitcount', PARAM_INT);
        $mform->setDefault('unitcount', template_manager::DEFAULT_UNITS);
        $mform->hideIf('unitcount', 'structuretype', 'neq', template_manager::STRUCTURE_UNITS);

        $mform->addElement('header', 'welcomehdr', get_string('welcomeheader', 'local_coursedesignmauri'));

        $mform->addElement('text', 'welcometitle', get_string('welcometitle', 'local_coursedesignmauri'), ['size' => 60]);
        $mform->setType('welcometitle', PARAM_TEXT);
        $mform->addRule('welcometitle', get_string('required'), 'required', null, 'client');
        $mform->setDefault('welcometitle', get_string('defaultwelcometitle', 'local_coursedesignmauri'));

        $editoroptions = [
            'maxfiles' => 0,
            'trusttext' => false,
            'context' => $systemcontext,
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

        $mform->addElement('header', 'syllabushdr', get_string('syllabusheader', 'local_coursedesignmauri'));

        $mform->addElement('text', 'syllabustitle', get_string('syllabustitle', 'local_coursedesignmauri'), ['size' => 60]);
        $mform->setType('syllabustitle', PARAM_TEXT);
        $mform->addRule('syllabustitle', get_string('required'), 'required', null, 'client');
        $mform->setDefault('syllabustitle', get_string('defaultsyllabustitle', 'local_coursedesignmauri'));

        $mform->addElement('textarea', 'syllabusintro', get_string('syllabusintro', 'local_coursedesignmauri'), [
            'rows' => 3,
            'cols' => 60,
        ]);
        $mform->setType('syllabusintro', PARAM_RAW);
        $mform->setDefault('syllabusintro', strip_tags(get_string('defaultsyllabusintro', 'local_coursedesignmauri')));

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Form validation.
     *
     * @param array $data Form data.
     * @param array $files Uploaded files.
     * @return array Errors.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        if (($data['structuretype'] ?? '') === template_manager::STRUCTURE_UNITS) {
            $unitcount = (int) ($data['unitcount'] ?? 0);
            if ($unitcount < 1 || $unitcount > 30) {
                $errors['unitcount'] = get_string('errorunitcount', 'local_coursedesignmauri');
            }
        }

        if (trim((string) ($data['welcomecontent_editor']['text'] ?? '')) === '') {
            $errors['welcomecontent_editor'] = get_string('required');
        }

        return $errors;
    }
}
