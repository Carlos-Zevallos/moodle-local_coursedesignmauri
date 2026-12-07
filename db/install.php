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
 * Post-installation script for local_coursedesignmauri.
 *
 * @package    local_coursedesignmauri
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Seeds the default course template and initial configuration on plugin installation.
 *
 * @return void
 */
function xmldb_local_coursedesignmauri_install(): void {
    global $DB, $USER;

    $now = time();
    if (!get_config('local_coursedesignmauri', 'installedat')) {
        set_config('installedat', $now, 'local_coursedesignmauri');
    }
    if (get_config('local_coursedesignmauri', 'enablelogos') === false) {
        set_config('enablelogos', 1, 'local_coursedesignmauri');
    }

    if ($DB->record_exists('local_coursedesignmauri', [])) {
        return;
    }

    $defaulttemplate = (object) [
        'name' => get_string('defaulttemplatename', 'local_coursedesignmauri'),
        'description' => get_string('defaulttemplatedesc', 'local_coursedesignmauri'),
        'structuretype' => 'weeks',
        'unitcount' => 4,
        'weekcount' => 17,
        'welcometitle' => get_string('defaultwelcometitle', 'local_coursedesignmauri'),
        'welcomecontent' => \local_coursedesignmauri\template_manager::get_default_welcome_html(),
        'welcomecontentformat' => FORMAT_HTML,
        'syllabustitle' => get_string('defaultsyllabustitle', 'local_coursedesignmauri'),
        'syllabusintro' => get_string('defaultsyllabusintro', 'local_coursedesignmauri'),
        'isdefault' => 1,
        'usermodified' => $USER->id ?? 0,
        'timecreated' => $now,
        'timemodified' => $now,
    ];

    $DB->insert_record('local_coursedesignmauri', $defaulttemplate);
}
