<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport;

defined('MOODLE_INTERNAL') || die();

/**
 * Pruebas del observer: solo encola el item de calificacion total del curso (o una
 * finalizacion de curso), respeta el filtro de "sin cambios" y requiere idnumber para
 * poder correlacionar con SAP-PI.
 *
 * Las partes de integracion (test_final_course_grade_change_enqueues_pending_row,
 * test_course_completion_enqueues_pending_row) dependen de que el core de Moodle dispare
 * \core\event\user_graded (via grade_regrade_final_grades) y \core\event\course_completed
 * (via \completion_completion::mark_complete) respectivamente, tal como documenta el core.
 * Deben verificarse contra la instancia real al desplegar (ver docblock de
 * classes/observer.php).
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_sapreport\observer
 */
final class observer_test extends \advanced_testcase {

    public function test_grades_equal_uses_float_tolerance(): void {
        $method = new \ReflectionMethod(observer::class, 'grades_equal');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke(null, null, null));
        $this->assertFalse($method->invoke(null, null, 8.5));
        $this->assertFalse($method->invoke(null, 8.5, null));
        $this->assertTrue($method->invoke(null, 8.50000001, 8.5));
        $this->assertFalse($method->invoke(null, 8.5, 9.0));
    }

    public function test_final_course_grade_change_enqueues_pending_row(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user(['idnumber' => 'EMP-1000']);
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id, 'grade' => 100]);

        grade_update('mod/assign', $course->id, 'mod', 'assign', $assign->id, 0, [
            (object) ['userid' => $user->id, 'rawgrade' => 80],
        ]);

        $row = $DB->get_record('local_sapreport_grade', ['userid' => $user->id, 'courseid' => $course->id]);
        $this->assertNotFalse($row);
        $this->assertSame('EMP-1000', $row->idempleado);
        $this->assertSame('pending', $row->status);
        $this->assertEquals(80, round((float) $row->finalgrade));
    }

    public function test_user_without_idnumber_is_not_enqueued(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user(['idnumber' => '']);
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id, 'grade' => 100]);

        grade_update('mod/assign', $course->id, 'mod', 'assign', $assign->id, 0, [
            (object) ['userid' => $user->id, 'rawgrade' => 80],
        ]);

        $this->assertFalse($DB->record_exists('local_sapreport_grade', ['userid' => $user->id, 'courseid' => $course->id]));
    }

    public function test_course_completion_enqueues_pending_row(): void {
        global $DB;
        $this->resetAfterTest();

        set_config('enablecompletion', 1);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $user = $this->getDataGenerator()->create_user(['idnumber' => 'EMP-2000']);
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        $completion = new \completion_completion(['course' => $course->id, 'userid' => $user->id]);
        $completion->mark_complete();

        $row = $DB->get_record('local_sapreport_completion', ['userid' => $user->id, 'courseid' => $course->id]);
        $this->assertNotFalse($row);
        $this->assertSame('EMP-2000', $row->idempleado);
        $this->assertSame('pending', $row->status);
        $this->assertGreaterThan(0, (int) $row->timecompleted);
    }

    public function test_course_completion_without_idnumber_is_not_enqueued(): void {
        global $DB;
        $this->resetAfterTest();

        set_config('enablecompletion', 1);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $user = $this->getDataGenerator()->create_user(['idnumber' => '']);
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        $completion = new \completion_completion(['course' => $course->id, 'userid' => $user->id]);
        $completion->mark_complete();

        $this->assertFalse($DB->record_exists('local_sapreport_completion', ['userid' => $user->id, 'courseid' => $course->id]));
    }
}
