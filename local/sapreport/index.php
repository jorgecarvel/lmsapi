<?php
// This file is part of Moodle - http://moodle.org/

/**
 * UI de administracion: enviar calificaciones/finalizaciones (dry-run / real), historial y CSV.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once(__DIR__ . '/classes/report/engine.php');

use local_sapreport\report\engine;
use local_sapreport\report\queue_factory;
use local_sapreport\task\send_adhoc;

$action = optional_param('action', '', PARAM_ALPHA);
$queuetype = optional_param('queue', '', PARAM_ALPHA);
$logid = optional_param('logid', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

admin_externalpage_setup('local_sapreport_run');
$context = context_system::instance();
require_capability('local/sapreport:run', $context);

$pageurl = new moodle_url('/local/sapreport/index.php');

if ($queuetype !== '' && !in_array($queuetype, queue_factory::QUEUE_TYPES, true)) {
    throw new moodle_exception('invalidparameter', 'debug', '', null, 'queue');
}

// --- Descarga de CSV de una corrida especifica. ---
if ($action === 'csv' && $logid) {
    require_sesskey();
    $log = $DB->get_record('local_sapreport_log', ['id' => $logid], '*', MUST_EXIST);
    $details = $DB->get_records('local_sapreport_log_detail', ['logid' => $logid], 'id ASC');

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=sapreport_log_' . $logid . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['idempleado', 'courseid', 'accion', 'mensaje']);
    foreach ($details as $detail) {
        fputcsv($out, [$detail->idempleado, $detail->courseid, $detail->action, $detail->message]);
    }
    fclose($out);
    exit;
}

// --- Vista previa (dry-run): se ejecuta de forma sincrona porque no escribe nada. ---
if ($action === 'dryrun' && $queuetype !== '' && confirm_sesskey()) {
    core_php_time_limit::raise(600);
    raise_memory_limit(MEMORY_EXTRA);
    $engine = new engine($queuetype, queue_factory::repository($queuetype), queue_factory::client($queuetype));
    $lastresult = $engine->run('manual_web', true);
    redirect($pageurl, get_string('dryrundone', 'local_sapreport'), null, \core\output\notification::NOTIFY_SUCCESS);
}

// --- Enviar ahora: se encola como tarea adhoc para que corra por cron. ---
if ($action === 'send' && $queuetype !== '' && $confirm && confirm_sesskey()) {
    send_adhoc::queue($queuetype, 'manual_web', false);
    redirect($pageurl, get_string('sendqueued', 'local_sapreport'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('runreport', 'local_sapreport'));

if ($action === 'send' && $queuetype !== '' && !$confirm) {
    echo $OUTPUT->confirm(
        get_string('confirmsend', 'local_sapreport', get_string('queuetype_' . $queuetype, 'local_sapreport')),
        new moodle_url($pageurl, ['action' => 'send', 'queue' => $queuetype, 'confirm' => 1, 'sesskey' => sesskey()]),
        $pageurl
    );
    echo $OUTPUT->footer();
    exit;
}

foreach (queue_factory::QUEUE_TYPES as $type) {
    echo $OUTPUT->heading(get_string('queuetype_' . $type, 'local_sapreport'), 3);
    echo html_writer::start_div('local-sapreport-actions', ['style' => 'margin-bottom: 1.5em; display:flex; gap: 0.5em;']);
    echo $OUTPUT->single_button(
        new moodle_url($pageurl, ['action' => 'dryrun', 'queue' => $type, 'sesskey' => sesskey()]),
        get_string('dryrunbutton', 'local_sapreport'),
        'post',
        ['type' => \single_button::BUTTON_SECONDARY]
    );
    echo $OUTPUT->single_button(
        new moodle_url($pageurl, ['action' => 'send', 'queue' => $type]),
        get_string('sendbutton', 'local_sapreport'),
        'get',
        ['type' => \single_button::BUTTON_PRIMARY]
    );
    echo html_writer::end_div();
}

// --- Historial de corridas (ambas colas). ---
echo $OUTPUT->heading(get_string('history', 'local_sapreport'), 3);

$logs = $DB->get_records('local_sapreport_log', null, 'timestarted DESC', '*', 0, 20);

if (!$logs) {
    echo $OUTPUT->notification(get_string('nohistory', 'local_sapreport'), 'info');
} else {
    $table = new html_table();
    $table->head = [
        get_string('history_started', 'local_sapreport'),
        get_string('history_queuetype', 'local_sapreport'),
        get_string('history_trigger', 'local_sapreport'),
        get_string('history_mode', 'local_sapreport'),
        get_string('history_status', 'local_sapreport'),
        get_string('history_pending', 'local_sapreport'),
        get_string('history_sent', 'local_sapreport'),
        get_string('history_skipped', 'local_sapreport'),
        get_string('history_errors', 'local_sapreport'),
        get_string('history_csv', 'local_sapreport'),
    ];

    foreach ($logs as $log) {
        $csvurl = new moodle_url($pageurl, ['action' => 'csv', 'logid' => $log->id, 'sesskey' => sesskey()]);
        $table->data[] = [
            userdate($log->timestarted, get_string('strftimedatetimeshort', 'core_langconfig')),
            get_string('queuetype_' . $log->queuetype, 'local_sapreport'),
            get_string('trigger_' . $log->runtrigger, 'local_sapreport'),
            $log->dryrun ? get_string('mode_dryrun', 'local_sapreport') : get_string('mode_real', 'local_sapreport'),
            get_string('status_' . $log->status, 'local_sapreport'),
            $log->totalpending,
            $log->totalsent,
            $log->totalskipped,
            $log->totalerrors,
            html_writer::link($csvurl, get_string('download', 'core')),
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
