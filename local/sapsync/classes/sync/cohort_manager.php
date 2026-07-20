<?php
// This file is part of Moodle - http://moodle.org/

namespace local_sapsync\sync;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/cohort/lib.php');

/**
 * Evalua reglas tituloPuesto -> cohorte y gestiona membresias/roles administrados por el plugin.
 *
 * Solo toca cohortes cuyo idnumber tiene el prefijo sap_ (creadas por el propio plugin),
 * y roles asignados con component = 'local_sapsync', para no interferir con gestion manual.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cohort_manager {

    /** @var string Prefijo de idnumber para cohortes gestionadas por el plugin. */
    public const IDNUMBER_PREFIX = 'sap_';

    /** @var string idnumber de la cohorte general de empleados activos. */
    public const DEFAULT_COHORT_IDNUMBER = 'sap_default';

    /** @var \stdClass[]|null Reglas activas, cacheadas por instancia. */
    protected $rules = null;

    /** @var int|null Id de la cohorte general, cacheado por instancia. */
    protected $defaultcohortid = null;

    /**
     * @return \stdClass[] Reglas habilitadas ordenadas por sortorder.
     */
    protected function get_rules(): array {
        global $DB;
        if ($this->rules === null) {
            $this->rules = array_values($DB->get_records('local_sapsync_rules', ['enabled' => 1], 'sortorder ASC'));
        }
        return $this->rules;
    }

    /**
     * Obtiene (creando si hace falta) la cohorte general configurable.
     *
     * @return int cohortid
     */
    public function get_default_cohort_id(): int {
        if ($this->defaultcohortid === null) {
            $name = trim((string) get_config('local_sapsync', 'default_cohort')) ?: 'Empleados SAP';
            $this->defaultcohortid = $this->ensure_cohort(self::DEFAULT_COHORT_IDNUMBER, $name);
        }
        return $this->defaultcohortid;
    }

    /**
     * Obtiene el id de una cohorte gestionada por el plugin, creandola si no existe.
     *
     * @param string $idnumber Debe tener el prefijo sap_.
     * @param string $name
     * @return int cohortid
     */
    public function ensure_cohort(string $idnumber, string $name): int {
        global $DB;

        $existing = $DB->get_record('cohort', ['idnumber' => $idnumber]);
        if ($existing) {
            return (int) $existing->id;
        }

        $cohort = new \stdClass();
        $cohort->contextid = \context_system::instance()->id;
        $cohort->name = $name;
        $cohort->idnumber = $idnumber;
        $cohort->description = get_string('cohortdescription', 'local_sapsync');
        $cohort->descriptionformat = FORMAT_PLAIN;
        $cohort->component = 'local_sapsync';
        $cohort->visible = 1;

        return (int) cohort_add_cohort($cohort);
    }

    /**
     * Determina las reglas de cohorte que aplican a un tituloPuesto dado.
     *
     * @param string $titulopuesto
     * @return \stdClass[] Reglas coincidentes.
     */
    public function match_rules(string $titulopuesto): array {
        $matches = [];
        foreach ($this->get_rules() as $rule) {
            if ($rule->patterntype === 'regex') {
                if (@preg_match($rule->patternvalue, $titulopuesto)) {
                    $matches[] = $rule;
                }
            } else {
                if (\core_text::strtolower(trim($titulopuesto)) === \core_text::strtolower(trim($rule->patternvalue))) {
                    $matches[] = $rule;
                }
            }
        }
        return $matches;
    }

    /**
     * Sincroniza las cohortes (y roles a nivel sistema) de un usuario segun su tituloPuesto
     * y su estado activo/suspendido.
     *
     * @param int $userid
     * @param string $titulopuesto
     * @param bool $active True si el empleado esta activo (idEstatus = 1) y no suspendido.
     */
    public function sync_member(int $userid, string $titulopuesto, bool $active): void {
        global $DB;

        $targetcohortids = [];
        $targetroleids = [];

        if ($active) {
            $targetcohortids[$this->get_default_cohort_id()] = true;
            foreach ($this->match_rules($titulopuesto) as $rule) {
                $cohortid = $this->ensure_cohort($rule->cohortidnumber, $rule->cohortname ?: $rule->cohortidnumber);
                $targetcohortids[$cohortid] = true;
                if (!empty($rule->roleid)) {
                    $targetroleids[(int) $rule->roleid] = true;
                }
            }
        }

        // Cohortes gestionadas por el plugin en las que el usuario ya esta.
        $sql = "SELECT c.id
                  FROM {cohort} c
                  JOIN {cohort_members} cm ON cm.cohortid = c.id
                 WHERE cm.userid = :userid AND c.idnumber LIKE :prefix";
        $current = $DB->get_records_sql($sql, ['userid' => $userid, 'prefix' => self::IDNUMBER_PREFIX . '%']);

        foreach ($current as $cohort) {
            if (!isset($targetcohortids[$cohort->id])) {
                cohort_remove_member($cohort->id, $userid);
            }
        }
        foreach (array_keys($targetcohortids) as $cohortid) {
            cohort_add_member($cohortid, $userid);
        }

        $this->sync_roles($userid, $targetroleids);
    }

    /**
     * Sincroniza roles a nivel de sistema asignados por reglas de cohorte, identificados
     * por component = local_sapsync para no tocar asignaciones manuales.
     *
     * @param int $userid
     * @param array<int,bool> $targetroleids Ids de rol (como llaves) que el usuario deberia tener.
     */
    protected function sync_roles(int $userid, array $targetroleids): void {
        $context = \context_system::instance();
        $current = get_user_roles($context, $userid, false);

        foreach ($current as $roleassignment) {
            if ($roleassignment->component !== 'local_sapsync') {
                continue;
            }
            if (!isset($targetroleids[(int) $roleassignment->roleid])) {
                role_unassign(
                    (int) $roleassignment->roleid,
                    $userid,
                    $context->id,
                    'local_sapsync'
                );
            }
        }

        foreach (array_keys($targetroleids) as $roleid) {
            role_assign($roleid, $userid, $context->id, 'local_sapsync');
        }
    }
}
