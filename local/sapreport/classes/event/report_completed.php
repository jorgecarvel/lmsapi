<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Evento: una corrida de envio (calificaciones o finalizaciones) Moodle -> SAP-PI termino exitosamente.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_completed extends \core\event\base {

    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_sapreport_log';
    }

    public static function get_name() {
        return get_string('event_report_completed', 'local_sapreport');
    }

    public function get_description() {
        $totals = $this->other['totals'] ?? [];
        return "La corrida de reporte #{$this->objectid} termino exitosamente " .
            "(enviados: " . ($totals['totalsent'] ?? 0) .
            ", omitidos: " . ($totals['totalskipped'] ?? 0) .
            ", errores: " . ($totals['totalerrors'] ?? 0) . ").";
    }

    public function get_url() {
        return new \moodle_url('/local/sapreport/index.php', ['logid' => $this->objectid]);
    }

    /**
     * Crea el evento a partir del resultado de una corrida.
     *
     * @param \context $context
     * @param int $logid
     * @param \local_sapreport\report\result $result
     * @return self
     */
    public static function create_from_result(\context $context, int $logid, \local_sapreport\report\result $result): self {
        return self::create([
            'context' => $context,
            'objectid' => $logid,
            'other' => ['totals' => $result->totals(), 'dryrun' => $result->dryrun],
        ]);
    }
}
