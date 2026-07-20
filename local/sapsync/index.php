<?php
// This file is part of Moodle - http://moodle.org/

/**
 * UI de administracion: ejecutar sincronizacion (dry-run / real), historial y CSV.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once(__DIR__ . '/classes/sync/engine.php');

use local_sapsync\sync\engine;
use local_sapsync\task\sync_adhoc;

$action = optional_param('action', '', PARAM_ALPHA);
$logid = optional_param('logid', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

admin_externalpage_setup('local_sapsync_run');
$context = context_system::instance();
require_capability('local/sapsync:run', $context);

$pageurl = new moodle_url('/local/sapsync/index.php');

// --- Descarga de CSV de una corrida especifica. ---
if ($action === 'csv' && $logid) {
    require_sesskey();
    $log = $DB->get_record('local_sapsync_log', ['id' => $logid], '*', MUST_EXIST);
    $details = $DB->get_records('local_sapsync_log_detail', ['logid' => $logid], 'id ASC');

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=sapsync_log_' . $logid . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['idempleado', 'accion', 'mensaje']);
    foreach ($details as $detail) {
        fputcsv($out, [$detail->idempleado, $detail->action, $detail->message]);
    }
    fclose($out);
    exit;
}

// --- Vista previa (dry-run): se ejecuta de forma sincrona porque no escribe nada. ---
if ($action === 'dryrun' && confirm_sesskey()) {
    core_php_time_limit::raise(600);
    raise_memory_limit(MEMORY_EXTRA);
    $engine = new engine();
    $lastresult = $engine->run('manual_web', true);
    redirect($pageurl, get_string('dryrundone', 'local_sapsync'), null, \core\output\notification::NOTIFY_SUCCESS);
}

// --- Sincronizar ahora: se encola como tarea adhoc para que corra por cron. ---
if ($action === 'sync' && $confirm && confirm_sesskey()) {
    sync_adhoc::queue('manual_web', false);
    redirect($pageurl, get_string('syncqueued', 'local_sapsync'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('runsync', 'local_sapsync'));

if ($action === 'sync' && !$confirm) {
    echo $OUTPUT->confirm(
        get_string('confirmsync', 'local_sapsync'),
        new moodle_url($pageurl, ['action' => 'sync', 'confirm' => 1, 'sesskey' => sesskey()]),
        $pageurl
    );
    echo $OUTPUT->footer();
    exit;
}

echo html_writer::start_div('local-sapsync-actions', ['style' => 'margin-bottom: 1.5em; display:flex; gap: 0.5em;']);
echo $OUTPUT->single_button(
    new moodle_url($pageurl, ['action' => 'dryrun', 'sesskey' => sesskey()]),
    get_string('dryrunbutton', 'local_sapsync'),
    'post',
    ['type' => \single_button::BUTTON_SECONDARY]
);
echo $OUTPUT->single_button(
    new moodle_url($pageurl, ['action' => 'sync']),
    get_string('syncbutton', 'local_sapsync'),
    'get',
    ['type' => \single_button::BUTTON_PRIMARY]
);
echo html_writer::end_div();

// --- Historial de corridas. ---
echo $OUTPUT->heading(get_string('history', 'local_sapsync'), 3);

$logs = $DB->get_records('local_sapsync_log', null, 'timestarted DESC', '*', 0, 20);

if (!$logs) {
    echo $OUTPUT->notification(get_string('nohistory', 'local_sapsync'), 'info');
} else {
    $table = new html_table();
    $table->head = [
        get_string('history_started', 'local_sapsync'),
        get_string('history_trigger', 'local_sapsync'),
        get_string('history_mode', 'local_sapsync'),
        get_string('history_status', 'local_sapsync'),
        get_string('history_created', 'local_sapsync'),
        get_string('history_updated', 'local_sapsync'),
        get_string('history_suspended', 'local_sapsync'),
        get_string('history_reactivated', 'local_sapsync'),
        get_string('history_errors', 'local_sapsync'),
        get_string('history_csv', 'local_sapsync'),
    ];

    foreach ($logs as $log) {
        $csvurl = new moodle_url($pageurl, ['action' => 'csv', 'logid' => $log->id, 'sesskey' => sesskey()]);
        $table->data[] = [
            userdate($log->timestarted, get_string('strftimedatetimeshort', 'core_langconfig')),
            get_string('trigger_' . $log->runtrigger, 'local_sapsync'),
            $log->dryrun ? get_string('mode_dryrun', 'local_sapsync') : get_string('mode_real', 'local_sapsync'),
            get_string('status_' . $log->status, 'local_sapsync'),
            $log->totalcreated,
            $log->totalupdated,
            $log->totalsuspended,
            $log->totalreactivated,
            $log->totalerrors + $log->totalconflicts,
            html_writer::link($csvurl, get_string('download', 'core')),
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
