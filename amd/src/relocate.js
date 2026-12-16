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
 * Coloca el bloque encima del listado de contenidos del curso.
 *
 * Boost y los temas derivados (Moove) solo tienen la región de bloques «side-pre», que en
 * Moodle 4.x/5.x está dentro de un cajón lateral cerrado por defecto. Para que el bloque
 * quede en la parte superior del curso se mueve su elemento al principio del contenido.
 *
 * @module     block_fpfacilitador/relocate
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    var TARGETS = [
        '#region-main .course-content',
        '#region-main [role="main"]',
        '#region-main'
    ];

    return {
        /**
         * Mueve el bloque.
         *
         * @param {Number} instanceid Id de la instancia del bloque.
         */
        init: function(instanceid) {
            var block = document.getElementById('inst' + instanceid);
            if (!block || block.classList.contains('fpf-relocated')) {
                return;
            }
            var target = null;
            for (var i = 0; i < TARGETS.length && !target; i++) {
                target = document.querySelector(TARGETS[i]);
            }
            if (!target || target.contains(block)) {
                return;
            }
            block.classList.add('fpf-relocated');
            target.insertBefore(block, target.firstChild);
        }
    };
});
