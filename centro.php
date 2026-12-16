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
 * Inactividad del centro (jefaturas): alumnado sin actividad en TODOS sus módulos del centro.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/csvlib.class.php');

use block_fpfacilitador\local\branding;
use block_fpfacilitador\local\centres;
use block_fpfacilitador\local\inactivity;

$courseid = optional_param('courseid', 0, PARAM_INT);
$categoryid = optional_param('categoryid', 0, PARAM_INT);
$filter = optional_param('filter', inactivity::HIGH, PARAM_ALPHA);
$studentid = optional_param('userid', 0, PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);

if (!in_array($filter, inactivity::filters(), true)) {
    $filter = inactivity::HIGH;
}

$courseid = $courseid ?: centres::jefaturas_courseid();
if ($courseid) {
    $course = get_course($courseid);
    require_login($course);
    $context = context_course::instance($course->id);
} else {
    require_login();
    $context = context_system::instance();
}

$allowed = centres::for_user();
if (!$allowed) {
    throw new required_capability_exception($context, 'block/fpfacilitador:view', 'nopermissions', '');
}
if (!$categoryid || !isset($allowed[$categoryid])) {
    $categoryid = (int) array_key_first($allowed);
}
$centre = $allowed[$categoryid];
$centrename = format_string($centre->name);

$baseurl = new moodle_url('/blocks/fpfacilitador/centro.php', ['courseid' => $courseid, 'categoryid' => $categoryid]);
$url = new moodle_url($baseurl, ['filter' => $filter]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout($courseid ? 'incourse' : 'standard');
$PAGE->set_title(get_string('centreinactivity', 'block_fpfacilitador') . ': ' . $centrename);
$PAGE->set_heading($courseid ? format_string($course->fullname) : $centrename);
$PAGE->navbar->add(get_string('centreinactivity', 'block_fpfacilitador'), $url);

$datefmt = get_string('strftimedatetimeshort', 'langconfig');
$profile = fn(int $id) => (new moodle_url('/user/profile.php', ['id' => $id]))->out(false);

// Detalle de un estudiante: sus módulos del centro y el último acceso a cada uno.
if ($studentid) {
    $student = core_user::get_user($studentid, '*', MUST_EXIST);
    $courses = inactivity::centre_courses_of($studentid, $categoryid);
    if (!$courses) {
        throw new moodle_exception('invaliduser');
    }
    $rows = [];
    foreach ($courses as $c) {
        $rows[] = [
            'name' => format_string($c->fullname),
            'url' => (new moodle_url('/course/view.php', ['id' => $c->id]))->out(false),
            'lastaccess' => $c->timeaccess ? userdate($c->timeaccess, $datefmt) : get_string('never', 'block_fpfacilitador'),
            'days' => $c->timeaccess ? inactivity::days_since((int) $c->timeaccess, time()) : '-',
        ];
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(fullname($student));
    echo $OUTPUT->render_from_template('block_fpfacilitador/centro_student', [
        'centrename' => $centrename,
        'profileurl' => $profile($studentid),
        'courses' => $rows,
        'backurl' => $url->out(false),
        'footer' => branding::footer_data(),
    ]);
    echo $OUTPUT->footer();
    exit;
}

$inactive = inactivity::get_centre_inactive($categoryid);
$students = $inactive[$filter];

if ($download === 'csv') {
    $writer = new csv_export_writer();
    $writer->set_filename(clean_filename('inactividad-' . $centre->name . '-' . $filter));
    $writer->add_data([
        get_string('fullname'),
        get_string('modules', 'block_fpfacilitador'),
        get_string('lastaccessany', 'block_fpfacilitador'),
        get_string('days', 'block_fpfacilitador'),
    ]);
    foreach ($students as $s) {
        $writer->add_data([
            $s->fullname,
            $s->courses,
            $s->lastaccess ? userdate($s->lastaccess, $datefmt) : get_string('never', 'block_fpfacilitador'),
            $s->days ?? '',
        ]);
    }
    $writer->download_file();
    exit;
}

$tabs = [];
foreach (inactivity::filters() as $f) {
    $tabs[] = [
        'label' => inactivity::filter_label($f),
        'count' => count($inactive[$f]),
        'url' => (new moodle_url($baseurl, ['filter' => $f]))->out(false),
        'active' => $f === $filter,
    ];
}
$rows = [];
foreach ($students as $s) {
    $rows[] = [
        'fullname' => $s->fullname,
        'profileurl' => $profile($s->id),
        'courses' => $s->courses,
        'lastaccess' => $s->lastaccess ? userdate($s->lastaccess, $datefmt) : get_string('never', 'block_fpfacilitador'),
        'days' => $s->days,
        'hasdays' => $s->days !== null,
        'detailurl' => (new moodle_url($url, ['userid' => $s->id]))->out(false),
    ];
}
$centreoptions = [];
if (count($allowed) > 1) {
    foreach ($allowed as $c) {
        $centreoptions[] = ['id' => $c->id, 'name' => format_string($c->name), 'selected' => $c->id === $categoryid];
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('centreinactivity', 'block_fpfacilitador') . ': ' . $centrename);
echo $OUTPUT->render_from_template('block_fpfacilitador/centro', [
    'formurl' => (new moodle_url('/blocks/fpfacilitador/centro.php'))->out(false),
    'courseid' => $courseid,
    'filter' => $filter,
    'centreoptions' => $centreoptions,
    'hascentreoptions' => !empty($centreoptions),
    'tabs' => $tabs,
    'filterlabel' => inactivity::filter_label($filter),
    'students' => $rows,
    'hasstudents' => !empty($rows),
    'downloadurl' => (new moodle_url($url, ['download' => 'csv']))->out(false),
    'footer' => branding::footer_data(),
]);
echo $OUTPUT->footer();
