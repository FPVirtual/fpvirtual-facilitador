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
 * English strings.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allalreadynotified'] = 'All {$a} students in this filter have already been notified or have a pending draft. Tick «Include already notified students» to notify them again.';
$string['clearhistory'] = 'Clear this course\'s history';
$string['clearhistory_confirm'] = 'Clear the whole inactivity notice history of «{$a}»? Students already notified could be notified again.';
$string['days'] = 'Days';
$string['defaultmessage'] = 'Default message';
$string['defaultmessage_value'] = 'Good morning,

We have noticed that you have not accessed the module [NombreDelMódulo] for several days. We encourage you to log in to Moodle and resume your activity. If you have any difficulty, please contact the teaching staff.

Kind regards.';
$string['defaultsubject'] = 'Default subject';
$string['defaultsubject_value'] = 'Activity follow-up in [NombreDelMódulo]';
$string['discarddraft'] = 'Discard';
$string['draftcreated'] = 'Draft prepared with {$a->count} students in BCC ({$a->excluded} excluded because they were already notified). Check it and click «Send».';
$string['draftdiscarded'] = 'The draft has been removed from the history. The draft in the mailbox has not been deleted.';
$string['errormailnotavailable'] = 'The internal mail plugin (local_mail 2.x) is not installed, so notices cannot be prepared.';
$string['errormailnotenrolled'] = 'You can only write in the mail of courses in which you are enrolled.';
$string['filter'] = 'Filter';
$string['filter_high'] = 'More than {$a->max} days without access';
$string['filter_mid'] = 'Between {$a->min} and {$a->max} days without access';
$string['filter_never'] = 'Never accessed';
$string['fpfacilitador:addinstance'] = 'Add a Facilitator block';
$string['fpfacilitador:managehistory'] = 'Clear the inactivity notice history';
$string['fpfacilitador:myaddinstance'] = 'Add a Facilitator block to the Dashboard';
$string['fpfacilitador:notify'] = 'Prepare inactivity notices';
$string['fpfacilitador:view'] = 'View the Facilitator block';
$string['forums'] = 'Forums';
$string['forums_auto'] = 'Check automatically when the page opens';
$string['forums_check'] = 'Check forums';
$string['forums_courseerror'] = 'This course could not be checked.';
$string['forums_desc'] = 'Unread posts in the forums of all your courses.';
$string['forums_discovering'] = 'Looking for your courses…';
$string['forums_filter_all'] = 'All forums';
$string['forums_filter_pending'] = 'Pending and untracked';
$string['forums_none'] = 'No accessible forums in this course.';
$string['forums_note'] = 'Only Moodle\'s counters are read: checking does not mark anything as read. Opening a post may do so.';
$string['forums_nothingpending'] = 'There are no unread posts in the checked forums.';
$string['forums_partial'] = 'Partial result';
$string['forums_progress'] = 'Checking courses: {$a->done} of {$a->total}…';
$string['forums_refresh'] = 'Refresh';
$string['forums_reviewed'] = '{$a->done} of {$a->total} courses checked';
$string['forums_show'] = 'Show forums';
$string['forums_summary'] = '{$a} unread posts detected';
$string['forums_untracked'] = 'Untracked';
$string['forums_untracked_notice'] = '{$a} forum(s) without a verifiable counter (tracking disabled). They are not included in the total.';
$string['history'] = 'Notice history';
$string['history_desc'] = 'A notice is recorded when the draft is actually sent from the mailbox. The history is shared by the course teachers.';
$string['historycleared'] = 'The history of this course has been cleared.';
$string['inactivity'] = 'Inactivity';
$string['inactivity_desc'] = 'Students of this course who have not accessed it recently. Teachers are not included.';
$string['inactivity_page_desc'] = 'Students of «{$a}» without recent access. The notice is prepared as a draft in the course mail with the students in BCC: it is not sent automatically.';
$string['includealready'] = 'Include already notified students';
$string['includealready_desc'] = 'Off by default, to avoid sending repeated notices to the same student.';
$string['jefaturarole'] = 'Head of studies role';
$string['jefaturarole_desc'] = 'Short name of the head of studies role. The block grants it the «View the Facilitator block» capability once, during installation and in the nightly task.';
$string['lastaccess'] = 'Last access to the course';
$string['license'] = 'Creative Commons licence';
$string['license_desc'] = 'Licence shown, together with the version, at the bottom right of the block.';
$string['maxdays'] = 'Upper limit (days)';
$string['maxdays_desc'] = 'Students who have not accessed for more than this many days fall in the «More than … days» filter.';
$string['message'] = 'Message';
$string['mindays'] = 'Lower limit (days)';
$string['mindays_desc'] = 'Students who have not accessed for between this number and the upper limit of days fall in the intermediate filter.';
$string['never'] = 'Never';
$string['nohistory'] = 'No notices have been sent in this course.';
$string['norecipients'] = 'There are no students in the selected filter. No draft has been prepared.';
$string['nostudents'] = 'There are no students in this filter.';
$string['noticeheading'] = 'Email notice';
$string['noticehelp'] = 'A draft is prepared in the course mail with the students of this filter in BCC, so they do not see each other. Check the recipients and the text and click «Send» in the mailbox.';
$string['notices'] = 'Inactivity notices';
$string['noticestatus'] = 'Notice';
$string['opendraft'] = 'Open draft';
$string['openinactivity'] = 'Review and notify';
$string['pendingdrafts'] = 'Pending drafts';
$string['pendingdrafts_desc'] = 'Drafts prepared but not sent yet. Their students are excluded from new notices until they are sent or discarded.';
$string['placeholderhelp'] = 'The placeholder [NombreDelMódulo] is replaced with the course name.';
$string['pluginname'] = 'FP Virtual Facilitator';
$string['position'] = 'Position in the course';
$string['position_content'] = 'Above the course contents';
$string['position_desc'] = 'Where the block is shown on the course page. In the Dashboard it is always at the top of the main content.';
$string['position_region'] = 'In the block drawer';
$string['preparedraft'] = 'Prepare draft in the mail';
$string['privacy:metadata:notice'] = 'Inactivity notices prepared from the block, one record per student.';
$string['privacy:metadata:notice:courseid'] = 'Course of the notice.';
$string['privacy:metadata:notice:filter'] = 'Inactivity filter the student was in.';
$string['privacy:metadata:notice:messageid'] = 'Internal mail message that contains the notice.';
$string['privacy:metadata:notice:senderid'] = 'Teacher who prepared the notice.';
$string['privacy:metadata:notice:status'] = 'Status: draft, sent or discarded.';
$string['privacy:metadata:notice:studentid'] = 'Notified student.';
$string['privacy:metadata:notice:timecreated'] = 'When the draft was prepared.';
$string['privacy:metadata:notice:timesent'] = 'When the notice was sent.';
$string['privacy:metadata:preference:forumsauto'] = 'Whether the forums panel is checked automatically.';
$string['recipients'] = 'Recipients';
$string['sender'] = 'Prepared by';
$string['sentdate'] = 'Sent on';
$string['settings_access'] = 'Access';
$string['settings_access_desc'] = 'The block is only shown to users with the «View the Facilitator block» capability: teachers, managers, administrators and the head of studies role.';
$string['settings_display'] = 'Display';
$string['settings_inactivity'] = 'Inactivity';
$string['status_notified'] = 'Notified on {$a}';
$string['status_pending'] = 'Pending draft';
$string['student'] = 'Student';
$string['studentroles'] = 'Student roles';
$string['studentroles_desc'] = 'Only users with one of these roles in the course are considered.';
$string['subject'] = 'Subject';
$string['task_ensure_setup'] = 'Keep the Facilitator block in courses and Dashboard';
$string['toomanyrecipients'] = 'More than 500 students. Check the filter.';
$string['unknownuser'] = 'Unknown user';
$string['help'] = 'Help';
$string['help_title'] = 'FP Virtual Facilitator help';
$string['help_origin_heading'] = 'Where this block comes from';
$string['help_origin'] = 'This block is a Moodle implementation based on the Chrome extension «Facilitador fpvirtualaragon», created by Esther Agullo Fidel. It brings some of its tools into Moodle so they are available in every course without installing anything in the browser.';
$string['help_features_heading'] = 'What the block includes';
$string['help_feature_inactivity'] = 'Inactivity: students who have not accessed the course for a while and a notice through the internal mail, prepared as a draft with the students in BCC.';
$string['help_feature_forums'] = 'Forums: unread posts in the forums of all your courses, without marking them as read.';
$string['help_extension_heading'] = 'The Chrome extension has more tools';
$string['help_extension'] = 'The original extension offers many more tools than this block, for example:';
$string['help_extension_tasks'] = 'Assignments: due and cut-off dates, and rubrics created from text or CSV.';
$string['help_extension_grading'] = 'Grading: grade rubrics in one click, see the provisional score and reuse feedback templates.';
$string['help_extension_quizzes'] = 'Quizzes: open and close dates, print preparation and continuous PDF.';
$string['help_extension_bulk'] = 'Bulk actions: download the reports of all quizzes in a section.';
$string['help_extension_visibility'] = 'Visibility: hide hidden activities, notifications and messages from the top bar.';
$string['help_extension_link'] = 'See the extension in the Chrome Web Store';
$string['help_credits'] = 'The Inactivity feature is also inspired by the «Moodle Notificador de Inactividad» project by Profexzgz.';
$string['centreinactivity'] = 'Centre inactivity';
$string['centreinactivity_desc'] = 'Students of your centre with no activity in any of the modules they are enrolled in. Teachers are not included.';
$string['opencentre'] = 'See the centre list';
$string['centre_page_desc'] = 'Students of the centre who have not accessed ANY of the modules (visible courses of the centre) they are enrolled in. Their most recent access to any of them is used. Teachers and heads of studies are not included.';
$string['centre'] = 'Centre';
$string['show'] = 'Show';
$string['downloadcsv'] = 'Download CSV';
$string['modules'] = 'Modules';
$string['lastaccessany'] = 'Last access to any module';
$string['viewmodules'] = 'See modules';
$string['studentmodules_desc'] = 'Modules of «{$a}» the student is enrolled in and last access to each one.';
$string['privacy:metadata:preference:collapsed'] = 'Whether the block is shown collapsed in a single line.';
$string['excludedprefixes'] = 'Excluded username prefixes';
$string['excludedprefixes_desc'] = 'Users whose username starts with one of these prefixes (comma separated) are never considered students. Users with a teacher, manager or head of studies role are always excluded too.';
$string['jefaturascourse'] = 'Heads of studies course';
$string['jefaturascourse_desc'] = 'Short name of the «Jefaturas Virtuales» course. If empty, the local_gestionprof cursojefaturas setting is used or, failing that, the jefaturas_virtuales course. In that course the block shows the inactivity of each head of studies\' centre.';
$string['enrolments'] = 'Enrolments';
$string['enrolments_desc'] = 'Students of the course, from the latest enrolment to the first one.';
$string['enrolments_new'] = 'New enrolments';
$string['enrolments_newbadge'] = 'New';
$string['enrolments_newnotice'] = '{$a} new enrolment(s) since your last visit.';
$string['enrolments_none'] = 'There are no students enrolled in this course.';
$string['enrolments_total'] = '{$a} students. Scroll to see the rest.';
$string['enroldate'] = 'Enrolment date';
$string['recentdays'] = 'Recent enrolments (days)';
$string['recentdays_desc'] = 'The first time a teacher opens the Enrolments section of a course, enrolments of these last days are marked as new. Afterwards, those since their last visit.';
$string['privacy:metadata:seen'] = 'Last time the teacher saw the enrolments of a course.';
$string['privacy:metadata:seen:userid'] = 'Teacher.';
$string['privacy:metadata:seen:courseid'] = 'Course.';
$string['privacy:metadata:seen:timeseen'] = 'When they last saw the enrolments.';
