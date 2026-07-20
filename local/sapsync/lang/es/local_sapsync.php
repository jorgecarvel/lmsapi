<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Cadenas en espanol para local_sapsync.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Sincronizacion de empleados SAP-PI';
$string['runsync'] = 'Ejecutar sincronizacion';

// Capabilities.
$string['sapsync:manage'] = 'Configurar el plugin de sincronizacion SAP-PI';
$string['sapsync:run'] = 'Ejecutar corridas de sincronizacion SAP-PI';

// Settings.
$string['settings_connection'] = 'Conexion SAP-PI';
$string['settings_endpoint_url'] = 'URL del endpoint';
$string['settings_endpoint_url_desc'] = 'URL del endpoint de empleados de SAP-PI. Es especifica de cada entorno; nunca debe versionarse ni dejarse fija en codigo.';
$string['settings_apikey'] = 'API Key';
$string['settings_apikey_desc'] = 'API Key usada para autenticarse contra SAP-PI. Se guarda cifrada y nunca se escribe en los logs.';
$string['settings_apikey_header'] = 'Nombre del header de la API Key';
$string['settings_apikey_header_desc'] = 'Nombre del header HTTP usado para enviar la API Key.';
$string['settings_timeout'] = 'Timeout HTTP (segundos)';
$string['settings_timeout_desc'] = 'Tiempo maximo de espera para la peticion a SAP-PI, en segundos.';

$string['settings_mapping'] = 'Mapeo de usuarios';
$string['settings_email_domain'] = 'Dominio para correos sinteticos';
$string['settings_email_domain_desc'] = 'Dominio usado para construir un correo sintetico ({idEmpleado}@dominio) cuando correoElectronico viene vacio.';
$string['settings_auth_method'] = 'Metodo de autenticacion';
$string['settings_auth_method_desc'] = 'Valor asignado al campo auth de los usuarios creados por este plugin.';
$string['settings_defaultlang'] = 'Idioma por defecto';
$string['settings_defaultlang_desc'] = 'Codigo de idioma asignado a los usuarios creados por este plugin. Dejar vacio para usar el idioma por defecto del sitio.';
$string['settings_defaultcity'] = 'Ciudad por defecto';
$string['settings_defaultcity_desc'] = 'Ciudad asignada a los usuarios creados por este plugin.';
$string['settings_defaultcountry'] = 'Pais por defecto';
$string['settings_defaultcountry_desc'] = 'Codigo de pais de dos letras asignado a los usuarios creados por este plugin (por ejemplo, MX).';
$string['settings_suspend_missing'] = 'Suspender empleados ausentes en la respuesta';
$string['settings_suspend_missing_desc'] = 'Si esta activo, los empleados gestionados por este plugin que ya no aparecen en la respuesta de SAP-PI se suspenden.';
$string['settings_safety_threshold'] = 'Umbral de seguridad (%)';
$string['settings_safety_threshold_desc'] = 'Porcentaje minimo de empleados actualmente gestionados que debe venir en una nueva respuesta para que la corrida continue. Protege contra respuestas truncadas.';
$string['settings_batch_size'] = 'Tamano de lote';
$string['settings_batch_size_desc'] = 'Numero de registros de empleado procesados por cada transaccion de base de datos.';

$string['settings_cohorts'] = 'Cohortes';
$string['settings_default_cohort'] = 'Cohorte general';
$string['settings_default_cohort_desc'] = 'Cohorte a la que pertenecen todos los empleados activos gestionados por este plugin.';

$string['settings_notifications'] = 'Notificaciones';
$string['settings_notify_users'] = 'Notificar en caso de fallo (usuarios)';
$string['settings_notify_users_desc'] = 'Nombres de usuario (separados por coma) de los administradores a notificar por mensaje/correo de Moodle cuando una corrida falla.';

// Campos de perfil.
$string['profilecategory'] = 'SAP-PI';
$string['profilefield_puesto'] = 'Puesto (SAP)';
$string['profilefield_rfc'] = 'RFC (SAP)';
$string['profilefield_licencia'] = 'Numero de licencia (SAP)';

// Index / acciones.
$string['dryrunbutton'] = 'Vista previa (dry-run)';
$string['syncbutton'] = 'Sincronizar ahora';
$string['confirmsync'] = 'Esto creara, actualizara y suspendera cuentas reales de usuarios de Moodle segun los datos mas recientes de SAP-PI. ¿Continuar?';
$string['dryrundone'] = 'Vista previa terminada. Revisa el resumen en el historial de abajo.';
$string['syncqueued'] = 'Sincronizacion encolada. Se ejecutara en segundo plano en la proxima corrida del cron.';
$string['history'] = 'Historial de corridas';
$string['nohistory'] = 'Todavia no hay corridas de sincronizacion.';
$string['history_started'] = 'Inicio';
$string['history_trigger'] = 'Origen';
$string['history_mode'] = 'Modo';
$string['history_status'] = 'Estado';
$string['history_created'] = 'Creados';
$string['history_updated'] = 'Actualizados';
$string['history_suspended'] = 'Suspendidos';
$string['history_reactivated'] = 'Reactivados';
$string['history_errors'] = 'Errores/conflictos';
$string['history_csv'] = 'Reporte';

