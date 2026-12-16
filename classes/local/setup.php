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

use context_block;
use context_system;

/**
 * Colocación obligatoria del bloque.
 *
 * En lugar de añadir una instancia en cada curso, se crean dos instancias «fijas» en el
 * contexto del sistema con `showinsubcontexts = 1`:
 *
 * - `course-view-*`: aparece en la página principal de TODOS los cursos, también en los
 *   que se creen más tarde.
 * - `my-index`: aparece en el Área personal de todos los usuarios.
 *
 * El profesorado no tiene permisos en el contexto del sistema, así que no puede moverlas,
 * ocultarlas ni borrarlas. Además el tipo de bloque se marca como protegido
 * (`$CFG->undeletableblocktypes`), con lo que tampoco se puede borrar desde la interfaz ni
 * añadir a mano en otras páginas. La tarea programada `ensure_setup` vuelve a crear las
 * instancias si faltan.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup {
    /** @var string Nombre del bloque en {block}. */
    public const BLOCKNAME = 'fpfacilitador';

    /** @var string Patrón de página de los cursos. */
    public const PATTERN_COURSE = 'course-view-*';

    /** @var string Patrón de página del Área personal. */
    public const PATTERN_DASHBOARD = 'my-index';

    /**
     * Regiones y pesos de cada instancia fija. Peso -10: primero de su región.
     *
     * @return array patrón => [región, peso]
     */
    public static function placements(): array {
        return [
            self::PATTERN_COURSE => ['side-pre', -10],
            self::PATTERN_DASHBOARD => ['content', -10],
        ];
    }

    /**
     * Ejecuta todos los pasos. Es idempotente.
     *
     * @return array Resumen: instancias creadas y si se ha concedido el permiso a la jefatura.
     */
    public static function run(): array {
        self::protect();
        return [
            'created' => self::ensure_instances(),
            'jefatura' => self::grant_jefatura_role(),
        ];
    }

    /**
     * Crea las instancias fijas que falten.
     *
     * @return int Número de instancias creadas.
     */
    public static function ensure_instances(): int {
        global $DB;

        $syscontext = context_system::instance();
        $created = 0;
        foreach (self::placements() as $pattern => [$region, $weight]) {
            $exists = $DB->record_exists('block_instances', [
                'blockname' => self::BLOCKNAME,
                'parentcontextid' => $syscontext->id,
                'pagetypepattern' => $pattern,
            ]);
            if ($exists) {
                continue;
            }
            $now = time();
            $instance = (object) [
                'blockname' => self::BLOCKNAME,
                'parentcontextid' => $syscontext->id,
                'showinsubcontexts' => 1,
                'requiredbytheme' => 0,
                'pagetypepattern' => $pattern,
                'subpagepattern' => null,
                'defaultregion' => $region,
                'defaultweight' => $weight,
                'configdata' => '',
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $instance->id = $DB->insert_record('block_instances', $instance);
            context_block::instance($instance->id);
            $created++;
        }
        return $created;
    }

    /**
     * Marca el tipo de bloque como no eliminable (y no añadible desde la interfaz).
     *
     * Equivale a «Proteger» en Administración del sitio > Plugins > Bloques, sin exigir que
     * el usuario actual sea administrador (se ejecuta en la instalación y en cron).
     */
    public static function protect(): void {
        $types = \block_manager::get_undeletable_block_types();
        if (!in_array(self::BLOCKNAME, $types)) {
            $types[] = self::BLOCKNAME;
            set_config('undeletableblocktypes', implode(',', $types));
        }
    }

    /**
     * Retira la protección del bloque.
     */
    public static function unprotect(): void {
        $types = \block_manager::get_undeletable_block_types();
        if (in_array(self::BLOCKNAME, $types)) {
            set_config('undeletableblocktypes', implode(',', array_diff($types, [self::BLOCKNAME])));
        }
    }

    /**
     * Concede `block/fpfacilitador:view` al rol de jefatura de estudios, si existe.
     *
     * Solo se concede una vez: si un administrador lo cambia después en la definición del
     * rol, su decisión se respeta (no se vuelve a escribir un permiso ya definido).
     *
     * @return bool Si el rol tiene ahora el permiso definido por este método o ya lo tenía.
     */
    public static function grant_jefatura_role(): bool {
        global $DB;

        $shortname = trim((string) get_config('block_fpfacilitador', 'jefaturarole'));
        if ($shortname === '') {
            $shortname = 'jefatura-estudios';
        }
        $roleid = $DB->get_field('role', 'id', ['shortname' => $shortname]);
        if (!$roleid) {
            return false;
        }
        $syscontext = context_system::instance();
        $defined = $DB->record_exists('role_capabilities', [
            'roleid' => $roleid,
            'contextid' => $syscontext->id,
            'capability' => 'block/fpfacilitador:view',
        ]);
        if (!$defined) {
            assign_capability('block/fpfacilitador:view', CAP_ALLOW, $roleid, $syscontext->id);
            $syscontext->mark_dirty();
        }
        return true;
    }
}
