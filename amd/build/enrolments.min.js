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
 * Sección «Altas»: registra la visita cuando el docente la ve (bloque desplegado).
 *
 * Las altas nuevas siguen resaltadas en esta página; en la siguiente visita solo queda
 * el listado.
 *
 * @module     block_fpfacilitador/enrolments
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax', 'core/notification'], function(Ajax, Notification) {
    return {
        /**
         * Inicia la sección.
         *
         * @param {String} uniqid Id del elemento details del bloque.
         * @param {Number} courseid Curso.
         */
        init: function(uniqid, courseid) {
            var details = document.getElementById(uniqid);
            if (!details || !details.querySelector('[data-region="fpf-enrolments"]')) {
                return;
            }
            var done = false;
            var markSeen = function() {
                if (done || !details.open) {
                    return;
                }
                done = true;
                Ajax.call([{
                    methodname: 'block_fpfacilitador_mark_enrolments_seen',
                    args: {courseid: courseid}
                }])[0].catch(Notification.exception);
            };
            details.addEventListener('toggle', markSeen);
            markSeen();
        }
    };
});
