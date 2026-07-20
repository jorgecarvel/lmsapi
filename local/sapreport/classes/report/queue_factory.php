<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\report;

use local_sapreport\client\sap_report_client;

defined('MOODLE_INTERNAL') || die();

/**
 * Arma el repository y el cliente HTTP correctos para cada tipo de cola.
 *
 * Punto unico usado por la UI, el CLI y la tarea adhoc para no duplicar el mapeo
 * queuetype -> (repository, endpoint) en cada uno.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class queue_factory {

    /** @var string[] Tipos de cola soportados. */
    public const QUEUE_TYPES = ['grade', 'completion'];

    /**
     * @param string $queuetype grade | completion
     * @return queue_repository
     */
    public static function repository(string $queuetype): queue_repository {
        if ($queuetype === 'completion') {
            return new completion_queue_repository();
        }
        return new grade_queue_repository();
    }

    /**
     * Cliente HTTP configurado con el endpoint de esta cola (mismo API Key/header/timeout,
     * URL propia por cola: ver settings report_endpoint_url / completion_endpoint_url).
     *
     * @param string $queuetype grade | completion
     * @return sap_report_client
     */
    public static function client(string $queuetype): sap_report_client {
        if ($queuetype === 'completion') {
            return new sap_report_client((string) get_config('local_sapreport', 'completion_endpoint_url'));
        }
        return new sap_report_client();
    }
}
