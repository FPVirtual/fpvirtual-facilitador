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
 * Alumnado inactivo.
 *
 * Dos vistas:
 *
 * - Curso: último acceso del estudiante A ESE CURSO ({user_lastaccess} del curso).
 * - Centro (jefaturas): el estudiante está inactivo si no ha entrado en NINGUNO de los
 *   cursos visibles del centro en los que está matriculado; se usa el acceso más reciente
 *   de todos ellos.
 *
 * Filtros: never (nunca ha accedido), mid (entre mindays y maxdays días naturales, 7 a 10
 * por defecto) y high (más de maxdays días).
 *
 * Quién cuenta como alumnado (las dos vistas):
 * - matrícula activa (método y matrícula activos, dentro de sus fechas) y cuenta no
 *   suspendida ni borrada;
 * - uno de los roles de alumnado configurados en el propio curso;
 * - NUNCA profesorado: se excluyen los nombres de usuario con los prefijos configurados
 *   (`prof` por defecto, como en el resto de plugins de FP Virtual) y quien tenga, en
 *   cualquier contexto, un rol de profesorado, gestión o jefatura. Así no aparecen, por
 *   ejemplo, las jefaturas matriculadas como estudiantes en el curso «Jefaturas Virtuales».
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class inactivity {
    /** @var string Nunca han accedido. */
    public const NEVER = 'never';
    /** @var string Entre mindays y maxdays días. */
    public const MID = 'mid';
    /** @var string Más de maxdays días. */
    public const HIGH = 'high';

    /** @var string[] Arquetipos de rol que identifican al personal (no alumnado). */
    public const STAFF_ARCHETYPES = ['editingteacher', 'teacher', 'manager', 'coursecreator'];

    /**
     * Filtros en el orden en que se muestran.
     *
     * @return string[]
     */
    public static function filters(): array {
        return [self::HIGH, self::MID, self::NEVER];
    }

    /**
     * Umbrales configurados, corregidos si son incoherentes.
     *
     * @return int[] [mindays, maxdays]
     */
    public static function thresholds(): array {
        $min = (int) get_config('block_fpfacilitador', 'mindays');
        $max = (int) get_config('block_fpfacilitador', 'maxdays');
        $min = $min > 0 ? $min : 7;
        $max = $max > 0 ? $max : 10;
        if ($max < $min) {
            $max = $min;
        }
        return [$min, $max];
    }

    /**
     * Días naturales entre el último acceso y hoy, en la zona horaria del usuario actual.
     *
     * @param int $lastaccess
     * @param int $now
     * @return int
     */
    public static function days_since(int $lastaccess, int $now): int {
        $diff = usergetmidnight($now) - usergetmidnight($lastaccess);
        // Redondeo: los cambios de horario hacen que un día dure 23 o 25 horas.
        return max(0, (int) round($diff / DAYSECS));
    }

    /**
     * Clasifica un último acceso.
     *
     * @param int|null $lastaccess Marca de tiempo o null si nunca ha accedido.
     * @param int $now
     * @param int $min
     * @param int $max
     * @return string|null Filtro o null si el estudiante está activo.
     */
    public static function classify(?int $lastaccess, int $now, int $min, int $max): ?string {
        if (empty($lastaccess)) {
            return self::NEVER;
        }
        $days = self::days_since($lastaccess, $now);
        if ($days > $max) {
            return self::HIGH;
        }
        if ($days >= $min) {
            return self::MID;
        }
        return null;
    }

    /**
     * Roles de alumnado configurados (por defecto, los de arquetipo «student»).
     *
     * @return int[]
     */
    public static function student_roleids(): array {
        $config = get_config('block_fpfacilitador', 'studentroles');
        if ($config === false || $config === null || $config === '') {
            return array_map('intval', array_keys(get_archetype_roles('student')));
        }
        return array_values(array_filter(array_map('intval', explode(',', (string) $config))));
    }

    /**
     * Roles del personal: profesorado, gestión y jefatura de estudios.
     *
     * @return int[]
     */
    public static function staff_roleids(): array {
        global $DB;

        $ids = [];
        foreach (self::STAFF_ARCHETYPES as $archetype) {
            $ids = array_merge($ids, array_keys(get_archetype_roles($archetype)));
        }
        $jefatura = centres::jefatura_roleid();
        if ($jefatura) {
            $ids[] = $jefatura;
        }
        // Un rol de alumnado nunca identifica al personal, aunque se configure así por error.
        return array_values(array_diff(array_unique(array_map('intval', $ids)), self::student_roleids()));
    }

    /**
     * Prefijos de nombre de usuario excluidos (personal).
     *
     * @return string[]
     */
    public static function excluded_prefixes(): array {
        $config = get_config('block_fpfacilitador', 'excludedprefixes');
        if ($config === false || $config === null) {
            $config = 'prof';
        }
        $prefixes = preg_split('/[\s,;]+/', \core_text::strtolower((string) $config), -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_unique($prefixes));
    }

    /**
     * Condiciones SQL comunes sobre `u`: cuenta válida y no es personal.
     *
     * @return array [sql, params]
     */
    public static function not_staff_sql(): array {
        global $DB;

        $where = ['u.deleted = 0', 'u.suspended = 0'];
        $params = [];
        foreach (self::excluded_prefixes() as $i => $prefix) {
            $where[] = $DB->sql_like('u.username', ":fpfprefix$i", false, false, true);
            $params["fpfprefix$i"] = $DB->sql_like_escape($prefix) . '%';
        }
        $staff = self::staff_roleids();
        if ($staff) {
            [$insql, $inparams] = $DB->get_in_or_equal($staff, SQL_PARAMS_NAMED, 'fpfstaff');
            $where[] = "NOT EXISTS (SELECT 1 FROM {role_assignments} sra WHERE sra.userid = u.id AND sra.roleid $insql)";
            $params += $inparams;
        }
        return [implode(' AND ', $where), $params];
    }

    /**
     * Alumnado inactivo de un curso, agrupado por filtro.
     *
     * @param int $courseid
     * @param int|null $now
     * @return array filtro => lista de objetos {id, fullname, lastaccess, days, filter}
     */
    public static function get_inactive(int $courseid, ?int $now = null): array {
        global $DB;

        $now = $now ?? time();
        $result = array_fill_keys(self::filters(), []);
        $roleids = self::student_roleids();
        if (!$roleids) {
            return $result;
        }
        $context = context_course::instance($courseid);
        [$enrolsql, $enrolparams] = get_enrolled_sql($context, '', 0, true);
        [$rolesql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'fpfrole');
        [$notstaff, $notstaffparams] = self::not_staff_sql();
        $namefields = self::name_fields_sql();

        $sql = "SELECT u.id, $namefields, la.timeaccess
                  FROM {user} u
                  JOIN ($enrolsql) je ON je.id = u.id
             LEFT JOIN {user_lastaccess} la ON la.userid = u.id AND la.courseid = :fpfcourseid
                 WHERE $notstaff
                   AND EXISTS (SELECT 1
                                 FROM {role_assignments} ra
                                WHERE ra.userid = u.id
                                  AND ra.contextid = :fpfcontextid
                                  AND ra.roleid $rolesql)";
        $params = $enrolparams + $roleparams + $notstaffparams + ['fpfcourseid' => $courseid, 'fpfcontextid' => $context->id];

        return self::group($DB->get_records_sql($sql, $params), $now);
    }

    /**
     * Alumnado de un centro sin actividad en TODOS sus cursos del centro.
     *
     * @param int $categoryid Categoría raíz del centro.
     * @param int|null $now
     * @return array filtro => lista de objetos {id, fullname, lastaccess, days, filter, courses}
     */
    public static function get_centre_inactive(int $categoryid, ?int $now = null): array {
        global $DB;

        $now = $now ?? time();
        $result = array_fill_keys(self::filters(), []);
        $roleids = self::student_roleids();
        $path = $DB->get_field('course_categories', 'path', ['id' => $categoryid]);
        if (!$roleids || $path === false) {
            return $result;
        }
        [$rolesql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'fpfrole');
        [$notstaff, $notstaffparams] = self::not_staff_sql();
        $namefields = self::name_fields_sql();

        // Matrículas activas, con rol de alumnado, en cursos visibles del centro.
        $enrolments = "SELECT DISTINCT ue.userid, c.id AS courseid
                         FROM {user_enrolments} ue
                         JOIN {enrol} e ON e.id = ue.enrolid AND e.status = :fpfenrolenabled
                         JOIN {course} c ON c.id = e.courseid AND c.visible = 1
                         JOIN {course_categories} cc ON cc.id = c.category
                         JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = :fpfcourselevel
                         JOIN {role_assignments} ra ON ra.contextid = ctx.id AND ra.userid = ue.userid AND ra.roleid $rolesql
                        WHERE ue.status = :fpfueactive
                          AND ue.timestart <= :fpfnow1 AND (ue.timeend = 0 OR ue.timeend > :fpfnow2)
                          AND (cc.id = :fpfcatid OR " . $DB->sql_like('cc.path', ':fpfcatpath') . ")";

        $sql = "SELECT u.id, $namefields, COUNT(m.courseid) AS courses, MAX(la.timeaccess) AS timeaccess
                  FROM ($enrolments) m
                  JOIN {user} u ON u.id = m.userid
             LEFT JOIN {user_lastaccess} la ON la.userid = m.userid AND la.courseid = m.courseid
                 WHERE $notstaff
              GROUP BY u.id, $namefields";
        $params = $roleparams + $notstaffparams + [
            'fpfenrolenabled' => ENROL_INSTANCE_ENABLED,
            'fpfcourselevel' => CONTEXT_COURSE,
            'fpfueactive' => ENROL_USER_ACTIVE,
            'fpfnow1' => $now,
            'fpfnow2' => $now,
            'fpfcatid' => $categoryid,
            'fpfcatpath' => $DB->sql_like_escape($path) . '/%',
        ];

        return self::group($DB->get_records_sql($sql, $params), $now);
    }

    /**
     * Cursos del centro de un estudiante con su último acceso a cada uno.
     *
     * @param int $userid
     * @param int $categoryid
     * @return array Objetos {id, fullname, timeaccess}
     */
    public static function centre_courses_of(int $userid, int $categoryid): array {
        global $DB;

        $path = $DB->get_field('course_categories', 'path', ['id' => $categoryid]);
        if ($path === false) {
            return [];
        }
        $roleids = self::student_roleids() ?: [0];
        [$rolesql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'fpfrole');
        $now = time();
        $sql = "SELECT DISTINCT c.id, c.fullname, c.shortname, la.timeaccess
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid AND e.status = :enrolenabled
                  JOIN {course} c ON c.id = e.courseid AND c.visible = 1
                  JOIN {course_categories} cc ON cc.id = c.category
                  JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = :courselevel
                  JOIN {role_assignments} ra ON ra.contextid = ctx.id AND ra.userid = ue.userid AND ra.roleid $rolesql
             LEFT JOIN {user_lastaccess} la ON la.userid = ue.userid AND la.courseid = c.id
                 WHERE ue.userid = :userid AND ue.status = :ueactive
                   AND ue.timestart <= :now1 AND (ue.timeend = 0 OR ue.timeend > :now2)
                   AND (cc.id = :catid OR " . $DB->sql_like('cc.path', ':catpath') . ")
              ORDER BY c.fullname";
        return array_values($DB->get_records_sql($sql, $roleparams + [
            'enrolenabled' => ENROL_INSTANCE_ENABLED, 'courselevel' => CONTEXT_COURSE, 'userid' => $userid,
            'ueactive' => ENROL_USER_ACTIVE, 'now1' => $now, 'now2' => $now, 'catid' => $categoryid,
            'catpath' => $DB->sql_like_escape($path) . '/%',
        ]));
    }

    /**
     * Número de estudiantes por filtro en un curso.
     *
     * @param int $courseid
     * @return int[] filtro => número
     */
    public static function counts(int $courseid): array {
        return array_map('count', self::get_inactive($courseid));
    }

    /**
     * Número de estudiantes por filtro en un centro.
     *
     * @param int $categoryid
     * @return int[] filtro => número
     */
    public static function centre_counts(int $categoryid): array {
        return array_map('count', self::get_centre_inactive($categoryid));
    }

    /**
     * Texto del filtro, con los umbrales configurados.
     *
     * @param string $filter
     * @return string
     */
    public static function filter_label(string $filter): string {
        [$min, $max] = self::thresholds();
        $a = (object) ['min' => $min, 'max' => $max];
        return get_string('filter_' . $filter, 'block_fpfacilitador', $a);
    }

    /**
     * Campos de nombre de `u` para SELECT y GROUP BY.
     *
     * @return string
     */
    private static function name_fields_sql(): string {
        return implode(', ', array_map(fn($f) => 'u.' . $f, \core_user\fields::get_name_fields()));
    }

    /**
     * Clasifica y ordena los registros {id, nombre, timeaccess[, courses]}.
     *
     * @param array $records
     * @param int $now
     * @return array filtro => lista
     */
    private static function group(array $records, int $now): array {
        [$min, $max] = self::thresholds();
        $result = array_fill_keys(self::filters(), []);
        foreach ($records as $record) {
            $lastaccess = empty($record->timeaccess) ? null : (int) $record->timeaccess;
            $filter = self::classify($lastaccess, $now, $min, $max);
            if ($filter === null) {
                continue;
            }
            $result[$filter][] = (object) [
                'id' => (int) $record->id,
                'fullname' => fullname($record),
                'lastaccess' => $lastaccess,
                'days' => $lastaccess ? self::days_since($lastaccess, $now) : null,
                'filter' => $filter,
                'courses' => isset($record->courses) ? (int) $record->courses : null,
            ];
        }
        foreach ($result as $filter => $list) {
            // Los que más tiempo llevan sin entrar, primero; después por nombre.
            usort($list, fn($a, $b) => [$a->lastaccess ?? 0, \core_text::strtolower($a->fullname)]
                <=> [$b->lastaccess ?? 0, \core_text::strtolower($b->fullname)]);
            $result[$filter] = $list;
        }
        return $result;
    }
}
