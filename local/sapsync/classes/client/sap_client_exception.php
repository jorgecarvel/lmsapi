<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync\client;

defined('MOODLE_INTERNAL') || die();

/**
 * Excepcion lanzada por sap_client cuando la llamada a SAP-PI falla.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sap_client_exception extends \moodle_exception {

    /** @var string Tipo de fallo: auth | http | network | json | payload. */
    public $type;

    /**
     * @param string $type Tipo de fallo (auth|http|network|json|payload).
     * @param string $debuginfo Detalle tecnico (nunca debe incluir la API key).
     */
    public function __construct(string $type, string $debuginfo = '') {
        $this->type = $type;
        parent::__construct('sapclienterror_' . $type, 'local_sapsync', '', null, $debuginfo);
    }
}
