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
 * Ayuda: origen del plugin y enlace a la extensión de Chrome.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use block_fpfacilitador\local\branding;

$courseid = optional_param('courseid', 0, PARAM_INT);

if ($courseid && $courseid != SITEID) {
    $course = get_course($courseid);
    require_login($course);
    $context = context_course::instance($course->id);
    $PAGE->set_heading(format_string($course->fullname));
} else {
    require_login();
    $context = context_system::instance();
    $PAGE->set_heading(get_string('pluginname', 'block_fpfacilitador'));
}
if (isguestuser()) {
    throw new require_login_exception('Guests are not allowed here.');
}

$url = new moodle_url('/blocks/fpfacilitador/ayuda.php', $courseid ? ['courseid' => $courseid] : []);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout($courseid ? 'incourse' : 'standard');
$PAGE->set_title(get_string('help_title', 'block_fpfacilitador'));
$PAGE->navbar->add(get_string('help_title', 'block_fpfacilitador'), $url);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('help_title', 'block_fpfacilitador'));
echo $OUTPUT->render_from_template('block_fpfacilitador/ayuda', [
    'extensionurl' => branding::EXTENSION_URL,
    'footer' => branding::footer_data(),
]);
echo $OUTPUT->footer();
