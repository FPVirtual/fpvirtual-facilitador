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
use context_system;

/**
 * Quién ve el bloque.
 *
 * En un curso: quien tenga `block/fpfacilitador:view` en ese curso (profesorado,
 * gestores, jefatura de estudios y administradores).
 *
 * En el Área personal: quien la tenga en el sistema o en al menos un curso; así el
 * alumnado nunca ve el bloque y el profesorado lo ve en su Área personal.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access {
    /** @var string Capacidad que da acceso al bloque. */
    public const CAP_VIEW = 'block/fpfacilitador:view';

    /** @var array Resultados por usuario durante la petición. */
    private static array $anywhere = [];

    /**
     * Puede ver el bloque en este curso.
     *
     * @param int $courseid
     * @param int|null $userid
     * @return bool
     */
    public static function can_view_in_course(int $courseid, ?int $userid = null): bool {
        if ($courseid == SITEID || !isloggedin() || isguestuser()) {
            return false;
        }
        // En «Jefaturas Virtuales» las jefaturas están matriculadas como alumnado: lo ve
        // quien tenga algún centro que consultar (jefatura o gestión del sitio).
        if (centres::is_jefaturas_course($courseid)) {
            return !empty(centres::for_user($userid));
        }
        return has_capability(self::CAP_VIEW, context_course::instance($courseid), $userid);
    }

    /**
     * Puede ver el bloque en el Área personal.
     *
     * @param int|null $userid
     * @return bool
     */
    public static function can_view_anywhere(?int $userid = null): bool {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            return false;
        }
        $userid = $userid ?? (int) $USER->id;
        if (!array_key_exists($userid, self::$anywhere)) {
            self::$anywhere[$userid] = has_capability(self::CAP_VIEW, context_system::instance(), $userid)
                || !empty(get_user_capability_course(self::CAP_VIEW, $userid, true, '', '', 1));
        }
        return self::$anywhere[$userid];
    }

    /**
     * Vacía la caché de la petición (pruebas).
     */
    public static function reset_cache(): void {
        self::$anywhere = [];
    }
}
