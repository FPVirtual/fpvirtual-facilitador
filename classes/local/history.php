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
 * Historial de avisos de inactividad, compartido por el profesorado del curso.
 *
 * Un borrador preparado no es un envío. Cada registro nace como PENDING y pasa a SENT
 * solo cuando el mensaje de local_mail deja de ser borrador (el docente ha pulsado
 * «Enviar»). Si el borrador se borra, pasa a DISCARDED. Así no hace falta confirmar el
 * envío a mano, como en la extensión de Chrome.
 *
 * @package    block_fpfacilitador
 * @copyright  2026 FP Virtual Aragón
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class history {
    /** @var string Tabla. */
    public const TABLE = 'block_fpfacilitador_notice';

    /** @var int Borrador preparado, aún sin enviar. */
    public const PENDING = 0;
    /** @var int Enviado. */
    public const SENT = 1;
    /** @var int Borrador descartado o borrado. */
    public const DISCARDED = 2;

    /**
     * Registra un borrador recién preparado.
     *
     * @param int $courseid
     * @param int $senderid
     * @param int $messageid
     * @param string $filter
     * @param int[] $studentids
     */
    public static function add_pending(int $courseid, int $senderid, int $messageid, string $filter, array $studentids): void {
        global $DB;

        $now = time();
        $records = [];
        foreach (array_unique(array_map('intval', $studentids)) as $studentid) {
            $records[] = (object) [
                'courseid' => $courseid,
                'studentid' => $studentid,
                'senderid' => $senderid,
                'messageid' => $messageid,
                'filter' => $filter,
                'status' => self::PENDING,
                'timecreated' => $now,
                'timesent' => 0,
            ];
        }
        $DB->insert_records(self::TABLE, $records);
    }

    /**
     * Actualiza los borradores pendientes de un curso según el estado real del correo.
     *
     * @param int $courseid
     * @return int Registros cambiados.
     */
    public static function reconcile(int $courseid): int {
        global $DB;

        $messageids = $DB->get_fieldset_select(self::TABLE, 'DISTINCT messageid',
            'courseid = :courseid AND status = :status', ['courseid' => $courseid, 'status' => self::PENDING]);
        if (!$messageids) {
            return 0;
        }
        $changed = 0;
        foreach ($messageids as $messageid) {
            $state = mail::message_state((int) $messageid);
            if ($state === mail::STATE_DRAFT || $state === mail::STATE_UNKNOWN) {
                continue;
            }
            $params = ['courseid' => $courseid, 'messageid' => $messageid, 'status' => self::PENDING];
            if ($state === mail::STATE_SENT) {
                $time = mail::message_time((int) $messageid) ?: time();
                $DB->set_field_select(self::TABLE, 'timesent', $time,
                    'courseid = :courseid AND messageid = :messageid AND status = :status', $params);
                $newstatus = self::SENT;
            } else {
                $newstatus = self::DISCARDED;
            }
            $changed += $DB->count_records(self::TABLE, $params);
            $DB->set_field_select(self::TABLE, 'status', $newstatus,
                'courseid = :courseid AND messageid = :messageid AND status = :status', $params);
        }
        return $changed;
    }

    /**
     * Último aviso enviado a cada estudiante del curso.
     *
     * @param int $courseid
     * @return array studentid => timesent
     */
    public static function last_sent(int $courseid): array {
        global $DB;

        return array_map('intval', $DB->get_records_sql_menu(
            "SELECT studentid, MAX(timesent)
               FROM {" . self::TABLE . "}
              WHERE courseid = :courseid AND status = :status
           GROUP BY studentid",
            ['courseid' => $courseid, 'status' => self::SENT]));
    }

    /**
     * Borrador pendiente de cada estudiante del curso.
     *
     * @param int $courseid
     * @return array studentid => messageid
     */
    public static function pending_by_student(int $courseid): array {
        global $DB;

        return array_map('intval', $DB->get_records_sql_menu(
            "SELECT studentid, MAX(messageid)
               FROM {" . self::TABLE . "}
              WHERE courseid = :courseid AND status = :status
           GROUP BY studentid",
            ['courseid' => $courseid, 'status' => self::PENDING]));
    }

    /**
     * Borradores pendientes del curso.
     *
     * @param int $courseid
     * @return array Objetos {messageid, senderid, filter, timecreated, recipients}
     */
    public static function pending_drafts(int $courseid): array {
        global $DB;

        return array_values($DB->get_records_sql(
            "SELECT messageid, senderid, filter, MIN(timecreated) AS timecreated, COUNT(1) AS recipients
               FROM {" . self::TABLE . "}
              WHERE courseid = :courseid AND status = :status
           GROUP BY messageid, senderid, filter
           ORDER BY MIN(timecreated) DESC",
            ['courseid' => $courseid, 'status' => self::PENDING]));
    }

    /**
     * Avisos enviados en el curso, el más reciente primero.
     *
     * @param int $courseid
     * @return array Registros con studentid, senderid, filter y timesent.
     */
    public static function sent(int $courseid): array {
        global $DB;

        return array_values($DB->get_records(self::TABLE,
            ['courseid' => $courseid, 'status' => self::SENT], 'timesent DESC, id DESC',
            'id, studentid, senderid, filter, timesent'));
    }

    /**
     * Excluye a quienes ya tienen un aviso enviado o un borrador pendiente.
     *
     * Los borradores pendientes se excluyen siempre, para no preparar dos avisos a la vez.
     *
     * @param int $courseid
     * @param int[] $studentids
     * @param bool $includealready Incluir también a quienes ya recibieron un aviso.
     * @return array [incluidos, número excluidos]
     */
    public static function exclude_notified(int $courseid, array $studentids, bool $includealready): array {
        $sent = $includealready ? [] : self::last_sent($courseid);
        $pending = self::pending_by_student($courseid);
        $included = array_values(array_filter($studentids,
            fn($id) => !isset($sent[$id]) && !isset($pending[$id])));
        return [$included, count($studentids) - count($included)];
    }

    /**
     * Marca un borrador como descartado en el historial (no toca el correo).
     *
     * @param int $courseid
     * @param int $messageid
     * @return bool Si había algo que descartar.
     */
    public static function discard(int $courseid, int $messageid): bool {
        global $DB;

        $params = ['courseid' => $courseid, 'messageid' => $messageid, 'status' => self::PENDING];
        if (!$DB->record_exists(self::TABLE, $params)) {
            return false;
        }
        $DB->set_field(self::TABLE, 'status', self::DISCARDED, $params);
        return true;
    }

    /**
     * Remitente de un borrador pendiente del curso.
     *
     * @param int $courseid
     * @param int $messageid
     * @return int|null
     */
    public static function pending_sender(int $courseid, int $messageid): ?int {
        global $DB;

        $sender = $DB->get_field(self::TABLE, 'senderid',
            ['courseid' => $courseid, 'messageid' => $messageid, 'status' => self::PENDING], IGNORE_MULTIPLE);
        return $sender ? (int) $sender : null;
    }

    /**
     * Borra todo el historial del curso.
     *
     * @param int $courseid
     */
    public static function clear(int $courseid): void {
        global $DB;

        $DB->delete_records(self::TABLE, ['courseid' => $courseid]);
    }
}
