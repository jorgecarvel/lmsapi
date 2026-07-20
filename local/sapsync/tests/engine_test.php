<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync;

use local_sapsync\client\sap_client;
use local_sapsync\client\sap_client_exception;
use local_sapsync\sync\engine;

defined('MOODLE_INTERNAL') || die();

/**
 * Test double que devuelve una lista de empleados fija (o lanza una excepcion), sin red.
 */
final class stub_sap_client extends sap_client {

    /** @var array */
    protected $employees;

    /** @var sap_client_exception|null */
    protected $exceptiontothrow;

    public function __construct(array $employees = [], ?sap_client_exception $exceptiontothrow = null) {
        $this->employees = $employees;
        $this->exceptiontothrow = $exceptiontothrow;
    }

    public function fetch_employees(): array {
        if ($this->exceptiontothrow) {
            throw $this->exceptiontothrow;
        }
        return $this->employees;
    }
}

/**
 * Pruebas del motor de sincronizacion: diff, dry-run, guardia de seguridad.
 *
 * Ver CLAUDE.md seccion 9.1 y 9.3.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_sapsync\sync\engine
 */
final class engine_test extends \advanced_testcase {

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        set_config('email_domain', 'empresa.test', 'local_sapsync');
        set_config('auth_method', 'manual', 'local_sapsync');
        set_config('batch_size', 200, 'local_sapsync');
        set_config('safety_threshold', 50, 'local_sapsync');
        set_config('suspend_missing', 1, 'local_sapsync');
        set_config('default_cohort', 'Empleados SAP', 'local_sapsync');
    }

    protected function employee(array $overrides = []): array {
        return array_merge([
            'idEmpleado' => '1000',
            'nombre' => 'ANGEL',
            'apellidoPaterno' => 'PEREZ',
            'apellidoMaterno' => 'PEREZ',
            'correoElectronico' => '',
            'idEstatus' => 1,
            'tituloPuesto' => 'Ayudante de Carga Trasera',
            'fechaHoraCreacion' => '2025-12-05T17:19:23.06',
            'fechaHoraUltimaModificacion' => '2026-04-24T13:31:48.147',
            'rfc' => null,
            'numeroLicencia' => null,
        ], $overrides);
    }

    protected function run_with(array $employees, bool $dryrun = false): \local_sapsync\sync\result {
        global $DB;
        $engine = new engine(new stub_sap_client($employees));
        $result = $engine->run('manual_cli', $dryrun);
        $this->assertSame('success', $result->status, (string) $result->errormessage);
        return $result;
    }

    public function test_creates_new_users_for_unknown_employees(): void {
        global $DB;

        $result = $this->run_with([$this->employee()]);

        $this->assertCount(1, $result->created);
        $this->assertTrue($DB->record_exists('user', ['idnumber' => '1000', 'deleted' => 0]));
        $this->assertTrue($DB->record_exists('local_sapsync_emp', ['idempleado' => '1000']));
    }

    public function test_second_run_with_unchanged_data_is_idempotent(): void {
        $employee = $this->employee();

        $this->run_with([$employee]);
        $second = $this->run_with([$employee]);

        $this->assertCount(0, $second->created);
        $this->assertCount(0, $second->updated);
        $this->assertCount(0, $second->suspended);
        $this->assertCount(0, $second->reactivated);
    }

    public function test_status_change_to_inactive_suspends_the_user(): void {
        global $DB;

        $this->run_with([$this->employee(['idEstatus' => 1])]);
        $result = $this->run_with([$this->employee([
            'idEstatus' => 0,
            'fechaHoraUltimaModificacion' => '2026-05-01T00:00:00.0',
        ])]);

        $this->assertCount(1, $result->suspended);
        $user = $DB->get_record('user', ['idnumber' => '1000']);
        $this->assertEquals(1, $user->suspended);
    }

    public function test_reactivation_when_status_returns_to_active(): void {
        global $DB;

        $this->run_with([$this->employee(['idEstatus' => 1])]);
        $this->run_with([$this->employee([
            'idEstatus' => 0,
            'fechaHoraUltimaModificacion' => '2026-05-01T00:00:00.0',
        ])]);
        $result = $this->run_with([$this->employee([
            'idEstatus' => 1,
            'fechaHoraUltimaModificacion' => '2026-05-02T00:00:00.0',
        ])]);

        $this->assertCount(1, $result->reactivated);
        $user = $DB->get_record('user', ['idnumber' => '1000']);
        $this->assertEquals(0, $user->suspended);
    }

    public function test_employee_missing_from_response_is_suspended(): void {
        global $DB;

        $this->run_with([
            $this->employee(['idEmpleado' => '1000']),
            $this->employee(['idEmpleado' => '1001']),
            $this->employee(['idEmpleado' => '1002']),
        ]);

        // idEmpleado 1001 ya no viene en la respuesta -> el umbral de seguridad (50%) sigue
        // cumpliendose (2 de 3), asi que debe suspenderse por ausencia.
        $result = $this->run_with([
            $this->employee(['idEmpleado' => '1000']),
            $this->employee(['idEmpleado' => '1002']),
        ]);

        $suspendedids = array_column($result->suspended, 'idempleado');
        $this->assertContains('1001', $suspendedids);

        $user = $DB->get_record('user', ['idnumber' => '1001']);
        $this->assertEquals(1, $user->suspended);
    }

    public function test_safety_guard_aborts_without_suspending_anyone(): void {
        global $DB;

        $employees = [];
        for ($i = 0; $i < 10; $i++) {
            $employees[] = $this->employee(['idEmpleado' => (string) (2000 + $i)]);
        }
        $this->run_with($employees);

        // Solo devuelve 2 de 10 (20%), por debajo del umbral del 50%.
        $engine = new engine(new stub_sap_client([$this->employee(['idEmpleado' => '2000'])]));
        $result = $engine->run('manual_cli', false);

        $this->assertSame('aborted', $result->status);
        $this->assertCount(0, $result->suspended);

        foreach ($employees as $employee) {
            $user = $DB->get_record('user', ['idnumber' => $employee['idEmpleado']]);
            $this->assertEquals(0, $user->suspended);
        }
    }

    public function test_dry_run_does_not_write_any_changes(): void {
        global $DB;

        $result = $this->run_with([$this->employee()], true);

        $this->assertCount(1, $result->created);
        $this->assertFalse($DB->record_exists('user', ['idnumber' => '1000']));
        $this->assertFalse($DB->record_exists('local_sapsync_emp', ['idempleado' => '1000']));
    }

    public function test_invalid_record_is_skipped_and_run_still_succeeds(): void {
        $result = $this->run_with([
            $this->employee(['idEmpleado' => '1000']),
            $this->employee(['idEmpleado' => '1001', 'nombre' => '']),
        ]);

        $this->assertCount(1, $result->created);
        $this->assertCount(1, $result->skipped);
    }

    public function test_sap_error_marks_the_run_as_failed(): void {
        $engine = new engine(new stub_sap_client([], new sap_client_exception('network', 'timeout')));
        $result = $engine->run('manual_cli', false);

        $this->assertSame('failed', $result->status);
    }
}
