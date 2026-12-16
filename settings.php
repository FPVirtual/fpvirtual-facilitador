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
 * Ajustes del bloque.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $plugin = 'block_fpfacilitador';

    // Presentación.
    $settings->add(new admin_setting_heading("$plugin/display",
        get_string('settings_display', $plugin), ''));
    $settings->add(new admin_setting_configselect("$plugin/position",
        get_string('position', $plugin), get_string('position_desc', $plugin), 'content', [
            'content' => get_string('position_content', $plugin),
            'region' => get_string('position_region', $plugin),
        ]));
    $settings->add(new admin_setting_configselect("$plugin/license",
        get_string('license', $plugin), get_string('license_desc', $plugin), 'by-nc-sa', [
            'by' => 'CC BY 4.0',
            'by-sa' => 'CC BY-SA 4.0',
            'by-nc' => 'CC BY-NC 4.0',
            'by-nc-sa' => 'CC BY-NC-SA 4.0',
        ]));

    // Acceso.
    $settings->add(new admin_setting_heading("$plugin/access",
        get_string('settings_access', $plugin), get_string('settings_access_desc', $plugin)));
    $settings->add(new admin_setting_configtext("$plugin/jefaturarole",
        get_string('jefaturarole', $plugin), get_string('jefaturarole_desc', $plugin),
        'jefatura-estudios', PARAM_ALPHANUMEXT));
    $settings->add(new admin_setting_configtext("$plugin/jefaturascourse",
        get_string('jefaturascourse', $plugin), get_string('jefaturascourse_desc', $plugin), '', PARAM_TEXT));

    // Inactividad.
    $settings->add(new admin_setting_heading("$plugin/inactivity",
        get_string('settings_inactivity', $plugin), ''));
    $settings->add(new admin_setting_pickroles("$plugin/studentroles",
        get_string('studentroles', $plugin), get_string('studentroles_desc', $plugin), ['student']));
    $settings->add(new admin_setting_configtext("$plugin/excludedprefixes",
        get_string('excludedprefixes', $plugin), get_string('excludedprefixes_desc', $plugin), 'prof', PARAM_TEXT));
    $settings->add(new admin_setting_configtext("$plugin/mindays",
        get_string('mindays', $plugin), get_string('mindays_desc', $plugin), 7, PARAM_INT, 4));
    $settings->add(new admin_setting_configtext("$plugin/maxdays",
        get_string('maxdays', $plugin), get_string('maxdays_desc', $plugin), 10, PARAM_INT, 4));
    $settings->add(new admin_setting_configtext("$plugin/recentdays",
        get_string('recentdays', $plugin), get_string('recentdays_desc', $plugin), 7, PARAM_INT, 4));
    $settings->add(new admin_setting_configtext("$plugin/defaultsubject",
        get_string('defaultsubject', $plugin), get_string('placeholderhelp', $plugin),
        get_string('defaultsubject_value', $plugin), PARAM_TEXT, 60));
    $settings->add(new admin_setting_configtextarea("$plugin/defaultmessage",
        get_string('defaultmessage', $plugin), get_string('placeholderhelp', $plugin),
        get_string('defaultmessage_value', $plugin), PARAM_TEXT));
}
