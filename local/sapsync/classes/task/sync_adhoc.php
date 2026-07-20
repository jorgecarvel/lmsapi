<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync\task;

defined('MOODLE_INTERNAL') || die();

/**
 * Tarea adhoc que ejecuta una corrida de sincronizacion en background (via cron).
 *
 * Se usa tanto para la ejecucion manual desde la UI como desde el CLI, de forma que
 * la corrida no dependa del timeout de PHP en web (ver CLAUDE.md 5.3).
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_adhoc extends \core\task\adhoc_task {

    public function execute() {
        $data = $this->get_custom_data();
        $trigger = $data->trigger ?? 'adhoc_task';
        $dryrun = !empty($data->dryrun);

        $engine = new \local_sapsync\sync\engine();
        $result = $engine->run($trigger, $dryrun);

        if ($result->status === 'failed') {
            mtrace('local_sapsync: corrida #' . $result->logid . ' fallo: ' . $result->errormessage);
        } else {
            mtrace('local_sapsync: corrida #' . $result->logid . ' ' . $result->status .
                ' (creados=' . count($result->created) .
                ', actualizados=' . count($result->updated) .
                ', suspendidos=' . count($result->suspended) .
                ', reactivados=' . count($result->reactivated) .
                ', errores=' . count($result->errors) . ')');
        }
    }

    /**
     * Encola una corrida de sincronizacion para que el cron la ejecute en background.
     *
     * @param string $trigger manual_web | manual_cli
     * @param bool $dryrun
     * @return void
     */
    public static function queue(string $trigger, bool $dryrun): void {
        $task = new self();
        $task->set_custom_data((object) ['trigger' => $trigger, 'dryrun' => $dryrun]);
        $task->set_component('local_sapsync');
        \core\task\manager::queue_adhoc_task($task);
    }
}
