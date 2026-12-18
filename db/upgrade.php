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
 * Upgrade steps for local_coursedesignmauri.
 *
 * @package    local_coursedesignmauri
 * @copyright  2026 Mauri Course Design
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Executes upgrade steps for local_coursedesignmauri.
 *
 * @param int $oldversion Previous plugin version.
 * @return bool
 */
function xmldb_local_coursedesignmauri_upgrade(int $oldversion): bool {
    if ($oldversion < 2026121705) {
        \local_coursedesignmauri\template_manager::repair_all_courses_integrity();
        upgrade_plugin_savepoint(true, 2026121705, 'local', 'coursedesignmauri');
    }
    if ($oldversion < 2026121706) {
        \local_coursedesignmauri\template_manager::cleanup_legacy_notice_labels();
        upgrade_plugin_savepoint(true, 2026121706, 'local', 'coursedesignmauri');
    }
    if ($oldversion < 2026121710) {
        \local_coursedesignmauri\template_manager::convert_fixed_logos_to_editable();
        upgrade_plugin_savepoint(true, 2026121710, 'local', 'coursedesignmauri');
    }
    if ($oldversion < 2026121800) {
        \local_coursedesignmauri\template_manager::repair_existing_pptx_resources();
        upgrade_plugin_savepoint(true, 2026121800, 'local', 'coursedesignmauri');
    }
    return true;
}
