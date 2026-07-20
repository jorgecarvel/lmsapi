<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Settings for local_sapsync.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {

    $settings = new admin_settingpage('local_sapsync', get_string('pluginname', 'local_sapsync'));
    $ADMIN->add('localplugins', $settings);

    // Pagina de ejecucion (dry-run / sincronizar / historial), no un formulario de settings comun.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_sapsync_run',
        get_string('runsync', 'local_sapsync'),
        new moodle_url('/local/sapsync/index.php'),
        'local/sapsync:run'
    ));

    // --- Conexion SAP-PI. ---
    $settings->add(new admin_setting_heading(
        'local_sapsync/connectionheading',
        get_string('settings_connection', 'local_sapsync'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/endpoint_url',
        get_string('settings_endpoint_url', 'local_sapsync'),
        get_string('settings_endpoint_url_desc', 'local_sapsync'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_sapsync/apikey',
        get_string('settings_apikey', 'local_sapsync'),
        get_string('settings_apikey_desc', 'local_sapsync'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/apikey_header',
        get_string('settings_apikey_header', 'local_sapsync'),
        get_string('settings_apikey_header_desc', 'local_sapsync'),
        'APIKey',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/timeout',
        get_string('settings_timeout', 'local_sapsync'),
        get_string('settings_timeout_desc', 'local_sapsync'),
        '60',
        PARAM_INT
    ));

    // --- Mapeo de usuarios. ---
    $settings->add(new admin_setting_heading(
        'local_sapsync/mappingheading',
        get_string('settings_mapping', 'local_sapsync'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/email_domain',
        get_string('settings_email_domain', 'local_sapsync'),
        get_string('settings_email_domain_desc', 'local_sapsync'),
        '',
        PARAM_HOST
    ));

    $authoptions = [];
    foreach (core_component::get_plugin_list('auth') as $authname => $unused) {
        $authoptions[$authname] = $authname;
    }
    $settings->add(new admin_setting_configselect(
        'local_sapsync/auth_method',
        get_string('settings_auth_method', 'local_sapsync'),
        get_string('settings_auth_method_desc', 'local_sapsync'),
        'manual',
        $authoptions
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/defaultlang',
        get_string('settings_defaultlang', 'local_sapsync'),
        get_string('settings_defaultlang_desc', 'local_sapsync'),
        '',
        PARAM_LANG
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/defaultcity',
        get_string('settings_defaultcity', 'local_sapsync'),
        get_string('settings_defaultcity_desc', 'local_sapsync'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/defaultcountry',
        get_string('settings_defaultcountry', 'local_sapsync'),
        get_string('settings_defaultcountry_desc', 'local_sapsync'),
        '',
        PARAM_ALPHA
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_sapsync/suspend_missing',
        get_string('settings_suspend_missing', 'local_sapsync'),
        get_string('settings_suspend_missing_desc', 'local_sapsync'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/safety_threshold',
        get_string('settings_safety_threshold', 'local_sapsync'),
        get_string('settings_safety_threshold_desc', 'local_sapsync'),
        '50',
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/batch_size',
        get_string('settings_batch_size', 'local_sapsync'),
        get_string('settings_batch_size_desc', 'local_sapsync'),
        '200',
        PARAM_INT
    ));

    // --- Cohortes. ---
    $settings->add(new admin_setting_heading(
        'local_sapsync/cohortheading',
        get_string('settings_cohorts', 'local_sapsync'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/default_cohort',
        get_string('settings_default_cohort', 'local_sapsync'),
        get_string('settings_default_cohort_desc', 'local_sapsync'),
        'Empleados SAP',
        PARAM_TEXT
    ));

    // --- Notificaciones. ---
    $settings->add(new admin_setting_heading(
        'local_sapsync/notifheading',
        get_string('settings_notifications', 'local_sapsync'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapsync/notify_users',
        get_string('settings_notify_users', 'local_sapsync'),
        get_string('settings_notify_users_desc', 'local_sapsync'),
        '',
        PARAM_TEXT
    ));
}
