<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\report;

use local_sapreport\client\sap_report_client;
use local_sapreport\client\sap_report_client_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Motor de envio: selecciona pendientes -> arma lotes -> envia -> marca resultado -> log.
 *
 * Generico sobre el tipo de cola (calificaciones, finalizaciones, ...): no conoce la
 * tabla ni los campos propios de cada una, solo habla con un {@see queue_repository}.
 *
 * Ejecucion en batch, no en tiempo real: el observer solo encola cambios en la tabla de
 * cada cola; esta clase es la unica que efectivamente llama a SAP-PI, y solo cuando se
 * dispara una corrida manual (UI/CLI) via task\send_adhoc, igual que local_sapsync.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class engine {

    /** @var string grade | completion */
    protected $queuetype;

    /** @var queue_repository */
    protected $repository;

    /** @var sap_report_client */
    protected $client;

    /**
     * @param string $queuetype grade | completion (para el log e historial).
     * @param queue_repository $repository Cola sobre la que opera esta corrida.
     * @param sap_report_client|null $client Cliente ya configurado con el endpoint de esta
     *        cola. Si es null, se usa un cliente con la configuracion por defecto del plugin
     *        (pensado sobre todo para pruebas; los llamadores reales deben pasar un cliente
     *        explicito construido con el endpoint correspondiente a $queuetype).
     */
    public function __construct(string $queuetype, queue_repository $repository, ?sap_report_client $client = null) {
        $this->queuetype = $queuetype;
        $this->repository = $repository;
        $this->client = $client ?? new sap_report_client();
    }

    /**
     * Ejecuta una corrida completa de envio.
     *
     * @param string $trigger manual_web | manual_cli | adhoc_task
     * @param bool $dryrun Si es true, arma los lotes pero no envia ni escribe nada.
     * @return result
     */
    public function run(string $trigger, bool $dryrun): result {
        global $DB, $USER;

        $result = new result();
        $result->dryrun = $dryrun;

        $log = new \stdClass();
        $log->queuetype = $this->queuetype;
        $log->timestarted = time();
        $log->runtrigger = $trigger;
        $log->dryrun = $dryrun ? 1 : 0;
        $log->status = 'running';
        $log->usermodified = $USER->id ?? 0;
        $log->id = $DB->insert_record('local_sapreport_log', $log);
        $result->logid = $log->id;

        $lockfactory = \core\lock\lock_config::get_lock_factory('local_sapreport');
        $lock = $lockfactory->get_lock('local_sapreport_run_' . $this->queuetype, 5);
        if (!$lock) {
            $this->finish($log, $result, 'aborted', get_string('errorconcurrentrun', 'local_sapreport'));
            return $result;
        }

        try {
            $maxattempts = max(1, (int) (get_config('local_sapreport', 'max_attempts') ?: 5));
            $pending = $this->repository->fetch_pending($maxattempts);

            $result->totalpending = count($pending);

            if (empty($pending)) {
                $this->finish($log, $result, 'success', null);
                return $result;
            }

            $batchsize = max(1, (int) (get_config('local_sapreport', 'batch_size') ?: 200));
            foreach (array_chunk($pending, $batchsize, true) as $batch) {
                $this->process_batch($batch, $dryrun, $result);
            }

            $this->finish($log, $result, 'success', null);
        } catch (\Throwable $e) {
            $this->finish($log, $result, 'failed', $e->getMessage());
        } finally {
            $lock->release();
        }

        return $result;
    }

    /**
     * Procesa un lote: arma el payload, lo envia (o simula) y actualiza cada fila via el repository.
     *
     * @param \stdClass[] $batch Filas de la cola indexadas por id.
     * @param bool $dryrun
     * @param result $result
     */
    protected function process_batch(array $batch, bool $dryrun, result $result): void {
        $payload = [];
        $validrows = [];

        foreach ($batch as $row) {
            if (empty($row->idempleado)) {
                $result->skipped[] = [
                    'idempleado' => (string) $row->idempleado,
                    'courseid' => (int) $row->courseid,
                    'reason' => get_string('errormissingidnumber', 'local_sapreport'),
                ];
                continue;
            }
            $payload[] = $this->repository->to_payload($row);
            $validrows[] = $row;
        }

        if (empty($validrows)) {
            return;
        }

        if ($dryrun) {
            foreach ($validrows as $row) {
                $result->sent[] = ['idempleado' => $row->idempleado, 'courseid' => (int) $row->courseid];
            }
            return;
        }

        try {
            $this->client->send_batch($payload);
            foreach ($validrows as $row) {
                $this->repository->mark_sent($row);
                $result->sent[] = ['idempleado' => $row->idempleado, 'courseid' => (int) $row->courseid];
            }
        } catch (sap_report_client_exception $e) {
            if (in_array($e->type, ['auth', 'config'], true)) {
                // Fallo no recuperable de la corrida completa: no tiene sentido seguir intentando.
                throw $e;
            }
            $this->mark_error($validrows, $e, $result);
        }
    }

    /**
     * Marca un lote fallido como error via el repository, incluyendo el mensaje de max_attempts.
     *
     * @param \stdClass[] $rows
     * @param sap_report_client_exception $e
     * @param result $result
     */
    protected function mark_error(array $rows, sap_report_client_exception $e, result $result): void {
        $maxattempts = max(1, (int) (get_config('local_sapreport', 'max_attempts') ?: 5));

        foreach ($rows as $row) {
            $attempts = (int) $row->attempts + 1;
            $message = get_string('sapreporterror_' . $e->type, 'local_sapreport');
            if ($attempts >= $maxattempts) {
                $message = get_string('errormaxattempts', 'local_sapreport', $maxattempts);
            }

            $this->repository->mark_error($row, $message);

            $result->errors[] = [
                'idempleado' => $row->idempleado,
                'courseid' => (int) $row->courseid,
                'reason' => $message,
            ];
        }
    }

    /**
     * Cierra el log de la corrida con el estado y totales finales, y dispara los eventos correspondientes.
     *
     * @param \stdClass $log
     * @param result $result
     * @param string $status
     * @param string|null $errormessage
     */
    protected function finish(\stdClass $log, result $result, string $status, ?string $errormessage): void {
        global $DB;

        $result->status = $status;
        $result->errormessage = $errormessage;

        $log->timefinished = time();
        $log->status = $status;
        $log->errormessage = $errormessage;
        foreach ($result->totals() as $field => $value) {
            $log->$field = $value;
        }
        $DB->update_record('local_sapreport_log', $log);

        if (!$result->dryrun && !empty($result->detail_rows())) {
            $rows = [];
            foreach ($result->detail_rows() as $row) {
                if (!in_array($row['action'], ['skipped', 'error'], true)) {
                    continue;
                }
                $detail = new \stdClass();
                $detail->logid = $log->id;
                $detail->idempleado = $row['idempleado'];
                $detail->courseid = $row['courseid'];
                $detail->action = $row['action'];
                $detail->message = $row['message'];
                $rows[] = $detail;
            }
            if ($rows) {
                $DB->insert_records('local_sapreport_log_detail', $rows);
            }
        }

        $context = \context_system::instance();
        if ($status === 'success') {
            \local_sapreport\event\report_completed::create_from_result($context, $log->id, $result)->trigger();
        } else if ($status === 'failed' || $status === 'aborted') {
            \local_sapreport\event\report_failed::create_from_result($context, $log->id, $result)->trigger();
        }
    }
}
