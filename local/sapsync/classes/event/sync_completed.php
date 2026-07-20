<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Evento: una corrida de sincronizacion SAP-PI -> Moodle termino exitosamente.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_completed extends \core\event\base {

    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_sapsync_log';
    }

    public static function get_name() {
        return get_string('event_sync_completed', 'local_sapsync');
    }

    public function get_description() {
        $totals = $this->other['totals'] ?? [];
        return "La corrida de sincronizacion SAP-PI #{$this->objectid} termino exitosamente " .
            "(creados: " . ($totals['totalcreated'] ?? 0) .
            ", actualizados: " . ($totals['totalupdated'] ?? 0) .
            ", suspendidos: " . ($totals['totalsuspended'] ?? 0) .
            ", reactivados: " . ($totals['totalreactivated'] ?? 0) .
            ", errores: " . ($totals['totalerrors'] ?? 0) . ").";
    }

    public function get_url() {
        return new \moodle_url('/local/sapsync/index.php', ['logid' => $this->objectid]);
    }

    /**
     * Crea el evento a partir del resultado de una corrida.
     *
     * @param \context $context
     * @param int $logid
     * @param \local_sapsync\sync\result $result
     * @return self
     */
    public static function create_from_result(\context $context, int $logid, \local_sapsync\sync\result $result): self {
        return self::create([
            'context' => $context,
            'objectid' => $logid,
            'other' => ['totals' => $result->totals(), 'dryrun' => $result->dryrun],
        ]);
    }
}
