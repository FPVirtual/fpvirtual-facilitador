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

use block_fpfacilitador\local\access;
use block_fpfacilitador\local\enrolments;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;

/**
 * Registra que el docente ha visto las altas del curso (sección «Altas» desplegada).
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mark_enrolments_seen extends external_api {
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
     * Registra la visita.
     *
     * @param int $courseid
     * @return bool
     */
    public static function execute(int $courseid): bool {
        global $USER;

        ['courseid' => $courseid] = self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid]);
        $context = \context_course::instance($courseid);
        self::validate_context($context);
        require_capability(access::CAP_VIEW, $context);
        enrolments::mark_seen((int) $USER->id, $courseid);
        return true;
    }

    /**
     * Respuesta.
     *
     * @return external_value
     */
    public static function execute_returns(): external_value {
        return new external_value(PARAM_BOOL, 'Registrado');
    }
}
