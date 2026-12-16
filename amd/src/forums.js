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
 * Panel «Foros»: mensajes sin leer en los foros de todos los cursos del usuario.
 *
 * 1. Lista los cursos con core_course_get_enrolled_courses_by_timeline_classification.
 * 2. Consulta cada curso con block_fpfacilitador_get_course_forums, con dos peticiones a la
 *    vez como máximo.
 *
 * Solo lee contadores: no abre discusiones ni marca mensajes como leídos.
 *
 * @module     block_fpfacilitador/forums
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax', 'core/templates', 'core/str', 'core/notification'], function(Ajax, Templates, Str, Notification) {
    var CONCURRENCY = 2;
    var PAGE_SIZE = 100;
    var MAX_PAGES = 20;

    /**
     * Llama a una función externa.
     *
     * @param {String} methodname
     * @param {Object} args
     * @return {Promise}
     */
    var call = function(methodname, args) {
        return Ajax.call([{methodname: methodname, args: args}])[0];
    };

    /**
     * Obtiene todos los cursos del usuario, página a página.
     *
     * @param {Object} state
     * @return {Promise<Array>}
     */
    var getCourses = async function(state) {
        var courses = [];
        var seen = {};
        var offset = 0;
        for (var page = 0; page < MAX_PAGES && !state.cancelled; page++) {
            var data = await call('core_course_get_enrolled_courses_by_timeline_classification', {
                classification: 'allincludinghidden',
                limit: PAGE_SIZE,
                offset: offset,
                sort: 'fullname'
            });
            (data.courses || []).forEach(function(course) {
                if (!seen[course.id]) {
                    seen[course.id] = true;
                    courses.push({id: course.id, name: course.fullnamedisplay || course.fullname, url: course.viewurl});
                }
            });
            var next = parseInt(data.nextoffset, 10);
            if (!data.courses || !data.courses.length || isNaN(next) || next <= offset) {
                return courses;
            }
            offset = next;
        }
        if (!state.cancelled) {
            state.partial = true;
        }
        return courses;
    };

    /**
     * Panel de un bloque.
     *
     * @param {HTMLElement} root
     * @param {Boolean} autostart
     * @param {Object} strings
     */
    var Panel = function(root, autostart, strings) {
        this.root = root;
        this.strings = strings;
        this.start = root.querySelector('[data-action="fpf-forums-start"]');
        this.cancel = root.querySelector('[data-action="fpf-forums-cancel"]');
        this.filter = root.querySelector('[data-action="fpf-forums-filter"]');
        this.auto = root.querySelector('[data-action="fpf-forums-auto"]');
        this.summary = root.querySelector('[data-region="fpf-forums-summary"]');
        this.status = root.querySelector('[data-region="fpf-forums-status"]');
        this.results = root.querySelector('[data-region="fpf-forums-results"]');
        this.state = null;

        var self = this;
        this.start.addEventListener('click', function() {
            self.run();
        });
        this.cancel.addEventListener('click', function() {
            if (self.state) {
                self.state.cancelled = true;
            }
        });
        this.filter.addEventListener('change', function() {
            self.render();
        });
        this.auto.addEventListener('change', function() {
            call('core_user_update_user_preferences', {
                preferences: [{type: 'block_fpfacilitador_forums_auto', value: self.auto.checked ? 1 : 0}]
            }).catch(Notification.exception);
        });
        if (autostart) {
            this.run();
        }
    };

    /**
     * Ejecuta la consulta.
     */
    Panel.prototype.run = async function() {
        if (this.state && this.state.running) {
            return;
        }
        var state = {running: true, cancelled: false, partial: false, courses: [], total: 0, progress: 0, done: false};
        this.state = state;
        this.start.disabled = true;
        this.cancel.hidden = false;
        this.summary.textContent = '';
        this.results.innerHTML = '';
        this.setStatus(this.strings.discovering);

        try {
            var courses = await getCourses(state);
            state.total = courses.length;
            var next = 0;
            var self = this;
            var worker = async function() {
                while (next < courses.length && !state.cancelled) {
                    var course = courses[next++];
                    try {
                        var result = await call('block_fpfacilitador_get_course_forums', {courseid: course.id});
                        state.courses.push({name: result.coursename, url: result.courseurl, forums: result.forums, error: ''});
                    } catch (e) {
                        state.partial = true;
                        state.courses.push({name: course.name, url: course.url, forums: [],
                            error: (e && e.message) || self.strings.courseerror});
                    }
                    state.progress++;
                    self.setStatus(self.strings.progress.replace('{$a->done}', state.progress)
                        .replace('{$a->total}', state.total));
                }
            };
            var workers = [];
            for (var i = 0; i < CONCURRENCY; i++) {
                workers.push(worker());
            }
            await Promise.all(workers);
            if (state.cancelled) {
                state.partial = true;
            }
            state.done = true;
            var time = new Date().toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
            this.setStatus(this.strings.reviewed.replace('{$a->done}', state.progress).replace('{$a->total}', state.total) +
                ' · ' + time + (state.partial ? ' · ' + this.strings.partial : ''));
        } catch (e) {
            state.partial = true;
            this.setStatus((e && e.message) || this.strings.courseerror);
        } finally {
            state.running = false;
            this.start.disabled = false;
            this.start.textContent = this.strings.refresh;
            this.cancel.hidden = true;
            this.render();
        }
    };

    /**
     * Mensaje de estado.
     *
     * @param {String} text
     */
    Panel.prototype.setStatus = function(text) {
        this.status.textContent = text;
    };

    /**
     * Dibuja los resultados según el filtro elegido.
     */
    Panel.prototype.render = function() {
        var state = this.state;
        if (!state) {
            return;
        }
        var showall = this.filter.value === 'all';
        var unread = 0;
        var untracked = 0;
        var courses = state.courses.slice().sort(function(a, b) {
            return a.name.localeCompare(b.name);
        }).map(function(course) {
            course.forums.forEach(function(forum) {
                if (forum.tracked) {
                    unread += forum.unread;
                } else {
                    untracked++;
                }
            });
            var shown = course.forums.filter(function(forum) {
                return showall || !forum.tracked || forum.unread > 0;
            });
            return {name: course.name, url: course.url, error: course.error, forums: shown,
                empty: showall && !course.forums.length && !course.error};
        }).filter(function(course) {
            return showall || course.forums.length || course.error;
        });

        this.summary.textContent = this.strings.summary.replace('{$a}', unread);
        // Número visible también con el bloque plegado.
        var bar = this.root.querySelector('[data-region="fpf-bar-forums"]');
        var barcount = this.root.querySelector('[data-region="fpf-bar-forums-count"]');
        if (bar && barcount && state.done) {
            barcount.textContent = unread;
            barcount.classList.toggle('fpf-badge-alert', unread > 0);
            bar.hidden = false;
        }
        var context = {
            courses: courses,
            untracked: untracked,
            warnings: state.partial ? [{text: this.strings.partial}] : [],
            nothingpending: state.done && !unread && !untracked && !state.partial && state.total > 0
        };
        var results = this.results;
        Templates.renderForPromise('block_fpfacilitador/forums_results', context).then(function(rendered) {
            Templates.replaceNodeContents(results, rendered.html, rendered.js);
            return null;
        }).catch(Notification.exception);
    };

    return {
        /**
         * Inicia el panel de un bloque.
         *
         * @param {String} uniqid Id del contenedor del bloque.
         * @param {Boolean} autostart Consultar al cargar la página.
         */
        init: function(uniqid, autostart) {
            var root = document.getElementById(uniqid);
            if (!root || root.dataset.fpfForums) {
                return;
            }
            root.dataset.fpfForums = '1';
            Str.get_strings([
                {key: 'forums_discovering', component: 'block_fpfacilitador'},
                {key: 'forums_progress', component: 'block_fpfacilitador'},
                {key: 'forums_reviewed', component: 'block_fpfacilitador'},
                {key: 'forums_partial', component: 'block_fpfacilitador'},
                {key: 'forums_summary', component: 'block_fpfacilitador'},
                {key: 'forums_refresh', component: 'block_fpfacilitador'},
                {key: 'forums_courseerror', component: 'block_fpfacilitador'}
            ]).then(function(s) {
                new Panel(root, autostart, {
                    discovering: s[0], progress: s[1], reviewed: s[2], partial: s[3],
                    summary: s[4], refresh: s[5], courseerror: s[6]
                });
                return null;
            }).catch(Notification.exception);
        }
    };
});
