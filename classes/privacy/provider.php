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

namespace block_fpfacilitador\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacidad: historial de avisos de inactividad y preferencia del panel de foros.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {

    /** @var string Preferencia de consulta automática de foros. */
    public const PREF_FORUMS_AUTO = 'block_fpfacilitador_forums_auto';

    /** @var string Preferencia de bloque plegado. */
    public const PREF_COLLAPSED = 'block_fpfacilitador_collapsed';

    /**
     * Datos que guarda el plugin.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('block_fpfacilitador_notice', [
            'courseid' => 'privacy:metadata:notice:courseid',
            'studentid' => 'privacy:metadata:notice:studentid',
            'senderid' => 'privacy:metadata:notice:senderid',
            'messageid' => 'privacy:metadata:notice:messageid',
            'filter' => 'privacy:metadata:notice:filter',
            'status' => 'privacy:metadata:notice:status',
            'timecreated' => 'privacy:metadata:notice:timecreated',
            'timesent' => 'privacy:metadata:notice:timesent',
        ], 'privacy:metadata:notice');
        $collection->add_database_table('block_fpfacilitador_seen', [
            'userid' => 'privacy:metadata:seen:userid',
            'courseid' => 'privacy:metadata:seen:courseid',
            'timeseen' => 'privacy:metadata:seen:timeseen',
        ], 'privacy:metadata:seen');
        $collection->add_user_preference(self::PREF_FORUMS_AUTO, 'privacy:metadata:preference:forumsauto');
        $collection->add_user_preference(self::PREF_COLLAPSED, 'privacy:metadata:preference:collapsed');
        return $collection;
    }

    /**
     * Contextos con datos del usuario.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {block_fpfacilitador_notice} n ON n.courseid = ctx.instanceid AND ctx.contextlevel = :level
                 WHERE n.studentid = :studentid OR n.senderid = :senderid";
        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, ['level' => CONTEXT_COURSE, 'studentid' => $userid, 'senderid' => $userid]);
        $contextlist->add_from_sql("SELECT ctx.id
                                      FROM {context} ctx
                                      JOIN {block_fpfacilitador_seen} s ON s.courseid = ctx.instanceid AND ctx.contextlevel = :level
                                     WHERE s.userid = :userid", ['level' => CONTEXT_COURSE, 'userid' => $userid]);
        return $contextlist;
    }

    /**
     * Usuarios con datos en un contexto.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_course) {
            return;
        }
        $params = ['courseid' => $context->instanceid];
        $userlist->add_from_sql('studentid', "SELECT studentid FROM {block_fpfacilitador_notice} WHERE courseid = :courseid",
            $params);
        $userlist->add_from_sql('senderid', "SELECT senderid FROM {block_fpfacilitador_notice} WHERE courseid = :courseid",
            $params);
        $userlist->add_from_sql('userid', "SELECT userid FROM {block_fpfacilitador_seen} WHERE courseid = :courseid",
            $params);
    }

    /**
     * Exporta los avisos recibidos o preparados por el usuario.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_course) {
                continue;
            }
            $records = $DB->get_records_select('block_fpfacilitador_notice',
                'courseid = :courseid AND (studentid = :studentid OR senderid = :senderid)',
                ['courseid' => $context->instanceid, 'studentid' => $userid, 'senderid' => $userid], 'id');
            $data = [];
            foreach ($records as $record) {
                $data[] = (object) [
                    'role' => $record->studentid == $userid ? 'student' : 'sender',
                    'filter' => $record->filter,
                    'status' => $record->status,
                    'timecreated' => transform::datetime($record->timecreated),
                    'timesent' => $record->timesent ? transform::datetime($record->timesent) : '-',
                ];
            }
            if ($data) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'block_fpfacilitador'), get_string('notices', 'block_fpfacilitador')],
                    (object) ['notices' => $data]);
            }
            $seen = $DB->get_field('block_fpfacilitador_seen', 'timeseen',
                ['userid' => $userid, 'courseid' => $context->instanceid]);
            if ($seen !== false) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'block_fpfacilitador'), get_string('enrolments', 'block_fpfacilitador')],
                    (object) ['timeseen' => transform::datetime($seen)]);
            }
        }
    }

    /**
     * Exporta la preferencia del usuario.
     *
     * @param int $userid
     */
    public static function export_user_preferences(int $userid) {
        $prefs = [
            self::PREF_FORUMS_AUTO => 'privacy:metadata:preference:forumsauto',
            self::PREF_COLLAPSED => 'privacy:metadata:preference:collapsed',
        ];
        foreach ($prefs as $name => $string) {
            $value = get_user_preferences($name, null, $userid);
            if ($value !== null) {
                writer::export_user_preference('block_fpfacilitador', $name,
                    transform::yesno($value), get_string($string, 'block_fpfacilitador'));
            }
        }
    }

    /**
     * Borra los datos de todos los usuarios de un contexto.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if ($context instanceof \context_course) {
            $DB->delete_records('block_fpfacilitador_notice', ['courseid' => $context->instanceid]);
            $DB->delete_records('block_fpfacilitador_seen', ['courseid' => $context->instanceid]);
        }
    }

    /**
     * Borra los datos de un usuario en los contextos aprobados.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_course) {
                $DB->delete_records_select('block_fpfacilitador_notice',
                    'courseid = :courseid AND (studentid = :studentid OR senderid = :senderid)',
                    ['courseid' => $context->instanceid, 'studentid' => $userid, 'senderid' => $userid]);
                $DB->delete_records('block_fpfacilitador_seen', ['courseid' => $context->instanceid, 'userid' => $userid]);
            }
        }
    }

    /**
     * Borra los datos de varios usuarios de un contexto.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $context = $userlist->get_context();
        $userids = $userlist->get_userids();
        if (!$context instanceof \context_course || !$userids) {
            return;
        }
        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
        [$insql2, $inparams2] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 's');
        $DB->delete_records_select('block_fpfacilitador_notice',
            "courseid = :courseid AND (studentid $insql OR senderid $insql2)",
            ['courseid' => $context->instanceid] + $inparams + $inparams2);
        [$insql3, $inparams3] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'v');
        $DB->delete_records_select('block_fpfacilitador_seen', "courseid = :courseid AND userid $insql3",
            ['courseid' => $context->instanceid] + $inparams3);
    }
}
