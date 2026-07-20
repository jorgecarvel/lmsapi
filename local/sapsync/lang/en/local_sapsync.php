<?php
// This file is part of Moodle - http://moodle.org/

/**
 * English strings for local_sapsync.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'SAP-PI employee sync';
$string['runsync'] = 'Run synchronisation';

// Capabilities.
$string['sapsync:manage'] = 'Configure the SAP-PI synchronisation plugin';
$string['sapsync:run'] = 'Run SAP-PI synchronisation jobs';

// Settings.
$string['settings_connection'] = 'SAP-PI connection';
$string['settings_endpoint_url'] = 'Endpoint URL';
$string['settings_endpoint_url_desc'] = 'SAP-PI employees endpoint URL. Environment-specific; never hardcode or version this value.';
$string['settings_apikey'] = 'API Key';
$string['settings_apikey_desc'] = 'API key used to authenticate against SAP-PI. Stored encrypted, never logged.';
$string['settings_apikey_header'] = 'API Key header name';
$string['settings_apikey_header_desc'] = 'Name of the HTTP header used to send the API key.';
$string['settings_timeout'] = 'HTTP timeout (seconds)';
$string['settings_timeout_desc'] = 'Timeout for the request to SAP-PI, in seconds.';

$string['settings_mapping'] = 'User mapping';
$string['settings_email_domain'] = 'Synthetic email domain';
$string['settings_email_domain_desc'] = 'Domain used to build a synthetic email ({idEmpleado}@domain) when correoElectronico is empty.';
$string['settings_auth_method'] = 'Authentication method';
$string['settings_auth_method_desc'] = 'Value assigned to the auth field of users created by this plugin.';
$string['settings_defaultlang'] = 'Default language';
$string['settings_defaultlang_desc'] = 'Language code assigned to users created by this plugin. Leave empty to use the site default.';
$string['settings_defaultcity'] = 'Default city';
$string['settings_defaultcity_desc'] = 'City assigned to users created by this plugin.';
$string['settings_defaultcountry'] = 'Default country';
$string['settings_defaultcountry_desc'] = 'Two-letter country code assigned to users created by this plugin (e.g. MX).';
$string['settings_suspend_missing'] = 'Suspend employees missing from the response';
$string['settings_suspend_missing_desc'] = 'If enabled, employees managed by this plugin that no longer appear in the SAP-PI response are suspended.';
$string['settings_safety_threshold'] = 'Safety threshold (%)';
$string['settings_safety_threshold_desc'] = 'Minimum percentage of currently managed employees that must be present in a new response for the run to proceed. Protects against truncated responses.';
$string['settings_batch_size'] = 'Batch size';
$string['settings_batch_size_desc'] = 'Number of employee records processed per database transaction.';

$string['settings_cohorts'] = 'Cohorts';
$string['settings_default_cohort'] = 'Default cohort';
$string['settings_default_cohort_desc'] = 'Cohort that all active employees managed by this plugin belong to.';

$string['settings_notifications'] = 'Notifications';
$string['settings_notify_users'] = 'Notify on failure (usernames)';
$string['settings_notify_users_desc'] = 'Comma-separated usernames of administrators to notify by Moodle message/email when a run fails.';

// Profile fields.
$string['profilecategory'] = 'SAP-PI';
$string['profilefield_puesto'] = 'Job title (SAP)';
$string['profilefield_rfc'] = 'RFC (SAP)';
$string['profilefield_licencia'] = 'License number (SAP)';

// Index / actions.
$string['dryrunbutton'] = 'Preview (dry-run)';
$string['syncbutton'] = 'Synchronise now';
$string['confirmsync'] = 'This will create, update and suspend real Moodle user accounts based on the latest SAP-PI data. Continue?';
$string['dryrundone'] = 'Dry-run finished. See the history below for the summary.';
$string['syncqueued'] = 'Synchronisation queued. It will run in the background on the next cron pass.';
$string['history'] = 'Run history';
$string['nohistory'] = 'No synchronisation runs yet.';
$string['history_started'] = 'Started';
$string['history_trigger'] = 'Trigger';
$string['history_mode'] = 'Mode';
$string['history_status'] = 'Status';
$string['history_created'] = 'Created';
$string['history_updated'] = 'Updated';
$string['history_suspended'] = 'Suspended';
$string['history_reactivated'] = 'Reactivated';
$string['history_errors'] = 'Errors/conflicts';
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

// Cohorts.
$string['cohortdescription'] = 'Cohort automatically managed by local_sapsync. Do not edit its membership manually.';

// Events.
$string['event_sync_completed'] = 'SAP-PI synchronisation completed';
$string['event_sync_failed'] = 'SAP-PI synchronisation failed';

// Reasons / detail messages.
$string['reasoninactive'] = 'idEstatus is different from 1 in SAP';
$string['reasonmissing'] = 'Employee no longer present in the SAP-PI response';
$string['reasonmissingnotsuspended'] = 'Employee missing from the SAP-PI response (not suspended: suspend_missing is disabled)';

// Errors.
$string['errorconcurrentrun'] = 'Another synchronisation run is already in progress.';
$string['erroremptypayload'] = 'SAP-PI returned an empty employee list. The run was aborted without making changes.';
$string['errorinvalidrecord'] = 'The record is not a valid JSON object.';
$string['errormissingfields'] = 'Missing or invalid required fields: {$a}';
$string['errorsafetyguard'] = 'Safety guard triggered: SAP-PI returned {$a->fetched} records, below the {$a->threshold}% threshold of the {$a->managed} currently managed employees. The run was aborted without suspending anyone.';
$string['errorconflict'] = 'A Moodle user not managed by this plugin already uses this username/idnumber ({$a}).';
$string['sapclienterror_auth'] = 'SAP-PI rejected the API key (401/403). The run was aborted.';
$string['sapclienterror_config'] = 'The SAP-PI endpoint URL is not configured.';
$string['sapclienterror_network'] = 'Could not connect to SAP-PI (network error) after all retries.';
$string['sapclienterror_http'] = 'SAP-PI returned an HTTP error after all retries.';
$string['sapclienterror_json'] = 'SAP-PI returned invalid JSON.';
$string['sapclienterror_payload'] = 'The SAP-PI payload is invalid.';

// Privacy.
$string['privacy:metadata:local_sapsync_emp'] = 'A local mirror of the last known state of each employee synchronised from SAP-PI, used to detect changes between runs.';
$string['privacy:metadata:local_sapsync_emp:idempleado'] = 'SAP employee id (correlation key)';
$string['privacy:metadata:local_sapsync_emp:nombre'] = 'First name';
$string['privacy:metadata:local_sapsync_emp:apellidopaterno'] = 'Last name';
$string['privacy:metadata:local_sapsync_emp:apellidomaterno'] = "Mother's last name";
$string['privacy:metadata:local_sapsync_emp:correoelectronico'] = 'Email address';
$string['privacy:metadata:local_sapsync_emp:idestatus'] = 'Employment status code';
$string['privacy:metadata:local_sapsync_emp:titulopuesto'] = 'Job title';
$string['privacy:metadata:local_sapsync_emp:rfc'] = 'RFC (tax id)';
$string['privacy:metadata:local_sapsync_emp:numerolicencia'] = 'License number';
$string['privacy:metadata:sap_pi'] = 'Employee data is fetched from the SAP-PI employees API to keep this Moodle site in sync.';
$string['privacy:metadata:sap_pi:idEmpleado'] = 'SAP employee id';
$string['privacy:metadata:sap_pi:nombre'] = 'First name';
$string['privacy:metadata:sap_pi:apellidoPaterno'] = 'Last name';
$string['privacy:metadata:sap_pi:apellidoMaterno'] = "Mother's last name";
$string['privacy:metadata:sap_pi:correoElectronico'] = 'Email address';
$string['privacy:metadata:sap_pi:rfc'] = 'RFC (tax id)';
$string['privacy:metadata:sap_pi:numeroLicencia'] = 'License number';
