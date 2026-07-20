<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Cadenas en espanol para local_sapreport.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Reporte de calificaciones y finalizaciones a SAP-PI';
$string['runreport'] = 'Ejecutar envio de calificaciones y finalizaciones';

// Capabilities.
$string['sapreport:manage'] = 'Configurar el plugin de reporte a SAP-PI';
$string['sapreport:run'] = 'Ejecutar corridas de envio a SAP-PI';

// Settings.
$string['settings_connection'] = 'Conexion SAP-PI';
$string['settings_connection_desc'] = 'Endpoints de recepcion en SAP-PI. Contrato aun no confirmado con SAP-PI: se asume POST JSON con un arreglo de registros, mismo header de API Key que local_sapsync, respuesta 2xx = lote aceptado.';
$string['settings_endpoint_url'] = 'URL del endpoint de calificaciones';
$string['settings_endpoint_url_desc'] = 'URL del endpoint de recepcion de calificaciones de SAP-PI. Es especifica de cada entorno; nunca debe versionarse ni dejarse fija en codigo.';
$string['settings_completion_endpoint_url'] = 'URL del endpoint de finalizaciones';
$string['settings_completion_endpoint_url_desc'] = 'URL del endpoint de recepcion de finalizaciones de curso de SAP-PI. Se asume distinta a la de calificaciones; reutiliza el mismo API Key/header/timeout. Especifica de cada entorno; nunca debe versionarse ni dejarse fija en codigo.';
$string['settings_apikey'] = 'API Key';
$string['settings_apikey_desc'] = 'API Key usada para autenticarse contra SAP-PI (compartida por ambos endpoints). Se guarda cifrada y nunca se escribe en los logs.';
$string['settings_apikey_header'] = 'Nombre del header de la API Key';
$string['settings_apikey_header_desc'] = 'Nombre del header HTTP usado para enviar la API Key.';
$string['settings_timeout'] = 'Timeout HTTP (segundos)';
$string['settings_timeout_desc'] = 'Tiempo maximo de espera para la peticion a SAP-PI, en segundos.';

$string['settings_batch'] = 'Envio por lotes';
$string['settings_batch_size'] = 'Tamano de lote';
$string['settings_batch_size_desc'] = 'Numero de registros enviados por cada llamada a SAP-PI.';
$string['settings_max_attempts'] = 'Maximo de intentos';
$string['settings_max_attempts_desc'] = 'Numero maximo de intentos antes de dejar de reintentar el envio de un registro y reportarlo como fallo permanente.';

$string['settings_notifications'] = 'Notificaciones';
$string['settings_notify_users'] = 'Notificar en caso de fallo (usuarios)';
$string['settings_notify_users_desc'] = 'Nombres de usuario (separados por coma) de los administradores a notificar por mensaje/correo de Moodle cuando una corrida falla.';

// Tipos de cola.
$string['queuetype_grade'] = 'Calificaciones';
$string['queuetype_completion'] = 'Finalizaciones de curso';

// Index / acciones.
$string['dryrunbutton'] = 'Vista previa (dry-run)';
$string['sendbutton'] = 'Enviar ahora';
$string['confirmsend'] = 'Esto enviara a SAP-PI los registros pendientes de "{$a}". ¿Continuar?';
$string['dryrundone'] = 'Vista previa terminada. Revisa el resumen en el historial de abajo.';
$string['sendqueued'] = 'Envio encolado. Se ejecutara en segundo plano en la proxima corrida del cron.';
$string['history'] = 'Historial de corridas';
$string['nohistory'] = 'Todavia no hay corridas de envio.';
$string['history_started'] = 'Inicio';
$string['history_queuetype'] = 'Tipo';
$string['history_trigger'] = 'Origen';
$string['history_mode'] = 'Modo';
$string['history_status'] = 'Estado';
$string['history_pending'] = 'Pendientes';
$string['history_sent'] = 'Enviados';
$string['history_skipped'] = 'Omitidos';
$string['history_errors'] = 'Errores';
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

// Eventos.
$string['event_report_completed'] = 'Reporte a SAP-PI completado';
$string['event_report_failed'] = 'Reporte a SAP-PI fallido';

// Errores.
$string['errorconcurrentrun'] = 'Ya hay otra corrida de envio en curso para esta cola.';
$string['errormissingidnumber'] = 'El usuario no tiene idnumber (idEmpleado); no se puede correlacionar con SAP-PI.';
$string['errormaxattempts'] = 'Se alcanzo el maximo de {$a} intentos. El envio se detuvo para este registro; requiere revision manual.';
$string['sapreporterror_auth'] = 'SAP-PI rechazo la API Key (401/403). La corrida se aborto.';
$string['sapreporterror_config'] = 'La URL del endpoint de SAP-PI no esta configurada para esta cola.';
$string['sapreporterror_network'] = 'No se pudo conectar con SAP-PI (error de red) despues de todos los reintentos.';
$string['sapreporterror_http'] = 'SAP-PI devolvio un error HTTP despues de todos los reintentos.';
$string['sapreporterror_json'] = 'SAP-PI devolvio una respuesta invalida.';

// Privacidad.
$string['privacy:metadata:local_sapreport_grade'] = 'Cola/espejo de la ultima calificacion final de curso conocida por empleado, y su estado de envio a SAP-PI.';
$string['privacy:metadata:local_sapreport_grade:idempleado'] = 'idEmpleado de SAP (clave de correlacion)';
$string['privacy:metadata:local_sapreport_grade:courseid'] = 'Curso calificado';
$string['privacy:metadata:local_sapreport_grade:finalgrade'] = 'Calificacion final';
$string['privacy:metadata:local_sapreport_grade:timegraded'] = 'Fecha de la calificacion';
$string['privacy:metadata:local_sapreport_grade:status'] = 'Estado de envio a SAP-PI';
$string['privacy:metadata:local_sapreport_completion'] = 'Cola/espejo de la ultima finalizacion de curso conocida por empleado, y su estado de envio a SAP-PI.';
$string['privacy:metadata:local_sapreport_completion:idempleado'] = 'idEmpleado de SAP (clave de correlacion)';
$string['privacy:metadata:local_sapreport_completion:courseid'] = 'Curso finalizado';
$string['privacy:metadata:local_sapreport_completion:timecompleted'] = 'Fecha de finalizacion';
$string['privacy:metadata:local_sapreport_completion:status'] = 'Estado de envio a SAP-PI';
$string['privacy:metadata:sap_pi'] = 'La calificacion final y la fecha de finalizacion de curso del empleado se envian a las APIs de recepcion de SAP-PI para actualizar su expediente de capacitacion.';
$string['privacy:metadata:sap_pi:idEmpleado'] = 'idEmpleado de SAP';
$string['privacy:metadata:sap_pi:idCurso'] = 'Identificador del curso';
$string['privacy:metadata:sap_pi:calificacionFinal'] = 'Calificacion final';
$string['privacy:metadata:sap_pi:fechaCalificacion'] = 'Fecha de la calificacion';
$string['privacy:metadata:sap_pi:fechaFinalizacion'] = 'Fecha de finalizacion del curso';
