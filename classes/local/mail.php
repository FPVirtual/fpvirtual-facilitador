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
 * Adaptador del correo interno (plugin local_mail 2.x).
 *
 * Crea un BORRADOR con el alumnado en CCO usando la misma API que `local/mail/create.php`
 * (local_mail 2.15 a 2.18). Nunca lo envía: el docente lo revisa y pulsa «Enviar».
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mail {
    /** @var string El mensaje sigue siendo un borrador. */
    public const STATE_DRAFT = 'draft';
    /** @var string El mensaje se ha enviado. */
    public const STATE_SENT = 'sent';
    /** @var string El mensaje ya no existe. */
    public const STATE_MISSING = 'missing';
    /** @var string No se puede saber (local_mail no está instalado). */
    public const STATE_UNKNOWN = 'unknown';

    /** @var int Longitud máxima del asunto en local_mail. */
    public const SUBJECT_MAXLENGTH = 100;

    /**
     * local_mail 2.x está instalado y ofrece la API necesaria.
     *
     * @return bool
     */
    public static function is_available(): bool {
        return \core_component::get_component_directory('local_mail') !== null
            && get_config('local_mail', 'version') !== false
            && class_exists('\local_mail\message_data')
            && class_exists('\local_mail\message')
            && method_exists('\local_mail\message', 'create');
    }

    /**
     * El usuario actual puede escribir en el correo de este curso.
     *
     * local_mail solo lo permite en los cursos en los que el usuario está matriculado.
     *
     * @param int $courseid
     * @return bool
     */
    public static function can_use(int $courseid): bool {
        if (!self::is_available()) {
            return false;
        }
        try {
            $user = \local_mail\user::current();
            $course = \local_mail\course::get($courseid);
            return $user && $user->can_use_mail($course);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Convierte el texto escrito por el docente en HTML seguro: párrafos y saltos de línea.
     *
     * @param string $text
     * @return string
     */
    public static function text_to_html(string $text): string {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        $paragraphs = preg_split('/\n\s*\n/', $text);
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $html .= '<p>' . nl2br(s(trim($paragraph)), false) . '</p>';
        }
        return $html;
    }

    /**
     * Sustituye el marcador del nombre del módulo (curso).
     *
     * @param string $text
     * @param string $coursename
     * @return string
     */
    public static function with_course(string $text, string $coursename): string {
        return preg_replace('/\[NombreDelM[oó]dulo\]/iu', $coursename, $text);
    }

    /**
     * Crea un borrador en el correo del curso, con el alumnado en CCO.
     *
     * @param int $courseid
     * @param int[] $studentids
     * @param string $subject
     * @param string $message Texto plano.
     * @return int Id del mensaje.
     */
    public static function create_draft(int $courseid, array $studentids, string $subject, string $message): int {
        if (!self::can_use($courseid)) {
            throw new \moodle_exception('errormailnotavailable', 'block_fpfacilitador');
        }
        $user = \local_mail\user::current();
        $course = \local_mail\course::get($courseid);

        $data = \local_mail\message_data::new($course, $user);
        $data->bcc = array_values(\local_mail\user::get_many(array_values(array_unique($studentids))));
        $data->subject = \core_text::substr(trim($subject), 0, self::SUBJECT_MAXLENGTH);
        $data->content = self::text_to_html($message);
        $data->format = FORMAT_HTML;

        $created = \local_mail\message::create($data);
        if (class_exists('\local_mail\event\draft_created')) {
            \local_mail\event\draft_created::create_from_message($created)->trigger();
        }
        return (int) $created->id;
    }

    /**
     * Dirección del borrador en el correo.
     *
     * @param int $messageid
     * @return \moodle_url
     */
    public static function draft_url(int $messageid): \moodle_url {
        return new \moodle_url('/local/mail/view.php', ['t' => 'drafts', 'm' => $messageid]);
    }

    /**
     * Estado de un mensaje, leído directamente de las tablas de local_mail.
     *
     * @param int $messageid
     * @return string Una de las constantes STATE_*.
     */
    public static function message_state(int $messageid): string {
        global $DB;

        if (!self::tables_exist()) {
            return self::STATE_UNKNOWN;
        }
        $draft = $DB->get_field('local_mail_messages', 'draft', ['id' => $messageid]);
        if ($draft === false) {
            return self::STATE_MISSING;
        }
        // Un borrador en la papelera aún puede restaurarse y enviarse: sigue pendiente.
        // local_mail borra el registro al vaciar la papelera (STATE_MISSING).
        return (int) $draft === 1 ? self::STATE_DRAFT : self::STATE_SENT;
    }

    /**
     * Fecha de envío de un mensaje.
     *
     * @param int $messageid
     * @return int
     */
    public static function message_time(int $messageid): int {
        global $DB;

        if (!self::tables_exist()) {
            return 0;
        }
        return (int) $DB->get_field('local_mail_messages', 'time', ['id' => $messageid]);
    }

    /**
     * Las tablas de local_mail existen.
     *
     * @return bool
     */
    private static function tables_exist(): bool {
        global $DB;

        static $exists = null;
        if ($exists === null || (defined('PHPUNIT_TEST') && PHPUNIT_TEST)) {
            $manager = $DB->get_manager();
            $exists = $manager->table_exists('local_mail_messages') && $manager->table_exists('local_mail_message_users');
        }
        return $exists;
    }
}
