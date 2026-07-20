<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync\sync;

use local_sapsync\client\sap_client;
use local_sapsync\client\sap_client_exception;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');

/**
 * Motor de sincronizacion: fetch -> validacion -> guardia de seguridad -> diff -> acciones.
 *
 * Ver CLAUDE.md seccion 5 (Logica de sincronizacion).
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class engine {

    /** @var sap_client */
    protected $client;

    /** @var mapper */
    protected $mapper;

    /** @var cohort_manager */
    protected $cohortmanager;

    /**
     * @param sap_client|null $client
     * @param mapper|null $mapper
     * @param cohort_manager|null $cohortmanager
     */
    public function __construct(?sap_client $client = null, ?mapper $mapper = null, ?cohort_manager $cohortmanager = null) {
        $this->client = $client ?? new sap_client();
        $this->mapper = $mapper ?? new mapper();
        $this->cohortmanager = $cohortmanager ?? new cohort_manager();
    }

    /**
     * Ejecuta una corrida completa de sincronizacion.
     *
     * @param string $trigger manual_web | manual_cli | adhoc_task
     * @param bool $dryrun Si es true, calcula el diff pero no escribe nada.
     * @return result
     */
    public function run(string $trigger, bool $dryrun): result {
        global $DB, $USER;

        $result = new result();
        $result->dryrun = $dryrun;

        $log = new \stdClass();
        $log->timestarted = time();
        $log->runtrigger = $trigger;
        $log->dryrun = $dryrun ? 1 : 0;
        $log->status = 'running';
        $log->usermodified = $USER->id ?? 0;
        $log->id = $DB->insert_record('local_sapsync_log', $log);
        $result->logid = $log->id;

        $lockfactory = \core\lock\lock_config::get_lock_factory('local_sapsync');
        $lock = $lockfactory->get_lock('local_sapsync_run', 5);
        if (!$lock) {
            $this->finish($log, $result, 'aborted', get_string('errorconcurrentrun', 'local_sapsync'));
            return $result;
        }

        try {
            $employees = $this->client->fetch_employees();
        } catch (sap_client_exception $e) {
            $lock->release();
            $this->finish($log, $result, 'failed', get_string('sapclienterror_' . $e->type, 'local_sapsync'));
            return $result;
        }

        try {
            $result->totalfetched = count($employees);

            if (empty($employees)) {
                $this->finish($log, $result, 'aborted', get_string('erroremptypayload', 'local_sapsync'));
                return $result;
            }

            // Guardia de seguridad: proteccion contra respuestas truncadas de SAP.
            $managedcount = (int) $DB->count_records('local_sapsync_emp', ['managedbyplugin' => 1]);
            $threshold = (float) (get_config('local_sapsync', 'safety_threshold') ?: 50);
            if ($managedcount > 0) {
                $minimumexpected = $managedcount * ($threshold / 100);
                if (count($employees) < $minimumexpected) {
                    $message = get_string('errorsafetyguard', 'local_sapsync', [
                        'fetched' => count($employees),
                        'managed' => $managedcount,
                        'threshold' => $threshold,
                    ]);
                    $this->finish($log, $result, 'aborted', $message);
                    return $result;
                }
            }

            $batchsize = max(1, (int) (get_config('local_sapsync', 'batch_size') ?: 200));
            $seenidempleados = [];

            foreach (array_chunk($employees, $batchsize) as $batch) {
                $this->process_batch($batch, $dryrun, $result, $seenidempleados);
            }

            $this->process_missing($seenidempleados, $dryrun, $result, $log->timestarted);

            $status = (count($result->errors) > 0) ? 'success' : 'success';
            $this->finish($log, $result, $status, null);
        } catch (\Throwable $e) {
            $this->finish($log, $result, 'failed', $e->getMessage());
        } finally {
            $lock->release();
        }

        return $result;
    }

    /**
     * Procesa un lote de empleados: valida, calcula diff y aplica (o simula) acciones.
     *
     * @param array $batch
     * @param bool $dryrun
     * @param result $result
     * @param array $seenidempleados Acumulador de idEmpleado ya vistos en esta corrida (por referencia).
     */
    protected function process_batch(array $batch, bool $dryrun, result $result, array &$seenidempleados): void {
        global $DB;

        $transaction = $dryrun ? null : $DB->start_delegated_transaction();

        try {
            foreach ($batch as $raw) {
                if (!is_array($raw)) {
                    $result->errors[] = ['idempleado' => '?', 'reason' => get_string('errorinvalidrecord', 'local_sapsync')];
                    continue;
                }

                $missing = $this->mapper->validate($raw);
                if (!empty($missing)) {
                    $idempleado = (string) ($raw['idEmpleado'] ?? '?');
                    $result->skipped[] = [
                        'idempleado' => $idempleado,
                        'reason' => get_string('errormissingfields', 'local_sapsync', implode(', ', $missing)),
                    ];
                    continue;
                }

                $mapped = $this->mapper->to_user_fields($raw);
                $seenidempleados[$mapped->idempleado] = true;

                try {
                    $this->process_one($mapped, $dryrun, $result);
                } catch (\Throwable $e) {
                    $result->errors[] = ['idempleado' => $mapped->idempleado, 'reason' => $e->getMessage()];
                }
            }

            if ($transaction) {
                $transaction->allow_commit();
            }
        } catch (\Throwable $e) {
            if ($transaction) {
                $transaction->rollback($e);
            }
            $result->errors[] = ['idempleado' => '(lote)', 'reason' => $e->getMessage()];
        }
    }

    /**
     * Aplica el diff a un solo empleado ya mapeado (crear / actualizar / suspender / reactivar + cohortes).
     *
     * @param \stdClass $mapped
     * @param bool $dryrun
     * @param result $result
     */
    protected function process_one(\stdClass $mapped, bool $dryrun, result $result): void {
        global $DB, $CFG;

        $mirror = $DB->get_record('local_sapsync_emp', ['idempleado' => $mapped->idempleado]);

        if (!$mirror) {
            // No gestionado aun: verificar colision de idnumber/username con un usuario no gestionado.
            $colliding = $DB->get_record_select(
                'user',
                "(idnumber = :idnumber OR username = :username) AND deleted = 0 AND mnethostid = :mnethostid",
                ['idnumber' => $mapped->idnumber, 'username' => $mapped->username, 'mnethostid' => $CFG->mnethostid]
            );
            if ($colliding) {
                $result->conflicts[] = [
                    'idempleado' => $mapped->idempleado,
                    'reason' => get_string('errorconflict', 'local_sapsync', $colliding->username),
                ];
                return;
            }

            $userid = 0;
            if (!$dryrun) {
                $userid = $this->create_user($mapped);
            }

            $this->upsert_mirror($mapped, $userid, $dryrun);
            $result->created[] = ['idempleado' => $mapped->idempleado, 'userid' => $userid];

            if (!$dryrun) {
                $this->cohortmanager->sync_member($userid, $mapped->titulopuesto, $mapped->suspended == 0);
            }
            return;
        }

        // Ya gestionado: actualizar campos si cambio la fecha de modificacion en SAP.
        $userid = (int) $mirror->userid;
        $changed = $mirror->sapfechamodificacion !== $mapped->sapfechamodificacion;
        if ($changed && $userid) {
            if (!$dryrun) {
                $this->update_user($userid, $mapped);
            }
            $result->updated[] = ['idempleado' => $mapped->idempleado, 'userid' => $userid];
        }

        // Suspension / reactivacion, independiente de si hubo otros cambios.
        $wassuspendedbyplugin = (int) $mirror->suspendedbyplugin === 1;
        if ($mapped->idestatus !== 1) {
            if ((int) $mirror->suspendedbyplugin !== 1) {
                if (!$dryrun && $userid) {
                    $this->set_suspended($userid, true);
                }
                $result->suspended[] = [
                    'idempleado' => $mapped->idempleado,
                    'userid' => $userid,
                    'reason' => get_string('reasoninactive', 'local_sapsync'),
                ];
            }
        } else if ($wassuspendedbyplugin) {
            if (!$dryrun && $userid) {
                $this->set_suspended($userid, false);
            }
            $result->reactivated[] = ['idempleado' => $mapped->idempleado, 'userid' => $userid];
        }

        $this->upsert_mirror($mapped, $userid, $dryrun, $mirror);

        if (!$dryrun && $userid) {
            $this->cohortmanager->sync_member($userid, $mapped->titulopuesto, $mapped->idestatus === 1);
        }
    }

    /**
     * Suspende o reactiva usuarios que estaban gestionados por el plugin pero ya no vinieron
     * en la respuesta de SAP en esta corrida.
     *
     * @param array $seenidempleados idEmpleado => true, de los vistos en esta corrida.
     * @param bool $dryrun
     * @param result $result
     * @param int $runstarttime
     */
    protected function process_missing(array $seenidempleados, bool $dryrun, result $result, int $runstarttime): void {
        global $DB;

        $suspendmissing = (bool) get_config('local_sapsync', 'suspend_missing');

        $managed = $DB->get_records('local_sapsync_emp', ['managedbyplugin' => 1]);
        foreach ($managed as $mirror) {
            if (isset($seenidempleados[$mirror->idempleado])) {
                continue;
            }

            if (!$suspendmissing) {
                $result->skipped[] = [
                    'idempleado' => $mirror->idempleado,
                    'reason' => get_string('reasonmissingnotsuspended', 'local_sapsync'),
                ];
                continue;
            }

            if ((int) $mirror->suspendedbyplugin === 1) {
                continue; // Ya estaba suspendido, nada que hacer.
            }

            if (!$dryrun && $mirror->userid) {
                $this->set_suspended((int) $mirror->userid, true);
                $DB->set_field('local_sapsync_emp', 'suspendedbyplugin', 1, ['id' => $mirror->id]);
                $DB->set_field('local_sapsync_emp', 'timemodified', time(), ['id' => $mirror->id]);
            }

            $result->suspended[] = [
                'idempleado' => $mirror->idempleado,
                'userid' => (int) $mirror->userid,
                'reason' => get_string('reasonmissing', 'local_sapsync'),
            ];
        }
    }

    /**
     * Crea un usuario de Moodle a partir de un registro mapeado.
     *
     * @param \stdClass $mapped
     * @return int userid
     */
    protected function create_user(\stdClass $mapped): int {
        $user = clone $mapped;
        unset(
            $user->idempleado, $user->titulopuesto, $user->idestatus,
            $user->emailissynthetic, $user->sapfechacreacion, $user->sapfechamodificacion
        );
        $user->password = generate_password(12);

        $userid = user_create_user($user, false, true);

        $profile = new \stdClass();
        $profile->id = $userid;
        $profile->profile_field_sap_puesto = $mapped->profile_field_sap_puesto;
        $profile->profile_field_sap_rfc = $mapped->profile_field_sap_rfc;
        $profile->profile_field_sap_licencia = $mapped->profile_field_sap_licencia;
        profile_save_data($profile);

        set_user_preference('auth_forcepasswordchange', 1, $userid);

        return (int) $userid;
    }

    /**
     * Actualiza un usuario existente con los campos mapeados (sin tocar suspended, ver set_suspended()).
     *
     * @param int $userid
     * @param \stdClass $mapped
     */
    protected function update_user(int $userid, \stdClass $mapped): void {
        $user = clone $mapped;
        unset(
            $user->idempleado, $user->titulopuesto, $user->idestatus, $user->suspended,
            $user->emailissynthetic, $user->sapfechacreacion, $user->sapfechamodificacion,
            $user->auth, $user->confirmed, $user->mnethostid
        );
        $user->id = $userid;
        user_update_user($user, false, true);

        $profile = new \stdClass();
        $profile->id = $userid;
        $profile->profile_field_sap_puesto = $mapped->profile_field_sap_puesto;
        $profile->profile_field_sap_rfc = $mapped->profile_field_sap_rfc;
        $profile->profile_field_sap_licencia = $mapped->profile_field_sap_licencia;
        profile_save_data($profile);
    }

    /**
     * Suspende o reactiva un usuario existente.
     *
     * @param int $userid
     * @param bool $suspend
     */
    protected function set_suspended(int $userid, bool $suspend): void {
        $user = new \stdClass();
        $user->id = $userid;
        $user->suspended = $suspend ? 1 : 0;
        user_update_user($user, false, true);
    }

    /**
     * Inserta o actualiza la fila espejo de un empleado.
     *
     * @param \stdClass $mapped
     * @param int $userid
     * @param bool $dryrun
     * @param \stdClass|null $existing Fila existente, si la hay.
     */
    protected function upsert_mirror(\stdClass $mapped, int $userid, bool $dryrun, ?\stdClass $existing = null): void {
        global $DB;

        if ($dryrun) {
            return;
        }

        $now = time();
        $record = $existing ?? new \stdClass();
        $record->idempleado = $mapped->idempleado;
        if ($userid) {
            $record->userid = $userid;
        }
        $record->nombre = $mapped->firstname;
        $record->apellidopaterno = $mapped->lastname;
        $record->apellidomaterno = '';
        $record->correoelectronico = $mapped->email;
        $record->idestatus = $mapped->idestatus;
        $record->titulopuesto = $mapped->titulopuesto;
        $record->rfc = $mapped->profile_field_sap_rfc;
        $record->numerolicencia = $mapped->profile_field_sap_licencia;
        $record->sapfechacreacion = $mapped->sapfechacreacion;
        $record->sapfechamodificacion = $mapped->sapfechamodificacion;
        $record->managedbyplugin = 1;
        if (!isset($record->suspendedbyplugin)) {
            $record->suspendedbyplugin = ($mapped->idestatus !== 1) ? 1 : 0;
        }
        $record->lastseen = $now;
        $record->timemodified = $now;

        if ($existing) {
            $DB->update_record('local_sapsync_emp', $record);
        } else {
            $record->timecreated = $now;
            $DB->insert_record('local_sapsync_emp', $record);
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
        $DB->update_record('local_sapsync_log', $log);

        if (!$result->dryrun && !empty($result->detail_rows())) {
            $rows = [];
            foreach ($result->detail_rows() as $row) {
                if (!in_array($row['action'], ['skipped', 'conflict', 'error'], true)) {
                    continue;
                }
                $detail = new \stdClass();
                $detail->logid = $log->id;
                $detail->idempleado = $row['idempleado'];
                $detail->action = $row['action'];
                $detail->message = $row['message'];
                $rows[] = $detail;
            }
            if ($rows) {
                $DB->insert_records('local_sapsync_log_detail', $rows);
            }
        }

        $context = \context_system::instance();
        if ($status === 'success') {
            \local_sapsync\event\sync_completed::create_from_result($context, $log->id, $result)->trigger();
        } else if ($status === 'failed' || $status === 'aborted') {
            \local_sapsync\event\sync_failed::create_from_result($context, $log->id, $result)->trigger();
        }
    }
}
