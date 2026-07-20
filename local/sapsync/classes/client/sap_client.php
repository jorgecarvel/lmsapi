<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync\client;

defined('MOODLE_INTERNAL') || die();

/**
 * Cliente HTTP para el API REST de empleados de SAP-PI.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sap_client {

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
        $this->endpointurl = $endpointurl ?? (string) get_config('local_sapsync', 'endpoint_url');
        $this->apikey = $apikey ?? (string) get_config('local_sapsync', 'apikey');
        $this->apikeyheader = $apikeyheader ?? (string) (get_config('local_sapsync', 'apikey_header') ?: 'APIKey');
        $this->timeout = $timeout ?? (int) (get_config('local_sapsync', 'timeout') ?: 60);
    }

    /**
     * Obtiene el catalogo de empleados desde SAP-PI.
     *
     * Reintenta ante fallas de red o 5xx con backoff exponencial (2s, 4s, 8s).
     * Un 401/403 aborta de inmediato sin reintentar (API Key invalida).
     *
     * @return array Arreglo de empleados tal cual lo entrega SAP-PI.
     * @throws sap_client_exception
     */
    public function fetch_employees(): array {
        if (empty($this->endpointurl)) {
            throw new sap_client_exception('config', 'endpoint_url no configurado');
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
                return $this->do_request();
            } catch (sap_client_exception $e) {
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
     * Realiza una unica llamada HTTP GET al endpoint de SAP-PI.
     *
     * @return array
     * @throws sap_client_exception
     */
    protected function do_request(): array {
        $curl = new \curl();
        $curl->setopt([
            'CURLOPT_TIMEOUT' => $this->timeout,
            'CURLOPT_CONNECTTIMEOUT' => min(10, $this->timeout),
            'CURLOPT_SSL_VERIFYPEER' => true,
            'CURLOPT_SSL_VERIFYHOST' => 2,
        ]);
        $curl->setHeader([$this->apikeyheader . ': ' . $this->apikey]);

        $rawresponse = $curl->get($this->endpointurl);
        $info = $curl->get_info();
        $httpcode = (int) ($info['http_code'] ?? 0);
        $curlerrno = $curl->get_errno();

        if ($curlerrno) {
            throw new sap_client_exception('network', 'curl errno ' . $curlerrno . ': ' . $curl->error);
        }

        if ($httpcode === 401 || $httpcode === 403) {
            throw new sap_client_exception('auth', 'HTTP ' . $httpcode);
        }

        if ($httpcode >= 500 || $httpcode === 0) {
            throw new sap_client_exception('http', 'HTTP ' . $httpcode);
        }

        if ($httpcode >= 400) {
            throw new sap_client_exception('http', 'HTTP ' . $httpcode);
        }

        $decoded = json_decode($rawresponse, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw new sap_client_exception('json', 'JSON invalido: ' . json_last_error_msg());
        }

        return $decoded;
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
