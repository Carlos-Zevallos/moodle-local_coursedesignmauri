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
 * Admin settings for local_coursedesignmauri.
 *
 * @package    local_coursedesignmauri
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_coursedesignmauri',
        get_string('pluginname', 'local_coursedesignmauri')
    );
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configcheckbox(
            'local_coursedesignmauri/enablelogos',
            get_string('enablelogos', 'local_coursedesignmauri'),
            get_string('enablelogos_desc', 'local_coursedesignmauri'),
            1
        ));

        $apiurlsetting = new admin_setting_configtext(
            'local_coursedesignmauri/licenseapiurl',
            get_string('licenseapiurl', 'local_coursedesignmauri'),
            get_string('licenseapiurl_desc', 'local_coursedesignmauri'),
            '',
            PARAM_URL
        );
        $apiurlsetting->set_updatedcallback('\local_coursedesignmauri\template_manager::on_license_settings_updated');
        $settings->add($apiurlsetting);

        $licensekeysetting = new admin_setting_configpasswordunmask(
            'local_coursedesignmauri/licensekey',
            get_string('licensekey', 'local_coursedesignmauri'),
            get_string('licensekey_desc', 'local_coursedesignmauri'),
            ''
        );
        $licensekeysetting->set_updatedcallback('\local_coursedesignmauri\template_manager::on_license_settings_updated');
        $settings->add($licensekeysetting);
    }
}

if ($hassiteconfig
    || (!during_initial_install() && has_capability('local/coursedesignmauri:manage', context_system::instance()))) {
    $ADMIN->add('courses', new admin_externalpage(
        'local_coursedesignmauri_manage',
        get_string('managetemplates', 'local_coursedesignmauri'),
        new moodle_url('/local/coursedesignmauri/manage.php'),
        'local/coursedesignmauri:manage'
    ));
}
