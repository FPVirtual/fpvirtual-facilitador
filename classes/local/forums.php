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

/**
 * Mensajes sin leer de los foros de un curso, para el usuario actual.
 *
 * Usa el mismo cálculo que el índice de foros de Moodle 4.5 (`mod/forum/index.php`):
 * `forum_tp_count_forum_unread_posts()`, que respeta grupos y respuestas privadas.
 * Solo lee: no abre discusiones ni marca nada como leído.
 *
 * Si el usuario no hace seguimiento del foro (o el foro no lo permite) no hay contador
 * fiable: se devuelve `tracked = false` y la interfaz muestra «Sin seguimiento».
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class forums {
    /**
     * Foros visibles del curso con sus mensajes sin leer.
     *
     * @param \stdClass $course
     * @return array Lista de [id, cmid, name, url, tracked, unread].
     */
    public static function get_course_forums(\stdClass $course): array {
        global $CFG, $DB, $USER;

        require_once($CFG->dirroot . '/mod/forum/lib.php');

        $modinfo = get_fast_modinfo($course, $USER->id);
        $cms = $modinfo->get_instances_of('forum');
        if (!$cms) {
            return [];
        }
        $records = $DB->get_records_list('forum', 'id', array_keys($cms), '', 'id, course, name, type, trackingtype');

        $result = [];
        foreach ($cms as $forumid => $cm) {
            if (!$cm->uservisible || empty($records[$forumid])) {
                continue;
            }
            $forum = $records[$forumid];
            $tracked = forum_tp_can_track_forums($forum) && forum_tp_is_tracked($forum);
            $unread = $tracked ? (int) forum_tp_count_forum_unread_posts($cm, $course) : 0;
            $url = new \moodle_url('/mod/forum/view.php', ['id' => $cm->id]);
            if ($unread > 0) {
                $url->set_anchor('unread');
            }
            $result[] = [
                'id' => (int) $forum->id,
                'cmid' => (int) $cm->id,
                'name' => format_string($cm->name, true, ['context' => $cm->context]),
                'url' => $url->out(false),
                'tracked' => $tracked,
                'unread' => $unread,
            ];
        }
        return $result;
    }
}
