<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\report;

defined('MOODLE_INTERNAL') || die();

/**
 * Cola de finalizaciones de curso (local_sapreport_completion).
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class completion_queue_repository implements queue_repository {

    /** @var mapper */
    protected $mapper;

    /**
     * @param mapper|null $mapper
     */
    public function __construct(?mapper $mapper = null) {
        $this->mapper = $mapper ?? new mapper();
    }

    public function fetch_pending(int $maxattempts): array {
        global $DB;

        return $DB->get_records_select(
            'local_sapreport_completion',
            "status IN ('pending', 'error') AND attempts < :maxattempts",
            ['maxattempts' => $maxattempts],
            'id ASC'
        );
    }

    public function to_payload(\stdClass $row): array {
        return $this->mapper->to_completion_payload($row);
    }

    public function mark_sent(\stdClass $row): void {
        global $DB;

        $DB->update_record('local_sapreport_completion', (object) [
            'id' => $row->id,
            'status' => 'sent',
            'lastsenttimecompleted' => $row->timecompleted,
            'lasterror' => null,
            'timemodified' => time(),
        ]);
    }

    public function mark_error(\stdClass $row, string $message): void {
        global $DB;

        $DB->update_record('local_sapreport_completion', (object) [
            'id' => $row->id,
            'status' => 'error',
            'attempts' => (int) $row->attempts + 1,
            'lasterror' => $message,
            'timemodified' => time(),
        ]);
    }
}