$string['mode_dryrun'] = 'Vista previa';
$string['mode_real'] = 'Real';
$string['trigger_manual_web'] = 'Manual (web)';
$string['trigger_manual_cli'] = 'Manual (CLI)';
$string['trigger_adhoc_task'] = 'Tarea en segundo plano';
$string['status_running'] = 'En curso';
$string['status_success'] = 'Exitosa';
$string['status_aborted'] = 'Abortada';
$string['status_failed'] = 'Fallida';

// Cohortes.
$string['cohortdescription'] = 'Cohorte gestionada automaticamente por local_sapsync. No edites su membresia manualmente.';

// Eventos.
$string['event_sync_completed'] = 'Sincronizacion SAP-PI completada';
$string['event_sync_failed'] = 'Sincronizacion SAP-PI fallida';

// Razones / mensajes de detalle.
$string['reasoninactive'] = 'idEstatus es distinto de 1 en SAP';
$string['reasonmissing'] = 'El empleado ya no aparece en la respuesta de SAP-PI';
$string['reasonmissingnotsuspended'] = 'Empleado ausente en la respuesta de SAP-PI (no se suspendio: suspend_missing esta desactivado)';

// Errores.
$string['errorconcurrentrun'] = 'Ya hay otra corrida de sincronizacion en curso.';
$string['erroremptypayload'] = 'SAP-PI devolvio una lista de empleados vacia. La corrida se aborto sin hacer cambios.';
$string['errorinvalidrecord'] = 'El registro no es un objeto JSON valido.';
$string['errormissingfields'] = 'Campos obligatorios faltantes o invalidos: {$a}';
$string['errorsafetyguard'] = 'Guardia de seguridad activada: SAP-PI devolvio {$a->fetched} registros, por debajo del umbral de {$a->threshold}% de los {$a->managed} empleados actualmente gestionados. La corrida se aborto sin suspender a nadie.';
$string['errorconflict'] = 'Ya existe un usuario de Moodle no gestionado por este plugin con este username/idnumber ({$a}).';
$string['sapclienterror_auth'] = 'SAP-PI rechazo la API Key (401/403). La corrida se aborto.';
$string['sapclienterror_config'] = 'La URL del endpoint de SAP-PI no esta configurada.';
$string['sapclienterror_network'] = 'No se pudo conectar con SAP-PI (error de red) despues de todos los reintentos.';
$string['sapclienterror_http'] = 'SAP-PI devolvio un error HTTP despues de todos los reintentos.';
$string['sapclienterror_json'] = 'SAP-PI devolvio un JSON invalido.';
$string['sapclienterror_payload'] = 'El payload de SAP-PI es invalido.';

// Privacidad.
$string['privacy:metadata:local_sapsync_emp'] = 'Copia local del ultimo estado conocido de cada empleado sincronizado desde SAP-PI, usada para detectar cambios entre corridas.';
$string['privacy:metadata:local_sapsync_emp:idempleado'] = 'idEmpleado de SAP (clave de correlacion)';
$string['privacy:metadata:local_sapsync_emp:nombre'] = 'Nombre';
$string['privacy:metadata:local_sapsync_emp:apellidopaterno'] = 'Apellido paterno';
$string['privacy:metadata:local_sapsync_emp:apellidomaterno'] = 'Apellido materno';
$string['privacy:metadata:local_sapsync_emp:correoelectronico'] = 'Correo electronico';
$string['privacy:metadata:local_sapsync_emp:idestatus'] = 'Codigo de estatus laboral';
$string['privacy:metadata:local_sapsync_emp:titulopuesto'] = 'Puesto';
$string['privacy:metadata:local_sapsync_emp:rfc'] = 'RFC';
$string['privacy:metadata:local_sapsync_emp:numerolicencia'] = 'Numero de licencia';
$string['privacy:metadata:sap_pi'] = 'Los datos del empleado se obtienen del API de empleados de SAP-PI para mantener sincronizado este sitio Moodle.';
$string['privacy:metadata:sap_pi:idEmpleado'] = 'idEmpleado de SAP';
$string['privacy:metadata:sap_pi:nombre'] = 'Nombre';
$string['privacy:metadata:sap_pi:apellidoPaterno'] = 'Apellido paterno';
$string['privacy:metadata:sap_pi:apellidoMaterno'] = 'Apellido materno';
$string['privacy:metadata:sap_pi:correoElectronico'] = 'Correo electronico';
$string['privacy:metadata:sap_pi:rfc'] = 'RFC';
$string['privacy:metadata:sap_pi:numeroLicencia'] = 'Numero de licencia';
