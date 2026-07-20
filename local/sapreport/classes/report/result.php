<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\report;

defined('MOODLE_INTERNAL') || die();

/**
 * Resultado/reporte de una corrida de envio de calificaciones.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class result {

    /** @var int */
    public $logid = 0;

    /** @var bool */
    public $dryrun = false;

    /** @var string running|success|aborted|failed */
    public $status = 'running';

    /** @var string|null */
    public $errormessage = null;

    /** @var int */
    public $totalpending = 0;

    /** @var array<int,array{idempleado:string,courseid:int}> */
    public $sent = [];

    /** @var array<int,array{idempleado:string,courseid:int,reason:string}> */
    public $skipped = [];

    /** @var array<int,array{idempleado:string,courseid:int,reason:string}> */
    public $errors = [];

    /**
     * @return array<string,int> Totales por accion, para el resumen del log.
     */
    public function totals(): array {
        return [
            'totalpending' => $this->totalpending,
            'totalsent' => count($this->sent),
            'totalskipped' => count($this->skipped),
            'totalerrors' => count($this->errors),
        ];
    }

    /**
     * Todas las filas de detalle (skipped/errors) listas para volcar en
     * local_sapreport_log_detail o en el CSV descargable.
     *
     * @return array<int,array{idempleado:string,courseid:int,action:string,message:string}>
     */
    public function detail_rows(): array {
        $rows = [];
        foreach ($this->sent as $row) {
            $rows[] = [
                'idempleado' => $row['idempleado'],
                'courseid' => $row['courseid'],
                'action' => 'sent',
                'message' => '',
            ];
        }
        foreach ($this->skipped as $row) {
            $rows[] = [
                'idempleado' => $row['idempleado'],
                'courseid' => $row['courseid'],
                'action' => 'skipped',
                'message' => $row['reason'] ?? '',
            ];
        }
        foreach ($this->errors as $row) {
            $rows[] = [
                'idempleado' => $row['idempleado'],
                'courseid' => $row['courseid'],
                'action' => 'error',
                'message' => $row['reason'] ?? '',
            ];
        }
        return $rows;
    }
}
