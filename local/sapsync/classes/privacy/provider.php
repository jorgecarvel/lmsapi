<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider (GDPR) para local_sapsync.
 *
 * Los campos de perfil personalizados sap_puesto/sap_rfc/sap_licencia ya son cubiertos por
 * el provider nativo de core_user (user_info_data). Aqui solo se declara y gestiona la tabla
 * espejo propia del plugin (local_sapsync_emp). Los registros de log (local_sapsync_log,
 * local_sapsync_log_detail) son bitacora operativa del plugin (no datos del titular) y no se
 * exportan/eliminan por solicitud individual.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_sapsync_emp', [
            'idempleado' => 'privacy:metadata:local_sapsync_emp:idempleado',
            'nombre' => 'privacy:metadata:local_sapsync_emp:nombre',
            'apellidopaterno' => 'privacy:metadata:local_sapsync_emp:apellidopaterno',
            'apellidomaterno' => 'privacy:metadata:local_sapsync_emp:apellidomaterno',
            'correoelectronico' => 'privacy:metadata:local_sapsync_emp:correoelectronico',
            'idestatus' => 'privacy:metadata:local_sapsync_emp:idestatus',
            'titulopuesto' => 'privacy:metadata:local_sapsync_emp:titulopuesto',
            'rfc' => 'privacy:metadata:local_sapsync_emp:rfc',
            'numerolicencia' => 'privacy:metadata:local_sapsync_emp:numerolicencia',
        ], 'privacy:metadata:local_sapsync_emp');

        $collection->add_external_location_link('sap_pi', [
            'idEmpleado' => 'privacy:metadata:sap_pi:idEmpleado',
            'nombre' => 'privacy:metadata:sap_pi:nombre',
            'apellidoPaterno' => 'privacy:metadata:sap_pi:apellidoPaterno',
            'apellidoMaterno' => 'privacy:metadata:sap_pi:apellidoMaterno',
            'correoElectronico' => 'privacy:metadata:sap_pi:correoElectronico',
            'rfc' => 'privacy:metadata:sap_pi:rfc',
            'numeroLicencia' => 'privacy:metadata:sap_pi:numeroLicencia',
        ], 'privacy:metadata:sap_pi');

        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        global $DB;
        if ($DB->record_exists('local_sapsync_emp', ['userid' => $userid])) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        global $DB;
        $userlist->add_from_sql('userid', "SELECT userid FROM {local_sapsync_emp} WHERE userid IS NOT NULL", []);
    }

    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }
            $record = $DB->get_record('local_sapsync_emp', ['userid' => $userid]);
            if (!$record) {
                continue;
            }
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_sapsync')],
                (object) [
                    'idempleado' => $record->idempleado,
                    'nombre' => $record->nombre,
                    'apellidopaterno' => $record->apellidopaterno,
                    'apellidomaterno' => $record->apellidomaterno,
                    'correoelectronico' => $record->correoelectronico,
                    'idestatus' => $record->idestatus,
                    'titulopuesto' => $record->titulopuesto,
                    'rfc' => $record->rfc,
                    'numerolicencia' => $record->numerolicencia,
                ]
            );
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        global $DB;
        $DB->delete_records('local_sapsync_emp');
    }

    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }
            $DB->delete_records('local_sapsync_emp', ['userid' => $userid]);
        }
    }

    public static function delete_data_for_users(approved_userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        global $DB;
        foreach ($userlist->get_userids() as $userid) {
            $DB->delete_records('local_sapsync_emp', ['userid' => $userid]);
        }
    }
}
