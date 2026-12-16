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

namespace block_fpfacilitador\external;

use block_fpfacilitador\local\forums;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Foros de un curso y sus mensajes sin leer (panel «Foros»).
 *
 * El panel la llama una vez por curso, con dos peticiones simultáneas como máximo.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_course_forums extends external_api {
    /**
     * Parámetros.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Id del curso'),
        ]);
    }

    /**
     * Ejecuta la consulta.
     *
     * @param int $courseid
     * @return array
     */
    public static function execute(int $courseid): array {
        ['courseid' => $courseid] = self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid]);

        $course = get_course($courseid);
        $context = \context_course::instance($course->id);
        // Comprueba que el usuario puede entrar en el curso (matrícula, visibilidad...).
        self::validate_context($context);

        return [
            'courseid' => (int) $course->id,
            'coursename' => \core_external\util::format_string($course->fullname, $context),
            'courseurl' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'forums' => forums::get_course_forums($course),
        ];
    }

    /**
     * Respuesta.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'courseid' => new external_value(PARAM_INT, 'Id del curso'),
            'coursename' => new external_value(PARAM_TEXT, 'Nombre del curso'),
            'courseurl' => new external_value(PARAM_URL, 'Dirección del curso'),
            'forums' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Id del foro'),
                'cmid' => new external_value(PARAM_INT, 'Id del módulo de curso'),
                'name' => new external_value(PARAM_TEXT, 'Nombre del foro'),
                'url' => new external_value(PARAM_URL, 'Dirección del foro'),
                'tracked' => new external_value(PARAM_BOOL, 'El usuario hace seguimiento y hay contador'),
                'unread' => new external_value(PARAM_INT, 'Mensajes sin leer (0 si no hay seguimiento)'),
            ])),
        ]);
    }
}
