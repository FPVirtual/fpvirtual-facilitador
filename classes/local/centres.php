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

use context_system;

/**
 * Centros y jefaturas de estudios.
 *
 * Sigue el mismo criterio que local_gestionprof:
 * - Cada centro es una categoría raíz (sin padre).
 * - El centro de una jefatura es aquel en el que tiene el rol de jefatura de estudios, ya
 *   sea en la categoría del centro (o una subcategoría) o en alguno de sus cursos.
 * - Las jefaturas están matriculadas en el curso «Jefaturas Virtuales»: al entrar en él,
 *   el bloque muestra la inactividad de su centro en lugar de la del curso.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class centres {
    /** @var string Nombre corto del rol de jefatura si no se configura. */
    public const DEFAULT_JEFATURA_ROLE = 'jefatura-estudios';

    /** @var string Nombre corto del curso de jefaturas si no se configura ni lo da local_gestionprof. */
    public const DEFAULT_JEFATURAS_COURSE = 'jefaturas_virtuales';

    /**
     * Id del rol de jefatura de estudios.
     *
     * @return int 0 si no existe.
     */
    public static function jefatura_roleid(): int {
        global $DB;

        $shortname = trim((string) get_config('block_fpfacilitador', 'jefaturarole'));
        $shortname = $shortname !== '' ? $shortname : self::DEFAULT_JEFATURA_ROLE;
        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname]);
    }

    /**
     * Id del curso «Jefaturas Virtuales».
     *
     * Orden: ajuste del bloque (nombre corto), ajuste `cursojefaturas` de local_gestionprof
     * y, por último, el nombre corto por defecto.
     *
     * @return int 0 si no existe.
     */
    public static function jefaturas_courseid(): int {
        global $DB;

        $shortname = trim((string) get_config('block_fpfacilitador', 'jefaturascourse'));
        if ($shortname !== '') {
            return (int) $DB->get_field('course', 'id', ['shortname' => $shortname]);
        }
        $fromgestionprof = (int) get_config('local_gestionprof', 'cursojefaturas');
        if ($fromgestionprof && $DB->record_exists('course', ['id' => $fromgestionprof])) {
            return $fromgestionprof;
        }
        return (int) $DB->get_field('course', 'id', ['shortname' => self::DEFAULT_JEFATURAS_COURSE]);
    }

    /**
     * Es el curso de jefaturas.
     *
     * @param int $courseid
     * @return bool
     */
    public static function is_jefaturas_course(int $courseid): bool {
        $id = self::jefaturas_courseid();
        return $id && $id === $courseid;
    }

    /**
     * Puede consultar todos los centros (administración y gestores del sitio).
     *
     * @param int|null $userid
     * @return bool
     */
    public static function can_view_all(?int $userid = null): bool {
        return has_capability(access::CAP_VIEW, context_system::instance(), $userid);
    }

    /**
     * Todos los centros: categorías raíz, salvo la del curso de jefaturas.
     *
     * @return array id => {id, name}
     */
    public static function all(): array {
        global $DB;

        $exclude = 0;
        $jefaturas = self::jefaturas_courseid();
        if ($jefaturas) {
            $category = (int) $DB->get_field('course', 'category', ['id' => $jefaturas]);
            $exclude = $category ? self::root_of_category($category) : 0;
        }
        $result = [];
        foreach ($DB->get_records('course_categories', ['parent' => 0], 'sortorder', 'id, name') as $cat) {
            if ((int) $cat->id !== $exclude) {
                $result[(int) $cat->id] = (object) ['id' => (int) $cat->id, 'name' => $cat->name];
            }
        }
        return $result;
    }

    /**
     * Centros en los que el usuario tiene el rol de jefatura de estudios.
     *
     * @param int $userid
     * @return array id => {id, name}
     */
    public static function of_jefatura(int $userid): array {
        global $DB;

        $roleid = self::jefatura_roleid();
        if (!$roleid) {
            return [];
        }
        $sql = "SELECT ra.id, ctx.contextlevel, ctx.instanceid
                  FROM {role_assignments} ra
                  JOIN {context} ctx ON ctx.id = ra.contextid
                 WHERE ra.userid = :userid AND ra.roleid = :roleid
                   AND ctx.contextlevel IN (:catlevel, :courselevel)";
        $assignments = $DB->get_records_sql($sql, ['userid' => $userid, 'roleid' => $roleid,
            'catlevel' => CONTEXT_COURSECAT, 'courselevel' => CONTEXT_COURSE]);
        $roots = [];
        foreach ($assignments as $a) {
            $categoryid = (int) $a->contextlevel === CONTEXT_COURSECAT ? (int) $a->instanceid
                : (int) $DB->get_field('course', 'category', ['id' => $a->instanceid]);
            if ($categoryid) {
                $root = self::root_of_category($categoryid);
                if ($root) {
                    $roots[$root] = $root;
                }
            }
        }
        $all = self::all();
        return array_intersect_key($all, $roots);
    }

    /**
     * Centros que puede consultar el usuario.
     *
     * @param int|null $userid
     * @return array id => {id, name}
     */
    public static function for_user(?int $userid = null): array {
        global $USER;

        $userid = $userid ?? (int) $USER->id;
        if (!isloggedin() || isguestuser()) {
            return [];
        }
        return self::can_view_all($userid) ? self::all() : self::of_jefatura($userid);
    }

    /**
     * Categoría raíz de una categoría.
     *
     * @param int $categoryid
     * @return int 0 si no existe.
     */
    public static function root_of_category(int $categoryid): int {
        global $DB;

        $path = $DB->get_field('course_categories', 'path', ['id' => $categoryid]);
        return $path === false ? 0 : (int) explode('/', trim($path, '/'))[0];
    }
}
