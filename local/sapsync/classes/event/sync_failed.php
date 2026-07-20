<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Evento: una corrida de sincronizacion SAP-PI -> Moodle fallo o se aborto.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_failed extends \core\event\base {

    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_sapsync_log';
    }

    public static function get_name() {
        return get_string('event_sync_failed', 'local_sapsync');
    }

    public function get_description() {
        $reason = $this->other['errormessage'] ?? '';
        return "La corrida de sincronizacion SAP-PI #{$this->objectid} fallo o se aborto: {$reason}";
    }

    public function get_url() {
        return new \moodle_url('/local/sapsync/index.php', ['logid' => $this->objectid]);
    }

    /**
     * Crea el evento a partir del resultado de una corrida fallida/abortada.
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
            'other' => [
                'totals' => $result->totals(),
                'dryrun' => $result->dryrun,
                'errormessage' => (string) $result->errormessage,
            ],
        ]);
    }
}
