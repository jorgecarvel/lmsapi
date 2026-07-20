<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync\sync;

defined('MOODLE_INTERNAL') || die();

/**
 * Resultado/reporte de una corrida de sincronizacion.
 *
 * @package    local_sapsync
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
    public $totalfetched = 0;

    /** @var array<int,array{idempleado:string,userid:int}> */
    public $created = [];

    /** @var array<int,array{idempleado:string,userid:int}> */
    public $updated = [];

    /** @var array<int,array{idempleado:string,userid:int,reason:string}> */
    public $suspended = [];

    /** @var array<int,array{idempleado:string,userid:int}> */
    public $reactivated = [];

    /** @var array<int,array{idempleado:string,reason:string}> */
    public $skipped = [];

    /** @var array<int,array{idempleado:string,reason:string}> */
    public $conflicts = [];

    /** @var array<int,array{idempleado:string,reason:string}> */
    public $errors = [];

    /**
     * @return array<string,int> Totales por accion, para el resumen del log.
     */
    public function totals(): array {
        return [
            'totalfetched' => $this->totalfetched,
            'totalcreated' => count($this->created),
            'totalupdated' => count($this->updated),
            'totalsuspended' => count($this->suspended),
            'totalreactivated' => count($this->reactivated),
            'totalskipped' => count($this->skipped),
            'totalconflicts' => count($this->conflicts),
            'totalerrors' => count($this->errors),
        ];
    }

    /**
     * Todas las filas de detalle (skipped/conflicts/errors) listas para volcar en
     * local_sapsync_log_detail o en el CSV descargable.
     *
     * @return array<int,array{idempleado:string,action:string,message:string}>
     */
    public function detail_rows(): array {
        $rows = [];
        foreach ($this->created as $row) {
            $rows[] = ['idempleado' => $row['idempleado'], 'action' => 'created', 'message' => ''];
        }
        foreach ($this->updated as $row) {
            $rows[] = ['idempleado' => $row['idempleado'], 'action' => 'updated', 'message' => ''];
        }
        foreach ($this->suspended as $row) {
            $rows[] = ['idempleado' => $row['idempleado'], 'action' => 'suspended', 'message' => $row['reason'] ?? ''];
        }
        foreach ($this->reactivated as $row) {
            $rows[] = ['idempleado' => $row['idempleado'], 'action' => 'reactivated', 'message' => ''];
        }
        foreach ($this->skipped as $row) {
            $rows[] = ['idempleado' => $row['idempleado'], 'action' => 'skipped', 'message' => $row['reason'] ?? ''];
        }
        foreach ($this->conflicts as $row) {
            $rows[] = ['idempleado' => $row['idempleado'], 'action' => 'conflict', 'message' => $row['reason'] ?? ''];
        }
        foreach ($this->errors as $row) {
            $rows[] = ['idempleado' => $row['idempleado'], 'action' => 'error', 'message' => $row['reason'] ?? ''];
        }
        return $rows;
    }
}
