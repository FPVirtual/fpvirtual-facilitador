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
 * Funciones externas del bloque.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'block_fpfacilitador_get_course_forums' => [
        'classname' => \block_fpfacilitador\external\get_course_forums::class,
        'description' => 'Foros visibles de un curso y sus mensajes sin leer, sin marcarlos como leídos.',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'block_fpfacilitador_mark_enrolments_seen' => [
        'classname' => \block_fpfacilitador\external\mark_enrolments_seen::class,
        'description' => 'Registra que el docente ha visto las altas del curso.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
];
