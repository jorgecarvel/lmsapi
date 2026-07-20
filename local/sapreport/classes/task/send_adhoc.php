<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\task;

use local_sapreport\report\engine;
use local_sapreport\report\queue_factory;

defined('MOODLE_INTERNAL') || die();

/**
 * Tarea adhoc que ejecuta una corrida de envio (calificaciones o finalizaciones) en
 * background (via cron).
 *
 * Se usa tanto para la ejecucion manual desde la UI como desde el CLI, de forma que
 * la corrida no dependa del timeout de PHP en web (mismo patron que local_sapsync).
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_adhoc extends \core\task\adhoc_task {

    public function execute() {
        $data = $this->get_custom_data();
        $trigger = $data->trigger ?? 'adhoc_task';
        $dryrun = !empty($data->dryrun);
        $queuetype = $data->queuetype ?? 'grade';

        $engine = new engine($queuetype, queue_factory::repository($queuetype), queue_factory::client($queuetype));
        $result = $engine->run($trigger, $dryrun);

        if ($result->status === 'failed') {
            mtrace('local_sapreport (' . $queuetype . '): corrida #' . $result->logid . ' fallo: ' . $result->errormessage);
        } else {
            mtrace('local_sapreport (' . $queuetype . '): corrida #' . $result->logid . ' ' . $result->status .
                ' (enviados=' . count($result->sent) .
                ', omitidos=' . count($result->skipped) .
                ', errores=' . count($result->errors) . ')');
        }
    }

    /**
     * Encola una corrida de envio para que el cron la ejecute en background.
     *
     * @param string $queuetype grade | completion
     * @param string $trigger manual_web | manual_cli
     * @param bool $dryrun
     * @return void
     */
    public static function queue(string $queuetype, string $trigger, bool $dryrun): void {
        $task = new self();
        $task->set_custom_data((object) ['queuetype' => $queuetype, 'trigger' => $trigger, 'dryrun' => $dryrun]);
        $task->set_component('local_sapreport');
        \core\task\manager::queue_adhoc_task($task);
    }
}
