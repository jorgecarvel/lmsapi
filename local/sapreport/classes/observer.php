<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport;

defined('MOODLE_INTERNAL') || die();

/**
 * Observer de eventos de Moodle para local_sapreport.
 *
 * Escucha \core\event\user_graded (disparado por el core cada vez que se guarda una
 * calificacion en grade_grades) y encola en local_sapreport_grade unicamente los cambios
 * sobre el item de calificacion total del curso (grade_item::itemtype === 'course'), no
 * sobre actividades individuales. Tambien escucha \core\event\course_completed y encola
 * en local_sapreport_completion la fecha de finalizacion de curso.
 *
 * Este repositorio no incluye el core de Moodle, por lo que la forma exacta de estos
 * eventos (propiedades other/relateduserid/objectid/courseid) se asume segun el
 * comportamiento documentado del core (grade/grade_object.php, grade/grade_grade.php,
 * completion/classes/event/course_completed.php) y debe verificarse contra la instancia
 * real al desplegar.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {

    /**
     * Encola (o actualiza) la calificacion final de curso de un empleado ante un cambio de nota.
     *
     * Nunca debe lanzar: un fallo aqui no debe impedir que Moodle guarde la calificacion.
     *
     * @param \core\event\user_graded $event
     * @return void
     */
    public static function grade_updated(\core\event\user_graded $event): void {
        global $DB;

        try {
            self::process($event);
        } catch (\Throwable $e) {
            debugging('local_sapreport: error al encolar calificacion: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * @param \core\event\user_graded $event
     * @return void
     */
    protected static function process(\core\event\user_graded $event): void {
        global $DB;

        $gradeitemid = $event->other['itemid'] ?? null;
        if (!$gradeitemid) {
            return;
        }

        $gradeitem = \grade_item::fetch(['id' => $gradeitemid]);
        if (!$gradeitem || $gradeitem->itemtype !== 'course') {
            return; // Solo nos interesa la calificacion total del curso, no de actividades.
        }

        $userid = (int) $event->relateduserid;
        if (!$userid) {
            return;
        }

        $gradegrade = \grade_grade::fetch(['id' => $event->objectid]);
        if (!$gradegrade) {
            return;
        }

        $idnumber = self::resolve_idnumber($userid);
        if ($idnumber === '') {
            return; // Sin clave de correlacion hacia SAP (ver local_sapsync), no se puede reportar.
        }

        $courseid = (int) $gradeitem->courseid;
        $finalgrade = $gradegrade->finalgrade !== null ? (float) $gradegrade->finalgrade : null;
        $timegraded = (int) ($gradegrade->timemodified ?: time());

        $existing = $DB->get_record('local_sapreport_grade', ['userid' => $userid, 'courseid' => $courseid]);

        if ($existing
            && self::grades_equal($existing->lastsentgrade, $finalgrade)
            && (int) $existing->lastsenttimegraded === $timegraded
        ) {
            return; // Ya se reporto este mismo valor, no reencolar.
        }

        $course = get_course($courseid);

        $record = $existing ?? new \stdClass();
        $record->idempleado = $idnumber;
        $record->userid = $userid;
        $record->courseid = $courseid;
        $record->courseidnumber = (string) $course->idnumber;
        $record->coursefullname = (string) $course->fullname;
        $record->finalgrade = $finalgrade;
        $record->grademax = $gradeitem->grademax !== null ? (float) $gradeitem->grademax : null;
        $record->timegraded = $timegraded;
        $record->status = 'pending';
        $record->attempts = 0;
        $record->lasterror = null;
        $record->timemodified = time();

        if ($existing) {
            $DB->update_record('local_sapreport_grade', $record);
        } else {
            $record->timecreated = time();
            $DB->insert_record('local_sapreport_grade', $record);
        }
    }

    /**
     * Encola (o actualiza) la finalizacion de curso de un empleado.
     *
     * Nunca debe lanzar: un fallo aqui no debe impedir que Moodle marque la finalizacion.
     *
     * @param \core\event\course_completed $event
     * @return void
     */
    public static function course_completed(\core\event\course_completed $event): void {
        try {
            self::process_completion($event);
        } catch (\Throwable $e) {
            debugging('local_sapreport: error al encolar finalizacion de curso: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * @param \core\event\course_completed $event
     * @return void
     */
    protected static function process_completion(\core\event\course_completed $event): void {
        global $DB;

        $userid = (int) ($event->relateduserid ?? $event->userid);
        $courseid = (int) $event->courseid;
        if (!$userid || !$courseid) {
            return;
        }

        $idnumber = self::resolve_idnumber($userid);
        if ($idnumber === '') {
            return; // Sin clave de correlacion hacia SAP (ver local_sapsync), no se puede reportar.
        }

        $timecompleted = (int) $DB->get_field(
            'course_completions',
            'timecompleted',
            ['userid' => $userid, 'course' => $courseid]
        );
        if (!$timecompleted) {
            $timecompleted = (int) $event->timecreated;
        }

        $existing = $DB->get_record('local_sapreport_completion', ['userid' => $userid, 'courseid' => $courseid]);

        if ($existing && (int) $existing->lastsenttimecompleted === $timecompleted) {
            return; // Ya se reporto esta misma finalizacion, no reencolar.
        }

        $course = get_course($courseid);

        $record = $existing ?? new \stdClass();
        $record->idempleado = $idnumber;
        $record->userid = $userid;
        $record->courseid = $courseid;
        $record->courseidnumber = (string) $course->idnumber;
        $record->coursefullname = (string) $course->fullname;
        $record->timecompleted = $timecompleted;
        $record->status = 'pending';
        $record->attempts = 0;
        $record->lasterror = null;
        $record->timemodified = time();

        if ($existing) {
            $DB->update_record('local_sapreport_completion', $record);
        } else {
            $record->timecreated = time();
            $DB->insert_record('local_sapreport_completion', $record);
        }
    }

    /**
     * @param int $userid
     * @return string user.idnumber, o cadena vacia si el usuario no existe o no lo tiene.
     */
    protected static function resolve_idnumber(int $userid): string {
        global $DB;

        return trim((string) $DB->get_field('user', 'idnumber', ['id' => $userid]));
    }

    /**
     * Compara dos calificaciones con tolerancia a errores de punto flotante.
     *
     * @param mixed $a
     * @param mixed $b
     * @return bool
     */
    protected static function grades_equal($a, $b): bool {
        if ($a === null && $b === null) {
            return true;
        }
        if ($a === null || $b === null) {
            return false;
        }
        return abs((float) $a - (float) $b) < 0.00001;
    }
}
