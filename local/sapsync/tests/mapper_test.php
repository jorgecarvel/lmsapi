<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync;

use local_sapsync\sync\mapper;

defined('MOODLE_INTERNAL') || die();

/**
 * Pruebas unitarias del mapper (normalizacion de nombres, correo vacio, estatus).
 *
 * Ver CLAUDE.md seccion 9.1.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_sapsync\sync\mapper
 */
final class mapper_test extends \advanced_testcase {

    protected function sample(array $overrides = []): array {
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

    public function test_validate_returns_empty_for_a_complete_record(): void {
        $mapper = new mapper();
        $this->assertSame([], $mapper->validate($this->sample()));
    }

    public function test_validate_reports_missing_required_fields(): void {
        $mapper = new mapper();
        $employee = $this->sample(['nombre' => '', 'idEstatus' => null]);
        unset($employee['apellidoPaterno']);

        $missing = $mapper->validate($employee);

        $this->assertContains('nombre', $missing);
        $this->assertContains('idEstatus', $missing);
        $this->assertContains('apellidoPaterno', $missing);
    }

    public function test_validate_rejects_non_numeric_idestatus(): void {
        $mapper = new mapper();
        $employee = $this->sample(['idEstatus' => 'activo']);
        $this->assertContains('idEstatus', $mapper->validate($employee));
    }

    public function test_names_are_normalised_to_titlecase(): void {
        $this->resetAfterTest();
        set_config('email_domain', 'example.test', 'local_sapsync');

        $mapper = new mapper();
        $user = $mapper->to_user_fields($this->sample());

        $this->assertSame('Angel', $user->firstname);
        $this->assertSame('Perez Perez', $user->lastname);
    }

    public function test_username_and_idnumber_come_from_idempleado(): void {
        $this->resetAfterTest();
        set_config('email_domain', 'example.test', 'local_sapsync');

        $mapper = new mapper();
        $user = $mapper->to_user_fields($this->sample(['idEmpleado' => '  1000  ']));

        $this->assertSame('1000', $user->idnumber);
        $this->assertSame('1000', $user->username);
    }

    public function test_empty_email_generates_a_synthetic_address(): void {
        $this->resetAfterTest();
        set_config('email_domain', 'empresa.test', 'local_sapsync');

        $mapper = new mapper();
        $user = $mapper->to_user_fields($this->sample(['correoElectronico' => '']));

        $this->assertSame('1000@empresa.test', $user->email);
        $this->assertSame(0, $user->maildisplay);
        $this->assertTrue($user->emailissynthetic);
    }

    public function test_non_empty_email_is_used_as_is(): void {
        $this->resetAfterTest();
        set_config('email_domain', 'empresa.test', 'local_sapsync');

        $mapper = new mapper();
        $user = $mapper->to_user_fields($this->sample(['correoElectronico' => 'Angel.Perez@Empresa.com']));

        $this->assertSame('angel.perez@empresa.com', $user->email);
        $this->assertFalse($user->emailissynthetic);
    }

    /**
     * @dataProvider idestatus_provider
     */
    public function test_idestatus_maps_to_suspended(int $idestatus, int $expectedsuspended): void {
        $this->resetAfterTest();
        set_config('email_domain', 'empresa.test', 'local_sapsync');

        $mapper = new mapper();
        $user = $mapper->to_user_fields($this->sample(['idEstatus' => $idestatus]));

        $this->assertSame($expectedsuspended, $user->suspended);
    }

    public function idestatus_provider(): array {
        return [
            'activo' => [1, 0],
            'inactivo (0)' => [0, 1],
            'inactivo (otro codigo)' => [9, 1],
        ];
    }

    public function test_null_rfc_and_licencia_become_empty_strings(): void {
        $this->resetAfterTest();
        set_config('email_domain', 'empresa.test', 'local_sapsync');

        $mapper = new mapper();
        $user = $mapper->to_user_fields($this->sample(['rfc' => null, 'numeroLicencia' => null]));

        $this->assertSame('', $user->profile_field_sap_rfc);
        $this->assertSame('', $user->profile_field_sap_licencia);
    }
}
