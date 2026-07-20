<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\report;

defined('MOODLE_INTERNAL') || die();

/**
 * Convierte una fila de cola (calificacion o finalizacion) en el payload que se envia a SAP-PI.
 *
 * Contrato de SAP-PI aun no confirmado (ver CLAUDE.md original, seccion 10): se asume
 * un objeto con idEmpleado, idCurso y los campos propios de cada cola (calificacionFinal/
 * calificacionMaxima/fechaCalificacion, o fechaFinalizacion), en ambos casos ISO 8601.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mapper {

    /**
     * @param \stdClass $row Fila de local_sapreport_grade.
     * @return array Registro listo para enviar a SAP-PI.
     */
    public function to_payload(\stdClass $row): array {
        return [
            'idEmpleado' => $row->idempleado,
            'idCurso' => $this->course_id($row),
            'nombreCurso' => (string) $row->coursefullname,
            'calificacionFinal' => $row->finalgrade !== null ? (float) $row->finalgrade : null,
            'calificacionMaxima' => $row->grademax !== null ? (float) $row->grademax : null,
            'fechaCalificacion' => gmdate('Y-m-d\TH:i:s', $row->timegraded),
        ];
    }

    /**
     * @param \stdClass $row Fila de local_sapreport_completion.
     * @return array Registro listo para enviar a SAP-PI.
     */
    public function to_completion_payload(\stdClass $row): array {
        return [
            'idEmpleado' => $row->idempleado,
            'idCurso' => $this->course_id($row),
            'fechaFinalizacion' => gmdate('Y-m-d\TH:i:s', $row->timecompleted),
        ];
    }

    /**
     * @param \stdClass $row Fila con courseidnumber/courseid.
     * @return string
     */
    protected function course_id(\stdClass $row): string {
        return $row->courseidnumber !== '' && $row->courseidnumber !== null
            ? $row->courseidnumber
            : (string) $row->courseid;
    }
}
