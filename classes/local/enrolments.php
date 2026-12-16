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

namespace block_fpfacilitador\local;

use context_course;

/**
 * Altas (matrículas) del alumnado de un curso.
 *
 * La fecha de alta es la de creación de su matrícula activa más antigua en el curso
 * ({user_enrolments}.timecreated). Solo alumnado: mismas reglas que en Inactividad
 * (rol de alumnado, matrícula activa, nunca profesorado ni jefaturas).
 *
 * Una alta es «nueva» para un docente si se produjo después de la última vez que vio la
 * sección. La primera vez, se consideran nuevas las de los últimos `recentdays` días.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrolments {
    /** @var string Tabla de última visita. */
    public const TABLE_SEEN = 'block_fpfacilitador_seen';

    /**
     * Alumnado del curso con su fecha de alta, de la más reciente a la más antigua.
     *
     * @param int $courseid
     * @return array Objetos {id, firstname, lastname, timeenrolled}
     */
    public static function get_list(int $courseid): array {
        global $DB;

        $roleids = inactivity::student_roleids();
        if (!$roleids) {
            return [];
        }
        $context = context_course::instance($courseid);
        [$enrolsql, $enrolparams] = get_enrolled_sql($context, '', 0, true);
        [$rolesql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'fpfrole');
        [$notstaff, $notstaffparams] = inactivity::not_staff_sql();

        $sql = "SELECT u.id, u.firstname, u.lastname, MIN(ue.timecreated) AS timeenrolled
                  FROM {user} u
                  JOIN ($enrolsql) je ON je.id = u.id
                  JOIN {user_enrolments} ue ON ue.userid = u.id AND ue.status = :fpfueactive
                  JOIN {enrol} e ON e.id = ue.enrolid AND e.courseid = :fpfcourseid AND e.status = :fpfenabled
                 WHERE $notstaff
                   AND EXISTS (SELECT 1
                                 FROM {role_assignments} ra
                                WHERE ra.userid = u.id
                                  AND ra.contextid = :fpfcontextid
                                  AND ra.roleid $rolesql)
              GROUP BY u.id, u.firstname, u.lastname
              ORDER BY MIN(ue.timecreated) DESC, u.lastname, u.firstname";
        $params = $enrolparams + $roleparams + $notstaffparams + [
            'fpfueactive' => ENROL_USER_ACTIVE,
            'fpfenabled' => ENROL_INSTANCE_ENABLED,
            'fpfcourseid' => $courseid,
            'fpfcontextid' => $context->id,
        ];
        return array_values($DB->get_records_sql($sql, $params));
    }

    /**
     * Desde cuándo se consideran nuevas las altas para este docente.
     *
     * @param int $userid
     * @param int $courseid
     * @param int|null $now
     * @return int
     */
    public static function new_since(int $userid, int $courseid, ?int $now = null): int {
        global $DB;

        $seen = $DB->get_field(self::TABLE_SEEN, 'timeseen', ['userid' => $userid, 'courseid' => $courseid]);
        if ($seen !== false) {
            return (int) $seen;
        }
        $days = (int) get_config('block_fpfacilitador', 'recentdays');
        $days = $days > 0 ? $days : 7;
        return ($now ?? time()) - $days * DAYSECS;
    }

    /**
     * Registra que el docente ha visto las altas del curso.
     *
     * @param int $userid
     * @param int $courseid
     * @param int|null $now
     */
    public static function mark_seen(int $userid, int $courseid, ?int $now = null): void {
        global $DB;

        $now = $now ?? time();
        $id = $DB->get_field(self::TABLE_SEEN, 'id', ['userid' => $userid, 'courseid' => $courseid]);
        if ($id) {
            $DB->set_field(self::TABLE_SEEN, 'timeseen', $now, ['id' => $id]);
        } else {
            $DB->insert_record(self::TABLE_SEEN, (object) ['userid' => $userid, 'courseid' => $courseid, 'timeseen' => $now]);
        }
    }

    /**
     * Datos para la sección «Altas» del bloque.
     *
     * @param int $courseid
     * @param int $userid Docente que mira.
     * @return array
     */
    public static function block_data(int $courseid, int $userid): array {
        $since = self::new_since($userid, $courseid);
        $format = get_string('strftimedatefullshort', 'langconfig');
        $rows = [];
        $new = 0;
        foreach (self::get_list($courseid) as $s) {
            $isnew = (int) $s->timeenrolled > $since;
            $new += $isnew ? 1 : 0;
            $rows[] = [
                'firstname' => $s->firstname,
                'lastname' => $s->lastname,
                'date' => userdate((int) $s->timeenrolled, $format),
                'isnew' => $isnew,
            ];
        }
        return [
            'courseid' => $courseid,
            'rows' => $rows,
            'hasrows' => !empty($rows),
            'newcount' => $new,
            'hasnew' => $new > 0,
            'total' => count($rows),
        ];
    }
}
