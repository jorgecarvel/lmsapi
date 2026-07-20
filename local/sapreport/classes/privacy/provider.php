<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapreport\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider (GDPR) para local_sapreport.
 *
 * local_sapreport_grade y local_sapreport_completion contienen datos de un empleado
 * ligados a userid (calificacion final y fecha de finalizacion de curso, respectivamente)
 * y se declaran/gestionan aqui. Los registros de log (local_sapreport_log,
 * local_sapreport_log_detail) son bitacora operativa del plugin (no datos del titular) y
 * no se exportan/eliminan por solicitud individual.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {

    /** @var string[] Tablas de cola que contienen datos personales ligados a userid. */
    protected const QUEUE_TABLES = ['local_sapreport_grade', 'local_sapreport_completion'];

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_sapreport_grade', [
            'idempleado' => 'privacy:metadata:local_sapreport_grade:idempleado',
            'courseid' => 'privacy:metadata:local_sapreport_grade:courseid',
            'finalgrade' => 'privacy:metadata:local_sapreport_grade:finalgrade',
            'timegraded' => 'privacy:metadata:local_sapreport_grade:timegraded',
            'status' => 'privacy:metadata:local_sapreport_grade:status',
        ], 'privacy:metadata:local_sapreport_grade');

        $collection->add_database_table('local_sapreport_completion', [
            'idempleado' => 'privacy:metadata:local_sapreport_completion:idempleado',
            'courseid' => 'privacy:metadata:local_sapreport_completion:courseid',
            'timecompleted' => 'privacy:metadata:local_sapreport_completion:timecompleted',
            'status' => 'privacy:metadata:local_sapreport_completion:status',
        ], 'privacy:metadata:local_sapreport_completion');

        $collection->add_external_location_link('sap_pi', [
            'idEmpleado' => 'privacy:metadata:sap_pi:idEmpleado',
            'idCurso' => 'privacy:metadata:sap_pi:idCurso',
            'calificacionFinal' => 'privacy:metadata:sap_pi:calificacionFinal',
            'fechaCalificacion' => 'privacy:metadata:sap_pi:fechaCalificacion',
            'fechaFinalizacion' => 'privacy:metadata:sap_pi:fechaFinalizacion',
        ], 'privacy:metadata:sap_pi');

        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();
        foreach (self::QUEUE_TABLES as $table) {
            if ($DB->record_exists($table, ['userid' => $userid])) {
                $contextlist->add_system_context();
                break;
            }
        }
        return $contextlist;
    }

    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        global $DB;
        foreach (self::QUEUE_TABLES as $table) {
            $userlist->add_from_sql('userid', "SELECT userid FROM {{$table}}", []);
        }
    }

    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }

            $grades = $DB->get_records('local_sapreport_grade', ['userid' => $userid]);
            foreach ($grades as $record) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_sapreport'), get_string('queuetype_grade', 'local_sapreport'), $record->courseid],
                    (object) [
                        'idempleado' => $record->idempleado,
                        'courseid' => $record->courseid,
                        'finalgrade' => $record->finalgrade,
                        'timegraded' => $record->timegraded,
                        'status' => $record->status,
                    ]
                );
            }

            $completions = $DB->get_records('local_sapreport_completion', ['userid' => $userid]);
            foreach ($completions as $record) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_sapreport'), get_string('queuetype_completion', 'local_sapreport'), $record->courseid],
                    (object) [
                        'idempleado' => $record->idempleado,
                        'courseid' => $record->courseid,
                        'timecompleted' => $record->timecompleted,
                        'status' => $record->status,
                    ]
                );
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        global $DB;
        foreach (self::QUEUE_TABLES as $table) {
            $DB->delete_records($table);
        }
    }

    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }
            foreach (self::QUEUE_TABLES as $table) {
                $DB->delete_records($table, ['userid' => $userid]);
            }
        }
    }

    public static function delete_data_for_users(approved_userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        global $DB;
        foreach ($userlist->get_userids() as $userid) {
            foreach (self::QUEUE_TABLES as $table) {
                $DB->delete_records($table, ['userid' => $userid]);
            }
        }
    }
}
