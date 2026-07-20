<?php
// This file is part of Moodle - http://moodle.org/

/**
 * English strings for local_sapreport.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'SAP-PI grade and completion report';
$string['runreport'] = 'Run grade and completion report';

// Capabilities.
$string['sapreport:manage'] = 'Configure the SAP-PI report plugin';
$string['sapreport:run'] = 'Run SAP-PI report jobs';

// Settings.
$string['settings_connection'] = 'SAP-PI connection';
$string['settings_connection_desc'] = 'SAP-PI receiving endpoints. Contract not yet confirmed with SAP-PI: assumes a JSON POST with an array of records, same API key header as local_sapsync, 2xx response = batch accepted.';
$string['settings_endpoint_url'] = 'Grade endpoint URL';
$string['settings_endpoint_url_desc'] = 'SAP-PI grade receiving endpoint URL. Environment-specific; never hardcode or version this value.';
$string['settings_completion_endpoint_url'] = 'Completion endpoint URL';
$string['settings_completion_endpoint_url_desc'] = 'SAP-PI course completion receiving endpoint URL. Assumed to be different from the grade endpoint; reuses the same API key/header/timeout. Environment-specific; never hardcode or version this value.';
$string['settings_apikey'] = 'API Key';
$string['settings_apikey_desc'] = 'API key used to authenticate against SAP-PI (shared by both endpoints). Stored encrypted, never logged.';
$string['settings_apikey_header'] = 'API Key header name';
$string['settings_apikey_header_desc'] = 'Name of the HTTP header used to send the API key.';
$string['settings_timeout'] = 'HTTP timeout (seconds)';
$string['settings_timeout_desc'] = 'Timeout for the request to SAP-PI, in seconds.';

$string['settings_batch'] = 'Batch sending';
$string['settings_batch_size'] = 'Batch size';
$string['settings_batch_size_desc'] = 'Number of records sent per call to SAP-PI.';
$string['settings_max_attempts'] = 'Maximum attempts';
$string['settings_max_attempts_desc'] = 'Maximum number of attempts before a record stops being retried and is reported as a permanent failure.';

$string['settings_notifications'] = 'Notifications';
$string['settings_notify_users'] = 'Notify on failure (usernames)';
$string['settings_notify_users_desc'] = 'Comma-separated usernames of administrators to notify by Moodle message/email when a run fails.';

// Queue types.
$string['queuetype_grade'] = 'Grades';
$string['queuetype_completion'] = 'Course completions';

// Index / actions.
$string['dryrunbutton'] = 'Preview (dry-run)';
$string['sendbutton'] = 'Send now';
$string['confirmsend'] = 'This will send pending "{$a}" records to SAP-PI. Continue?';
$string['dryrundone'] = 'Dry-run finished. See the history below for the summary.';
$string['sendqueued'] = 'Send queued. It will run in the background on the next cron pass.';
$string['history'] = 'Run history';
$string['nohistory'] = 'No send runs yet.';
$string['history_started'] = 'Started';
$string['history_queuetype'] = 'Type';
$string['history_trigger'] = 'Trigger';
$string['history_mode'] = 'Mode';
$string['history_status'] = 'Status';
$string['history_pending'] = 'Pending';
$string['history_sent'] = 'Sent';
$string['history_skipped'] = 'Skipped';
$string['history_errors'] = 'Errors';
$string['history_csv'] = 'Report';

$string['mode_dryrun'] = 'Dry-run';
$string['mode_real'] = 'Real';
$string['trigger_manual_web'] = 'Manual (web)';
$string['trigger_manual_cli'] = 'Manual (CLI)';
$string['trigger_adhoc_task'] = 'Background task';
$string['status_running'] = 'Running';
$string['status_success'] = 'Success';
$string['status_aborted'] = 'Aborted';
$string['status_failed'] = 'Failed';

// Events.
$string['event_report_completed'] = 'SAP-PI report completed';
$string['event_report_failed'] = 'SAP-PI report failed';

// Errors.
$string['errorconcurrentrun'] = 'Another send run is already in progress for this queue.';
$string['errormissingidnumber'] = 'The user has no idnumber (idEmpleado); it cannot be correlated with SAP-PI.';
$string['errormaxattempts'] = 'Reached the maximum of {$a} attempts. Sending was stopped for this record; it needs manual review.';
$string['sapreporterror_auth'] = 'SAP-PI rejected the API key (401/403). The run was aborted.';
$string['sapreporterror_config'] = 'The SAP-PI endpoint URL is not configured for this queue.';
$string['sapreporterror_network'] = 'Could not connect to SAP-PI (network error) after all retries.';
$string['sapreporterror_http'] = 'SAP-PI returned an HTTP error after all retries.';
$string['sapreporterror_json'] = 'SAP-PI returned an invalid response.';

// Privacy.
$string['privacy:metadata:local_sapreport_grade'] = 'A queue/mirror of the last known final course grade per employee, and its SAP-PI send status.';
$string['privacy:metadata:local_sapreport_grade:idempleado'] = 'SAP employee id (correlation key)';
$string['privacy:metadata:local_sapreport_grade:courseid'] = 'Graded course';
$string['privacy:metadata:local_sapreport_grade:finalgrade'] = 'Final grade';
$string['privacy:metadata:local_sapreport_grade:timegraded'] = 'Date of the grade';
$string['privacy:metadata:local_sapreport_grade:status'] = 'SAP-PI send status';
$string['privacy:metadata:local_sapreport_completion'] = 'A queue/mirror of the last known course completion per employee, and its SAP-PI send status.';
$string['privacy:metadata:local_sapreport_completion:idempleado'] = 'SAP employee id (correlation key)';
$string['privacy:metadata:local_sapreport_completion:courseid'] = 'Completed course';
$string['privacy:metadata:local_sapreport_completion:timecompleted'] = 'Completion date';
$string['privacy:metadata:local_sapreport_completion:status'] = 'SAP-PI send status';
$string['privacy:metadata:sap_pi'] = "The employee's final course grade and course completion date are sent to the SAP-PI receiving APIs to update their training record.";
$string['privacy:metadata:sap_pi:idEmpleado'] = 'SAP employee id';
$string['privacy:metadata:sap_pi:idCurso'] = 'Course identifier';
$string['privacy:metadata:sap_pi:calificacionFinal'] = 'Final grade';
$string['privacy:metadata:sap_pi:fechaCalificacion'] = 'Grade date';
$string['privacy:metadata:sap_pi:fechaFinalizacion'] = 'Course completion date';
