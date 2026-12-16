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
 * Recuerda si el usuario deja el bloque plegado (una línea) o desplegado.
 *
 * @module     block_fpfacilitador/collapse
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax', 'core/notification'], function(Ajax, Notification) {
    return {
        /**
         * Guarda la preferencia al plegar o desplegar.
         *
         * @param {String} uniqid Id del elemento details del bloque.
         */
        init: function(uniqid) {
            var details = document.getElementById(uniqid);
            if (!details || details.dataset.fpfCollapse) {
                return;
            }
            details.dataset.fpfCollapse = '1';
            details.addEventListener('toggle', function() {
                Ajax.call([{
                    methodname: 'core_user_update_user_preferences',
                    args: {preferences: [{type: 'block_fpfacilitador_collapsed', value: details.open ? 0 : 1}]}
                }])[0].catch(Notification.exception);
            });
        }
    };
});
