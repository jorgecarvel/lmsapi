<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport;

use local_sapreport\client\sap_report_client;
use local_sapreport\client\sap_report_client_exception;
use local_sapreport\report\completion_queue_repository;
use local_sapreport\report\engine;
use local_sapreport\report\grade_queue_repository;

defined('MOODLE_INTERNAL') || die();

/**
 * Test double que registra los lotes recibidos (o lanza una excepcion), sin red.
 */
final class stub_sap_report_client extends sap_report_client {

    /** @var array<int,array> */
    public $sentbatches = [];

    /** @var sap_report_client_exception|null */
    protected $exceptiontothrow;

    public function __construct(?sap_report_client_exception $exceptiontothrow = null) {
        $this->exceptiontothrow = $exceptiontothrow;
    }

    public function send_batch(array $rows): void {
        if ($this->exceptiontothrow) {
            throw $this->exceptiontothrow;
        }
        $this->sentbatches[] = $rows;
    }
}

/**
 * Pruebas del motor de envio: seleccion de pendientes, dry-run, reintentos, max_attempts,
 * sobre ambas colas (calificaciones y finalizaciones) via su queue_repository.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_sapreport\report\engine
 */
final class engine_test extends \advanced_testcase {

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        set_config('batch_size', 200, 'local_sapreport');
        set_config('max_attempts', 5, 'local_sapreport');
    }

    protected function insert_grade_row(array $overrides = []): \stdClass {
        global $DB;

        $record = (object) array_merge([
            'idempleado' => '1000',
            'userid' => 42,
            'courseid' => 7,
            'courseidnumber' => 'CURSO-001',
            'coursefullname' => 'Curso de induccion',
            'finalgrade' => 85.5,
            'grademax' => 100.0,
            'timegraded' => 1750000000,
            'status' => 'pending',
            'lastsentgrade' => null,
            'lastsenttimegraded' => null,
            'attempts' => 0,
            'lasterror' => null,
            'timecreated' => time(),
            'timemodified' => time(),
        ], $overrides);

        $record->id = $DB->insert_record('local_sapreport_grade', $record);
        return $record;
    }

    protected function insert_completion_row(array $overrides = []): \stdClass {
        global $DB;

        $record = (object) array_merge([
            'idempleado' => '1000',
            'userid' => 42,
            'courseid' => 7,
            'courseidnumber' => 'CURSO-001',
            'coursefullname' => 'Curso de induccion',
            'timecompleted' => 1750000000,
            'status' => 'pending',
            'lastsenttimecompleted' => null,
            'attempts' => 0,
            'lasterror' => null,
            'timecreated' => time(),
            'timemodified' => time(),
        ], $overrides);

        $record->id = $DB->insert_record('local_sapreport_completion', $record);
        return $record;
    }

    public function test_empty_queue_finishes_as_success_with_zero_totals(): void {
        $engine = new engine('grade', new grade_queue_repository(), new stub_sap_report_client());
        $result = $engine->run('manual_cli', false);

        $this->assertSame('success', $result->status);
        $this->assertSame(0, $result->totalpending);
        $this->assertCount(0, $result->sent);
    }

    public function test_pending_grade_row_is_sent_and_marked(): void {
        global $DB;

        $row = $this->insert_grade_row();
        $client = new stub_sap_report_client();
        $engine = new engine('grade', new grade_queue_repository(), $client);

        $result = $engine->run('manual_cli', false);

        $this->assertSame('success', $result->status);
        $this->assertCount(1, $result->sent);
        $this->assertCount(1, $client->sentbatches[0]);

        $updated = $DB->get_record('local_sapreport_grade', ['id' => $row->id]);
        $this->assertSame('sent', $updated->status);
        $this->assertEquals(85.5, $updated->lastsentgrade);
        $this->assertEquals(1750000000, $updated->lastsenttimegraded);
    }

    public function test_pending_completion_row_is_sent_and_marked(): void {
        global $DB;

        $row = $this->insert_completion_row();
        $client = new stub_sap_report_client();
        $engine = new engine('completion', new completion_queue_repository(), $client);

        $result = $engine->run('manual_cli', false);

        $this->assertSame('success', $result->status);
        $this->assertCount(1, $result->sent);
        $this->assertCount(1, $client->sentbatches[0]);
        $this->assertSame('CURSO-001', $client->sentbatches[0][0]['idCurso']);

        $updated = $DB->get_record('local_sapreport_completion', ['id' => $row->id]);
        $this->assertSame('sent', $updated->status);
        $this->assertEquals(1750000000, $updated->lastsenttimecompleted);
    }

    public function test_dry_run_does_not_call_the_client_nor_write_changes(): void {
        global $DB;

        $row = $this->insert_grade_row();
        $client = new stub_sap_report_client();
        $engine = new engine('grade', new grade_queue_repository(), $client);

        $result = $engine->run('manual_cli', true);

        $this->assertSame('success', $result->status);
        $this->assertCount(1, $result->sent);
        $this->assertCount(0, $client->sentbatches);

        $unchanged = $DB->get_record('local_sapreport_grade', ['id' => $row->id]);
        $this->assertSame('pending', $unchanged->status);
        $this->assertNull($unchanged->lastsentgrade);
    }

    public function test_network_error_marks_the_row_as_error_and_increments_attempts(): void {
        global $DB;

        $row = $this->insert_grade_row();
        $client = new stub_sap_report_client(new sap_report_client_exception('network', 'timeout'));
        $engine = new engine('grade', new grade_queue_repository(), $client);

        $result = $engine->run('manual_cli', false);

        $this->assertSame('success', $result->status);
        $this->assertCount(1, $result->errors);

        $updated = $DB->get_record('local_sapreport_grade', ['id' => $row->id]);
        $this->assertSame('error', $updated->status);
        $this->assertSame(1, (int) $updated->attempts);
        $this->assertNotEmpty($updated->lasterror);
    }

    public function test_auth_error_aborts_the_whole_run_without_marking_rows(): void {
        global $DB;

        $row = $this->insert_grade_row();
        $client = new stub_sap_report_client(new sap_report_client_exception('auth', '401'));
        $engine = new engine('grade', new grade_queue_repository(), $client);

        $result = $engine->run('manual_cli', false);

        $this->assertSame('failed', $result->status);

        $unchanged = $DB->get_record('local_sapreport_grade', ['id' => $row->id]);
        $this->assertSame('pending', $unchanged->status);
        $this->assertSame(0, (int) $unchanged->attempts);
    }

    public function test_row_stops_being_selected_after_reaching_max_attempts(): void {
        set_config('max_attempts', 2, 'local_sapreport');

        $row = $this->insert_grade_row(['status' => 'error', 'attempts' => 1]);
        $client = new stub_sap_report_client(new sap_report_client_exception('network', 'timeout'));
        $engine = new engine('grade', new grade_queue_repository(), $client);

        $first = $engine->run('manual_cli', false);
        $this->assertSame(1, $first->totalpending);
        $this->assertCount(1, $first->errors);

        // Ya alcanzo max_attempts (2): la siguiente corrida ya no debe seleccionarlo.
        $second = $engine->run('manual_cli', false);
        $this->assertSame(0, $second->totalpending);
    }

    public function test_grade_and_completion_queues_are_independent(): void {
        global $DB;

        $graderow = $this->insert_grade_row();
        $completionrow = $this->insert_completion_row();

        $gradeengine = new engine('grade', new grade_queue_repository(), new stub_sap_report_client());
        $gradeengine->run('manual_cli', false);

        $completion = $DB->get_record('local_sapreport_completion', ['id' => $completionrow->id]);
        $this->assertSame('pending', $completion->status); // No la toco la corrida de calificaciones.

        $grade = $DB->get_record('local_sapreport_grade', ['id' => $graderow->id]);
        $this->assertSame('sent', $grade->status);
    }
}
