<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync\sync;

defined('MOODLE_INTERNAL') || die();

/**
 * Mapeo y normalizacion de un registro de empleado SAP a campos de usuario Moodle.
 *
 * Ver CLAUDE.md seccion 4 (Mapeo de campos SAP -> Moodle).
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mapper {

    /** @var string[] Campos obligatorios en el payload de SAP. */
    protected const REQUIRED_FIELDS = ['idEmpleado', 'nombre', 'apellidoPaterno', 'idEstatus'];

    /**
     * Valida que un registro crudo de SAP tenga los campos obligatorios.
     *
     * @param array $employee Registro crudo tal como llega de SAP-PI.
     * @return string[] Nombres de campos faltantes o invalidos; vacio si el registro es valido.
     */
    public function validate(array $employee): array {
        $missing = [];
        foreach (self::REQUIRED_FIELDS as $field) {
            if (!array_key_exists($field, $employee) || $employee[$field] === null || $employee[$field] === '') {
                $missing[] = $field;
            }
        }
        if (isset($employee['idEstatus']) && !is_numeric($employee['idEstatus'])) {
            $missing[] = 'idEstatus';
        }
        return array_unique($missing);
    }

    /**
     * Convierte un registro crudo de SAP en los campos de usuario Moodle correspondientes.
     *
     * @param array $employee Registro crudo, ya validado con {@see validate()}.
     * @return \stdClass Objeto con las propiedades de user y profile_field_sap_*.
     */
    public function to_user_fields(array $employee): \stdClass {
        $idempleado = trim((string) $employee['idEmpleado']);

        $user = new \stdClass();
        $user->idempleado = $idempleado;
        $user->username = \core_text::strtolower($idempleado);
        $user->idnumber = $idempleado;
        $user->firstname = $this->to_titlecase((string) $employee['nombre']);

        $apellidos = trim(
            $this->to_titlecase((string) $employee['apellidoPaterno']) . ' ' .
            $this->to_titlecase((string) ($employee['apellidoMaterno'] ?? ''))
        );
        $user->lastname = $apellidos;

        $correo = trim((string) ($employee['correoElectronico'] ?? ''));
        if ($correo === '') {
            $domain = trim((string) get_config('local_sapsync', 'email_domain'));
            $user->email = \core_text::strtolower($idempleado) . '@' . $domain;
            $user->maildisplay = 0;
            $user->emailissynthetic = true;
        } else {
            $user->email = \core_text::strtolower($correo);
            $user->maildisplay = 2;
            $user->emailissynthetic = false;
        }

        $idestatus = (int) $employee['idEstatus'];
        $user->suspended = ($idestatus === 1) ? 0 : 1;
        $user->idestatus = $idestatus;

        $user->titulopuesto = trim((string) ($employee['tituloPuesto'] ?? ''));

        $user->profile_field_sap_puesto = $user->titulopuesto;
        $user->profile_field_sap_rfc = !empty($employee['rfc']) ? trim((string) $employee['rfc']) : '';
        $user->profile_field_sap_licencia = !empty($employee['numeroLicencia'])
            ? trim((string) $employee['numeroLicencia'])
            : '';

        $user->auth = (string) (get_config('local_sapsync', 'auth_method') ?: 'manual');
        $user->lang = (string) (get_config('local_sapsync', 'defaultlang') ?: current_language());
        $user->city = (string) get_config('local_sapsync', 'defaultcity');
        $user->country = (string) get_config('local_sapsync', 'defaultcountry');
        $user->mnethostid = 1;
        $user->confirmed = 1;

        $user->sapfechacreacion = (string) ($employee['fechaHoraCreacion'] ?? '');
        $user->sapfechamodificacion = (string) ($employee['fechaHoraUltimaModificacion'] ?? '');

        return $user;
    }

    /**
     * Convierte texto a formato Titulo respetando acentos y enies (UTF-8).
     *
     * @param string $value
     * @return string
     */
    protected function to_titlecase(string $value): string {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        return \core_text::strtotitle($value);
    }
}
