<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\client;

defined('MOODLE_INTERNAL') || die();

/**
 * Excepcion lanzada por sap_report_client cuando el envio a SAP-PI falla.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sap_report_client_exception extends \moodle_exception {

    /** @var string Tipo de fallo: auth | http | network | json | config. */
    public $type;

    /**
     * @param string $type Tipo de fallo (auth|http|network|json|config).
     * @param string $debuginfo Detalle tecnico (nunca debe incluir la API key).
     */
    public function __construct(string $type, string $debuginfo = '') {
        $this->type = $type;
        parent::__construct('sapreporterror_' . $type, 'local_sapreport', '', null, $debuginfo);
    }
}
