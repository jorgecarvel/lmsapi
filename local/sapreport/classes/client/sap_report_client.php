<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\client;

defined('MOODLE_INTERNAL') || die();

/**
 * Cliente HTTP para reportar calificaciones finales de curso a SAP-PI.
 *
 * Contrato de la API de recepcion aun no confirmado con SAP-PI (ver CLAUDE.md seccion 10
 * del proyecto original, misma naturaleza de pendiente). Se asume: POST JSON con un
 * arreglo de registros como body, header de autenticacion configurable (mismo nombre
 * que usa local_sapsync, por defecto "APIKey"), y una respuesta 2xx significa que SAP-PI
 * acepto el lote completo.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sap_report_client {

    /** @var string[] Backoff en segundos entre reintentos. */
    protected const RETRY_DELAYS = [2, 4, 8];

    /** @var string */
    protected $endpointurl;

    /** @var string */
    protected $apikey;

    /** @var string */
    protected $apikeyheader;

    /** @var int */
    protected $timeout;

    /**
     * @param string|null $endpointurl Si es null, se toma de la configuracion del plugin.
     * @param string|null $apikey Si es null, se toma de la configuracion del plugin.
     * @param string|null $apikeyheader Si es null, se toma de la configuracion del plugin.
     * @param int|null $timeout Si es null, se toma de la configuracion del plugin.
     */
    public function __construct(
        ?string $endpointurl = null,
        ?string $apikey = null,
        ?string $apikeyheader = null,
        ?int $timeout = null
    ) {
        $this->endpointurl = $endpointurl ?? (string) get_config('local_sapreport', 'report_endpoint_url');
        $this->apikey = $apikey ?? (string) get_config('local_sapreport', 'report_apikey');
        $this->apikeyheader = $apikeyheader ?? (string) (get_config('local_sapreport', 'report_apikey_header') ?: 'APIKey');
        $this->timeout = $timeout ?? (int) (get_config('local_sapreport', 'report_timeout') ?: 60);
    }

    /**
     * Envia un lote de calificaciones a SAP-PI.
     *
     * Reintenta ante fallas de red o 5xx con backoff exponencial (2s, 4s, 8s).
     * Un 401/403 aborta de inmediato sin reintentar (API Key invalida).
     *
     * @param array $rows Arreglo de registros ya mapeados (ver report\mapper).
     * @return void
     * @throws sap_report_client_exception
     */
    public function send_batch(array $rows): void {
        if (empty($this->endpointurl)) {
            throw new sap_report_client_exception('config', 'report_endpoint_url no configurado');
        }

        $attempts = 0;
        $lastexception = null;

        while ($attempts <= count(self::RETRY_DELAYS)) {
            if ($attempts > 0) {
                $delay = self::RETRY_DELAYS[$attempts - 1];
                $this->sleep($delay);
            }
            $attempts++;

            try {
                $this->do_request($rows);
                return;
            } catch (sap_report_client_exception $e) {
                // Los errores de autenticacion o de configuracion no ameritan reintento.
                if (in_array($e->type, ['auth', 'config'], true)) {
                    throw $e;
                }
                $lastexception = $e;
            }
        }

        throw $lastexception;
    }

    /**
     * Realiza una unica llamada HTTP POST al endpoint de SAP-PI.
     *
     * @param array $rows
     * @return void
     * @throws sap_report_client_exception
     */
    protected function do_request(array $rows): void {
        $curl = new \curl();
        $curl->setopt([
            'CURLOPT_TIMEOUT' => $this->timeout,
            'CURLOPT_CONNECTTIMEOUT' => min(10, $this->timeout),
            'CURLOPT_SSL_VERIFYPEER' => true,
            'CURLOPT_SSL_VERIFYHOST' => 2,
        ]);
        $curl->setHeader([
            $this->apikeyheader . ': ' . $this->apikey,
            'Content-Type: application/json',
        ]);

        $body = json_encode(array_values($rows));
        $curl->post($this->endpointurl, $body);
        $info = $curl->get_info();
        $httpcode = (int) ($info['http_code'] ?? 0);
        $curlerrno = $curl->get_errno();

        if ($curlerrno) {
            throw new sap_report_client_exception('network', 'curl errno ' . $curlerrno . ': ' . $curl->error);
        }

        if ($httpcode === 401 || $httpcode === 403) {
            throw new sap_report_client_exception('auth', 'HTTP ' . $httpcode);
        }

        if ($httpcode >= 500 || $httpcode === 0) {
            throw new sap_report_client_exception('http', 'HTTP ' . $httpcode);
        }

        if ($httpcode >= 400) {
            throw new sap_report_client_exception('http', 'HTTP ' . $httpcode);
        }
    }

    /**
     * Envuelve sleep() para poder sobreescribirlo en pruebas.
     *
     * @param int $seconds
     */
    protected function sleep(int $seconds): void {
        sleep($seconds);
    }
}
