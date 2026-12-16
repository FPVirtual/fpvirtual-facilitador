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
 * Inactividad del alumnado de un curso y aviso por correo interno (borrador en CCO).
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/user/lib.php');

use block_fpfacilitador\form\notice_form;
use block_fpfacilitador\local\access;
use block_fpfacilitador\local\branding;
use block_fpfacilitador\local\history;
use block_fpfacilitador\local\inactivity;
use block_fpfacilitador\local\mail;

$courseid = required_param('courseid', PARAM_INT);
$filter = optional_param('filter', inactivity::HIGH, PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);

if (!in_array($filter, inactivity::filters(), true)) {
    $filter = inactivity::HIGH;
}

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability(access::CAP_VIEW, $context);

$baseurl = new moodle_url('/blocks/fpfacilitador/inactividad.php', ['courseid' => $course->id]);
$url = new moodle_url($baseurl, ['filter' => $filter]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('inactivity', 'block_fpfacilitador') . ': ' . format_string($course->shortname));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->navbar->add(get_string('inactivity', 'block_fpfacilitador'), $url);

$cannotify = has_capability('block/fpfacilitador:notify', $context);
$canmanage = has_capability('block/fpfacilitador:managehistory', $context);
$coursename = format_string($course->fullname, true, ['context' => $context]);

// Actualiza el historial con el estado real de los borradores.
history::reconcile($course->id);

// Acciones sobre el historial.
if ($action === 'discard') {
    require_sesskey();
    $messageid = required_param('messageid', PARAM_INT);
    $sender = history::pending_sender($course->id, $messageid);
    if ($sender !== null && ($sender == $USER->id || $canmanage)) {
        history::discard($course->id, $messageid);
        redirect($url, get_string('draftdiscarded', 'block_fpfacilitador'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    redirect($url);
}
if ($action === 'clear' && $canmanage) {
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        history::clear($course->id);
        redirect($url, get_string('historycleared', 'block_fpfacilitador'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('clearhistory_confirm', 'block_fpfacilitador', $coursename),
        new moodle_url($url, ['action' => 'clear', 'confirm' => 1, 'sesskey' => sesskey()]), $url);
    echo $OUTPUT->footer();
    exit;
}

$inactive = inactivity::get_inactive($course->id);
$students = $inactive[$filter];

// Formulario de aviso.
$form = null;
$mailavailable = mail::is_available();
$canusemail = $mailavailable && mail::can_use($course->id);
if ($cannotify && $canusemail) {
    $subject = trim((string) get_config('block_fpfacilitador', 'defaultsubject'));
    $message = trim((string) get_config('block_fpfacilitador', 'defaultmessage'));
    $form = new notice_form($url, null, 'post', '', ['class' => 'block_fpfacilitador-form']);
    $form->set_data([
        'courseid' => $course->id,
        'filter' => $filter,
        'subject' => $subject !== '' ? $subject : get_string('defaultsubject_value', 'block_fpfacilitador'),
        'message' => $message !== '' ? $message : get_string('defaultmessage_value', 'block_fpfacilitador'),
    ]);
    if ($data = $form->get_data()) {
        require_capability('block/fpfacilitador:notify', $context);
        $ids = array_map(fn($s) => $s->id, $students);
        [$recipients, $excluded] = history::exclude_notified($course->id, $ids, !empty($data->includealready));
        if (count($recipients) > 500) {
            redirect($url, get_string('toomanyrecipients', 'block_fpfacilitador'), null,
                \core\output\notification::NOTIFY_ERROR);
        }
        if (!$recipients) {
            $msg = $excluded ? get_string('allalreadynotified', 'block_fpfacilitador', $excluded)
                : get_string('norecipients', 'block_fpfacilitador');
            redirect($url, $msg, null, \core\output\notification::NOTIFY_WARNING);
        }
        $messageid = mail::create_draft($course->id, $recipients,
            mail::with_course($data->subject, $coursename), mail::with_course($data->message, $coursename));
        history::add_pending($course->id, (int) $USER->id, $messageid, $filter, $recipients);
        $a = (object) ['count' => count($recipients), 'excluded' => $excluded];
        redirect(mail::draft_url($messageid), get_string('draftcreated', 'block_fpfacilitador', $a), null,
            \core\output\notification::NOTIFY_SUCCESS);
    }
}

// Datos de la plantilla.
$lastsent = history::last_sent($course->id);
$pending = history::pending_by_student($course->id);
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
foreach ($students as $student) {
    $rows[] = [
        'fullname' => $student->fullname,
        'profileurl' => (new moodle_url('/user/view.php', ['id' => $student->id, 'course' => $course->id]))->out(false),
        'lastaccess' => $student->lastaccess ? userdate($student->lastaccess, get_string('strftimedatetimeshort', 'langconfig'))
            : get_string('never', 'block_fpfacilitador'),
        'days' => $student->days,
        'hasdays' => $student->days !== null,
        'notified' => isset($lastsent[$student->id])
            ? userdate($lastsent[$student->id], get_string('strftimedatefullshort', 'langconfig')) : '',
        'pending' => isset($pending[$student->id]),
    ];
}

$userids = [];
$drafts = history::pending_drafts($course->id);
$sent = history::sent($course->id);
foreach ($drafts as $d) {
    $userids[] = $d->senderid;
}
foreach ($sent as $s) {
    $userids[] = $s->senderid;
    $userids[] = $s->studentid;
}
$users = $userids ? user_get_users_by_id(array_unique($userids)) : [];
$name = fn($id) => isset($users[$id]) ? fullname($users[$id]) : get_string('unknownuser', 'block_fpfacilitador');

$draftrows = [];
foreach ($drafts as $d) {
    $draftrows[] = [
        'sender' => $name($d->senderid),
        'filter' => inactivity::filter_label($d->filter),
        'recipients' => $d->recipients,
        'time' => userdate($d->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
        'openurl' => $d->senderid == $USER->id ? mail::draft_url((int) $d->messageid)->out(false) : '',
        'discardurl' => ($d->senderid == $USER->id || $canmanage) ? (new moodle_url($url, [
            'action' => 'discard', 'messageid' => $d->messageid, 'sesskey' => sesskey()]))->out(false) : '',
    ];
}
$sentrows = [];
foreach ($sent as $s) {
    $sentrows[] = [
        'student' => $name($s->studentid),
        'sender' => $name($s->senderid),
        'filter' => inactivity::filter_label($s->filter),
        'time' => userdate($s->timesent, get_string('strftimedatetimeshort', 'langconfig')),
    ];
}

$templatedata = [
    'coursename' => $coursename,
    'tabs' => $tabs,
    'filterlabel' => inactivity::filter_label($filter),
    'students' => $rows,
    'hasstudents' => !empty($rows),
    'drafts' => $draftrows,
    'hasdrafts' => !empty($draftrows),
    'sent' => $sentrows,
    'hassent' => !empty($sentrows),
    'clearurl' => $canmanage && $sentrows ? (new moodle_url($url, ['action' => 'clear']))->out(false) : '',
    'cannotify' => $cannotify,
    'mailunavailable' => $cannotify && !$mailavailable,
    'mailnotenrolled' => $cannotify && $mailavailable && !$canusemail,
    'form' => $form ? $form->render() : '',
    'footer' => branding::footer_data(),
];

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('inactivity', 'block_fpfacilitador'));
echo $OUTPUT->render_from_template('block_fpfacilitador/inactividad', $templatedata);
echo $OUTPUT->footer();
