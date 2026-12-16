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

namespace block_fpfacilitador\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use block_fpfacilitador\local\mail;

/**
 * Aviso por correo al alumnado del filtro seleccionado.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notice_form extends \moodleform {
    /**
     * Campos del formulario.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);
        $mform->addElement('hidden', 'filter');
        $mform->setType('filter', PARAM_ALPHA);

        $mform->addElement('text', 'subject', get_string('subject', 'block_fpfacilitador'),
            ['size' => 60, 'maxlength' => mail::SUBJECT_MAXLENGTH]);
        $mform->setType('subject', PARAM_TEXT);
        $mform->addRule('subject', null, 'required', null, 'client');
        $mform->addRule('subject', null, 'maxlength', mail::SUBJECT_MAXLENGTH, 'client');

        $mform->addElement('textarea', 'message', get_string('message', 'block_fpfacilitador'),
            ['rows' => 8, 'cols' => 60]);
        $mform->setType('message', PARAM_TEXT);
        $mform->addRule('message', null, 'required', null, 'client');
        $mform->addElement('static', 'placeholderhelp', '', get_string('placeholderhelp', 'block_fpfacilitador'));

        $mform->addElement('advcheckbox', 'includealready', get_string('includealready', 'block_fpfacilitador'),
            get_string('includealready_desc', 'block_fpfacilitador'));
        $mform->setDefault('includealready', 0);

        $this->add_action_buttons(false, get_string('preparedraft', 'block_fpfacilitador'));
    }

    /**
     * Validación en el servidor.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (trim($data['subject'] ?? '') === '') {
            $errors['subject'] = get_string('required');
        } else if (\core_text::strlen(trim($data['subject'])) > mail::SUBJECT_MAXLENGTH) {
            $errors['subject'] = get_string('maximumchars', '', mail::SUBJECT_MAXLENGTH);
        }
        if (trim($data['message'] ?? '') === '') {
            $errors['message'] = get_string('required');
        } else if (\core_text::strlen($data['message']) > 6000) {
            $errors['message'] = get_string('maximumchars', '', 6000);
        }
        return $errors;
    }
}
