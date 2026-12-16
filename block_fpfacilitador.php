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

use block_fpfacilitador\local\access;
use block_fpfacilitador\local\branding;
use block_fpfacilitador\local\inactivity;
use block_fpfacilitador\privacy\provider;

/**
 * Bloque Facilitador FP Virtual Aragón.
 *
 * Solo lo ve quien tiene `block/fpfacilitador:view` (profesorado, gestores, jefaturas y
 * administradores). Para el resto devuelve un contenido vacío, con lo que Moodle no lo
 * muestra.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_fpfacilitador extends block_base {
    /**
     * Inicialización.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_fpfacilitador');
    }

    /**
     * Páginas en las que puede aparecer: cursos y Área personal.
     *
     * @return array
     */
    public function applicable_formats() {
        return [
            'all' => false,
            'course-view' => true,
            'my' => true,
            'site' => false,
        ];
    }

    /**
     * Solo una instancia por página.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * No se puede ocultar: es obligatorio.
     *
     * @return bool
     */
    public function instance_can_be_hidden(): bool {
        return false;
    }

    /**
     * Tiene ajustes globales.
     *
     * @return bool
     */
    public function has_config() {
        return true;
    }

    /**
     * Nadie lo añade a mano: las instancias las crea el plugin (ver local\setup).
     *
     * @param moodle_page $page
     * @return bool
     */
    public function user_can_addto($page) {
        return false;
    }

    /**
     * Contenido del bloque.
     *
     * @return stdClass
     */
    public function get_content() {
        global $OUTPUT;

        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = (object) ['text' => '', 'footer' => ''];

        $course = $this->page->course;
        $iscourse = !empty($course->id) && $course->id != SITEID
            && str_starts_with((string) $this->page->pagetype, 'course-view-');
        if ($iscourse) {
            if (!access::can_view_in_course((int) $course->id)) {
                return $this->content;
            }
        } else if (!access::can_view_anywhere()) {
            return $this->content;
        }

        $uniqid = html_writer::random_id('fpfacilitador');
        $data = [
            'uniqid' => $uniqid,
            'iscourse' => $iscourse,
            'footer' => branding::footer_data(),
            'helpurl' => (new moodle_url('/blocks/fpfacilitador/ayuda.php',
                $iscourse ? ['courseid' => $course->id] : []))->out(false),
            'forumsauto' => (bool) get_user_preferences(provider::PREF_FORUMS_AUTO, false),
        ];
        if ($iscourse) {
            $data['inactivity'] = $this->inactivity_data((int) $course->id);
        }
        $this->content->text = $OUTPUT->render_from_template('block_fpfacilitador/block', $data);

        $this->page->requires->js_call_amd('block_fpfacilitador/forums', 'init', [$uniqid, $data['forumsauto']]);
        if ($iscourse && get_config('block_fpfacilitador', 'position') !== 'region') {
            $this->page->requires->js_call_amd('block_fpfacilitador/relocate', 'init', [(int) $this->instance->id]);
        }
        return $this->content;
    }

    /**
     * Resumen de inactividad del curso para la entrada «Inactividad».
     *
     * @param int $courseid
     * @return array
     */
    protected function inactivity_data(int $courseid): array {
        $counts = inactivity::counts($courseid);
        $filters = [];
        foreach (inactivity::filters() as $filter) {
            $filters[] = [
                'filter' => $filter,
                'label' => inactivity::filter_label($filter),
                'count' => $counts[$filter],
                'hascount' => $counts[$filter] > 0,
                'url' => (new moodle_url('/blocks/fpfacilitador/inactividad.php',
                    ['courseid' => $courseid, 'filter' => $filter]))->out(false),
            ];
        }
        return [
            'filters' => $filters,
            'total' => array_sum($counts),
            'url' => (new moodle_url('/blocks/fpfacilitador/inactividad.php', ['courseid' => $courseid]))->out(false),
        ];
    }
}
