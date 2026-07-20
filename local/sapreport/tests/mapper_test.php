<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport;

use local_sapreport\report\mapper;

defined('MOODLE_INTERNAL') || die();

/**
 * Pruebas unitarias del mapper (construccion del payload hacia SAP-PI).
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_sapreport\report\mapper
 */
final class mapper_test extends \advanced_testcase {

    protected function row(array $overrides = []): \stdClass {
        return (object) array_merge([
            'idempleado' => '1000',
            'userid' => 42,
            'courseid' => 7,
            'courseidnumber' => 'CURSO-001',
            'coursefullname' => 'Curso de induccion',
            'finalgrade' => 85.5,
            'grademax' => 100.0,
            'timegraded' => 1750000000,
        ], $overrides);
    }

    public function test_payload_uses_course_idnumber_when_present(): void {
        $mapper = new mapper();
        $payload = $mapper->to_payload($this->row());

        $this->assertSame('1000', $payload['idEmpleado']);
        $this->assertSame('CURSO-001', $payload['idCurso']);
        $this->assertSame('Curso de induccion', $payload['nombreCurso']);
        $this->assertSame(85.5, $payload['calificacionFinal']);
        $this->assertSame(100.0, $payload['calificacionMaxima']);
    }

    public function test_payload_falls_back_to_courseid_when_no_idnumber(): void {
        $mapper = new mapper();
        $payload = $mapper->to_payload($this->row(['courseidnumber' => '']));

        $this->assertSame('7', $payload['idCurso']);
    }

    public function test_null_finalgrade_is_preserved_as_null(): void {
        $mapper = new mapper();
        $payload = $mapper->to_payload($this->row(['finalgrade' => null]));

        $this->assertNull($payload['calificacionFinal']);
    }

    public function test_fechacalificacion_is_iso8601(): void {
        $mapper = new mapper();
        $payload = $mapper->to_payload($this->row(['timegraded' => 1750000000]));

        $this->assertSame(gmdate('Y-m-d\TH:i:s', 1750000000), $payload['fechaCalificacion']);
    }

    protected function completion_row(array $overrides = []): \stdClass {
        return (object) array_merge([
            'idempleado' => '1000',
            'userid' => 42,
            'courseid' => 7,
            'courseidnumber' => 'CURSO-001',
            'coursefullname' => 'Curso de induccion',
            'timecompleted' => 1750000000,
        ], $overrides);
    }

    public function test_completion_payload_has_only_idempleado_idcurso_and_fecha(): void {
        $mapper = new mapper();
        $payload = $mapper->to_completion_payload($this->completion_row());

        $this->assertSame(['idEmpleado', 'idCurso', 'fechaFinalizacion'], array_keys($payload));
        $this->assertSame('1000', $payload['idEmpleado']);
        $this->assertSame('CURSO-001', $payload['idCurso']);
        $this->assertSame(gmdate('Y-m-d\TH:i:s', 1750000000), $payload['fechaFinalizacion']);
    }

    public function test_completion_payload_falls_back_to_courseid_when_no_idnumber(): void {
        $mapper = new mapper();
        $payload = $mapper->to_completion_payload($this->completion_row(['courseidnumber' => '']));

        $this->assertSame('7', $payload['idCurso']);
    }
}
