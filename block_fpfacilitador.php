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
use block_fpfacilitador\local\centres;
use block_fpfacilitador\local\enrolments;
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
     * Sin cabecera: la primera línea del propio bloque hace de título y permite plegarlo.
     *
     * @return bool
     */
    public function hide_header() {
        return true;
    }

    /**
     * Contenido del bloque.
     *
     * @return stdClass
     */
    public function get_content() {
        global $OUTPUT, $USER;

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
        $iscentre = $iscourse && centres::is_jefaturas_course((int) $course->id);

        $uniqid = html_writer::random_id('fpfacilitador');
        $collapsed = (bool) get_user_preferences(provider::PREF_COLLAPSED, false);
        $data = [
            'uniqid' => $uniqid,
            'title' => get_string('pluginname', 'block_fpfacilitador'),
            'expanded' => !$collapsed,
            'footer' => branding::footer_data(),
            'helpurl' => (new moodle_url('/blocks/fpfacilitador/ayuda.php',
                $iscourse ? ['courseid' => $course->id] : []))->out(false),
            'forumsauto' => (bool) get_user_preferences(provider::PREF_FORUMS_AUTO, false),
        ];
        if ($iscentre) {
            $data['centre'] = $this->centre_data((int) $course->id);
            $data['summarytotal'] = $data['centre']['total'];
        } else if ($iscourse) {
            $data['inactivity'] = $this->inactivity_data((int) $course->id);
            $data['summarytotal'] = $data['inactivity']['total'];
            $data['enrolments'] = enrolments::block_data((int) $course->id, (int) $USER->id);
        }
        $data['hassummarytotal'] = isset($data['summarytotal']);
        $this->content->text = $OUTPUT->render_from_template('block_fpfacilitador/block', $data);

        $this->page->requires->js_call_amd('block_fpfacilitador/collapse', 'init', [$uniqid]);
        if (!empty($data['enrolments'])) {
            $this->page->requires->js_call_amd('block_fpfacilitador/enrolments', 'init', [$uniqid, (int) $course->id]);
        }
        $this->page->requires->js_call_amd('block_fpfacilitador/forums', 'init', [$uniqid, $data['forumsauto']]);
        if ($iscourse && get_config('block_fpfacilitador', 'position') !== 'region') {
            $this->page->requires->js_call_amd('block_fpfacilitador/relocate', 'init', [(int) $this->instance->id]);
        }
        return $this->content;
    }

    /**
     * Enlaces por filtro.
     *
     * @param array $counts filtro => número
     * @param moodle_url $baseurl
     * @return array
     */
    protected function filters_data(array $counts, moodle_url $baseurl): array {
        $filters = [];
        foreach (inactivity::filters() as $filter) {
            $filters[] = [
                'filter' => $filter,
                'label' => inactivity::filter_label($filter),
                'count' => $counts[$filter],
                'hascount' => $counts[$filter] > 0,
                'url' => (new moodle_url($baseurl, ['filter' => $filter]))->out(false),
            ];
        }
        return $filters;
    }

    /**
     * Resumen de inactividad del curso para la entrada «Inactividad».
     *
     * @param int $courseid
     * @return array
     */
    protected function inactivity_data(int $courseid): array {
        $counts = inactivity::counts($courseid);
        $url = new moodle_url('/blocks/fpfacilitador/inactividad.php', ['courseid' => $courseid]);
        return [
            'filters' => $this->filters_data($counts, $url),
            'total' => array_sum($counts),
            'url' => $url->out(false),
        ];
    }

    /**
     * Resumen de inactividad por centro, en el curso de jefaturas.
     *
     * Las jefaturas tienen uno o pocos centros: se muestran sus números. La gestión del
     * sitio puede ver todos los centros: solo se enlaza a la página, que tiene un selector.
     *
     * @param int $courseid Curso de jefaturas.
     * @return array
     */
    protected function centre_data(int $courseid): array {
        global $USER;

        $all = centres::can_view_all();
        $list = $all ? [] : centres::of_jefatura((int) $USER->id);
        $items = [];
        $total = 0;
        foreach ($list as $centre) {
            $counts = inactivity::centre_counts($centre->id);
            $total += array_sum($counts);
            $url = new moodle_url('/blocks/fpfacilitador/centro.php', ['courseid' => $courseid, 'categoryid' => $centre->id]);
            $items[] = [
                'name' => format_string($centre->name),
                'filters' => $this->filters_data($counts, $url),
                'url' => $url->out(false),
            ];
        }
        return [
            'centres' => $items,
            'all' => $all,
            'allurl' => (new moodle_url('/blocks/fpfacilitador/centro.php', ['courseid' => $courseid]))->out(false),
            'total' => $total,
        ];
    }
}
