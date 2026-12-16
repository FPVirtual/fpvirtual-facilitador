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
 * Instalación: protege el bloque y crea sus instancias en todos los cursos y en el Área personal.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Se ejecuta una vez al instalar el bloque (el registro en {block} ya existe).
 *
 * @return bool
 */
function xmldb_block_fpfacilitador_install() {
    // Las capacidades se registran después de este script; se adelanta para poder
    // concedérselas a la jefatura de estudios.
    update_capabilities('block_fpfacilitador');
    \block_fpfacilitador\local\setup::run();
    return true;
}
