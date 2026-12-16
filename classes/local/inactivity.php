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
 * Alumnado inactivo de un curso.
 *
 * Calcula lo mismo que el informe `private-reports/docentes.php`, pero con las APIs de
 * Moodle y sin SQL específico de MySQL:
 *
 * - never: matrícula activa y ningún acceso al curso ({user_lastaccess} sin registro).
 * - mid:   entre `mindays` y `maxdays` días naturales sin acceder (7 a 10 por defecto).
 * - high:  más de `maxdays` días sin acceder (más de 10 por defecto).
 *
 * Solo cuenta a usuarios con matrícula activa, no suspendidos y con uno de los roles de
 * alumnado configurados en el propio curso.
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
        if ($config === false || $config === null) {
            return array_map('intval', array_keys(get_archetype_roles('student')));
        }
        return array_values(array_filter(array_map('intval', explode(',', (string) $config))));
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
        [$min, $max] = self::thresholds();
        $result = array_fill_keys(self::filters(), []);

        $roleids = self::student_roleids();
        if (!$roleids) {
            return $result;
        }
        $context = context_course::instance($courseid);
        [$enrolsql, $enrolparams] = get_enrolled_sql($context, '', 0, true);
        [$rolesql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'fpfrole');
        $namefields = implode(', ', array_map(fn($f) => 'u.' . $f, \core_user\fields::get_name_fields()));

        $sql = "SELECT u.id, $namefields, la.timeaccess
                  FROM {user} u
                  JOIN ($enrolsql) je ON je.id = u.id
             LEFT JOIN {user_lastaccess} la ON la.userid = u.id AND la.courseid = :fpfcourseid
                 WHERE u.deleted = 0
                   AND u.suspended = 0
                   AND EXISTS (SELECT 1
                                 FROM {role_assignments} ra
                                WHERE ra.userid = u.id
                                  AND ra.contextid = :fpfcontextid
                                  AND ra.roleid $rolesql)
              ORDER BY u.lastname, u.firstname, u.id";
        $params = $enrolparams + $roleparams + ['fpfcourseid' => $courseid, 'fpfcontextid' => $context->id];

        $records = $DB->get_records_sql($sql, $params);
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
            ];
        }
        // Los que más tiempo llevan sin entrar, primero.
        foreach ([self::HIGH, self::MID] as $filter) {
            usort($result[$filter], fn($a, $b) => [$a->lastaccess, $a->fullname] <=> [$b->lastaccess, $b->fullname]);
        }
        return $result;
    }

    /**
     * Número de estudiantes por filtro.
     *
     * @param int $courseid
     * @return int[] filtro => número
     */
    public static function counts(int $courseid): array {
        return array_map('count', self::get_inactive($courseid));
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
}
