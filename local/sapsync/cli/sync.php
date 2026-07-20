<?php
// This file is part of Moodle - http://moodle.org/

/**
 * CLI: ejecuta una corrida de sincronizacion SAP-PI -> Moodle.
 *
 * Uso:
 *   php local/sapsync/cli/sync.php [--dry-run] [--verbose]
 *   php local/sapsync/cli/sync.php --help
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/local/sapsync/classes/sync/engine.php');

[$options, $unrecognized] = cli_get_params(
    [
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
    echo "local_sapsync - Sincronizacion de empleados SAP-PI -> Moodle\n\n" .
        "Uso:\n" .
        "  php local/sapsync/cli/sync.php [--dry-run] [--verbose]\n\n" .
        "Opciones:\n" .
        "  --dry-run     Calcula el diff pero no escribe nada (vista previa).\n" .
        "  --verbose,-v  Imprime el detalle de cada accion, no solo el resumen.\n" .
        "  --help,-h     Muestra esta ayuda.\n";
    exit(0);
}

$dryrun = (bool) $options['dry-run'];
$verbose = (bool) $options['verbose'];

cli_heading('local_sapsync: ' . ($dryrun ? 'dry-run' : 'sincronizacion real'));

$engine = new \local_sapsync\sync\engine();
$result = $engine->run('manual_cli', $dryrun);

$totals = $result->totals();
foreach ($totals as $key => $value) {
    cli_writeln(str_pad($key . ':', 22) . $value);
}

if ($result->errormessage) {
    cli_writeln('');
    cli_writeln('Mensaje: ' . $result->errormessage);
}

if ($verbose) {
    cli_writeln('');
    cli_heading('Detalle');
    foreach ($result->detail_rows() as $row) {
        cli_writeln(sprintf('[%s] %s %s', $row['action'], $row['idempleado'], $row['message']));
    }
}

cli_writeln('');
cli_writeln('Estado final: ' . $result->status);

if ($result->status === 'failed' || $result->status === 'aborted') {
    exit(1);
}
exit(0);
