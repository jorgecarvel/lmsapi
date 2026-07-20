<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\report;

defined('MOODLE_INTERNAL') || die();

/**
 * Contrato comun para las colas de reporte hacia SAP-PI (calificaciones, finalizaciones, ...).
 *
 * El motor de envio (engine) no conoce la tabla ni los campos especificos de cada cola:
 * solo sabe pedir filas pendientes, convertirlas a payload y marcarlas como enviadas o
 * en error. Cada cola implementa esta interfaz sobre su propia tabla.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface queue_repository {

    /**
     * @param int $maxattempts Filas con attempts >= maxattempts se excluyen (fallo permanente).
     * @return \stdClass[] Filas pendientes de envio, indexadas por id.
     */
    public function fetch_pending(int $maxattempts): array;

    /**
     * @param \stdClass $row
     * @return array Payload listo para enviar a SAP-PI.
     */
    public function to_payload(\stdClass $row): array;

    /**
     * Marca una fila como enviada exitosamente.
     *
     * @param \stdClass $row
     * @return void
     */
    public function mark_sent(\stdClass $row): void;

    /**
     * Marca una fila como fallida, incrementando su contador de intentos.
     *
     * @param \stdClass $row
     * @param string $message
     * @return void
     */
    public function mark_error(\stdClass $row, string $message): void;
}
