<?php
// This file is part of Moodle - http://moodle.org/

/**
 * CLI: ejecuta una corrida de envio Moodle -> SAP-PI (calificaciones y/o finalizaciones).
 *
 * Uso:
 *   php local/sapreport/cli/send.php [--queue=grade|completion] [--dry-run] [--verbose]
 *   php local/sapreport/cli/send.php --help
 *
 * Sin --queue se ejecutan ambas colas, una tras otra, cada una con su propio log.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/local/sapreport/classes/report/engine.php');

use local_sapreport\report\engine;
use local_sapreport\report\queue_factory;

[$options, $unrecognized] = cli_get_params(
    [
        'queue' => '',
        'dry-run' => false,
        'verbose' => false,
        'help' => false,
    ],
    [
        'h' => 'help',
        'v' => 'verbose',
    ]
);

if ($unrecognized) {
    $unrecognized = implode("\n  ", $unrecognized);
    cli_error(get_string('cliunknowoption', 'core_admin', $unrecognized));
}

if ($options['help']) {
    echo "local_sapreport - Reporte de calificaciones y finalizaciones de curso Moodle -> SAP-PI\n\n" .
        "Uso:\n" .
        "  php local/sapreport/cli/send.php [--queue=grade|completion] [--dry-run] [--verbose]\n\n" .
        "Opciones:\n" .
        "  --queue       Cola a procesar (grade|completion). Si se omite, se procesan ambas.\n" .
        "  --dry-run     Arma los lotes pero no envia ni escribe nada (vista previa).\n" .
        "  --verbose,-v  Imprime el detalle de cada registro, no solo el resumen.\n" .
        "  --help,-h     Muestra esta ayuda.\n";
    exit(0);
}

$queuefilter = trim((string) $options['queue']);
if ($queuefilter !== '' && !in_array($queuefilter, queue_factory::QUEUE_TYPES, true)) {
    cli_error('--queue debe ser una de: ' . implode(', ', queue_factory::QUEUE_TYPES));
}
$queuetypes = $queuefilter !== '' ? [$queuefilter] : queue_factory::QUEUE_TYPES;

$dryrun = (bool) $options['dry-run'];
$verbose = (bool) $options['verbose'];

$exitcode = 0;

foreach ($queuetypes as $queuetype) {
    cli_heading('local_sapreport (' . $queuetype . '): ' . ($dryrun ? 'dry-run' : 'envio real'));

    $engine = new engine($queuetype, queue_factory::repository($queuetype), queue_factory::client($queuetype));
    $result = $engine->run('manual_cli', $dryrun);

    $totals = $result->totals();
    foreach ($totals as $key => $value) {
        cli_writeln(str_pad($key . ':', 18) . $value);
    }

    if ($result->errormessage) {
        cli_writeln('');
        cli_writeln('Mensaje: ' . $result->errormessage);
    }

    if ($verbose) {
        cli_writeln('');
        cli_heading('Detalle');
        foreach ($result->detail_rows() as $row) {
            cli_writeln(sprintf('[%s] %s curso=%d %s', $row['action'], $row['idempleado'], $row['courseid'], $row['message']));
        }
    }

    cli_writeln('');
    cli_writeln('Estado final: ' . $result->status);
    cli_writeln('');

    if ($result->status === 'failed' || $result->status === 'aborted') {
        $exitcode = 1;
    }
}

exit($exitcode);
