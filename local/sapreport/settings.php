<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Settings for local_sapreport.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {

    $settings = new admin_settingpage('local_sapreport', get_string('pluginname', 'local_sapreport'));
    $ADMIN->add('localplugins', $settings);

    // Pagina de ejecucion (dry-run / enviar / historial), no un formulario de settings comun.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_sapreport_run',
        get_string('runreport', 'local_sapreport'),
        new moodle_url('/local/sapreport/index.php'),
        'local/sapreport:run'
    ));

    // --- Conexion SAP-PI. ---
    $settings->add(new admin_setting_heading(
        'local_sapreport/connectionheading',
        get_string('settings_connection', 'local_sapreport'),
        get_string('settings_connection_desc', 'local_sapreport')
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapreport/report_endpoint_url',
        get_string('settings_endpoint_url', 'local_sapreport'),
        get_string('settings_endpoint_url_desc', 'local_sapreport'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_sapreport/report_apikey',
        get_string('settings_apikey', 'local_sapreport'),
        get_string('settings_apikey_desc', 'local_sapreport'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapreport/report_apikey_header',
        get_string('settings_apikey_header', 'local_sapreport'),
        get_string('settings_apikey_header_desc', 'local_sapreport'),
        'APIKey',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapreport/report_timeout',
        get_string('settings_timeout', 'local_sapreport'),
        get_string('settings_timeout_desc', 'local_sapreport'),
        '60',
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapreport/completion_endpoint_url',
        get_string('settings_completion_endpoint_url', 'local_sapreport'),
        get_string('settings_completion_endpoint_url_desc', 'local_sapreport'),
        '',
        PARAM_URL
    ));

    // --- Envio por lotes. ---
    $settings->add(new admin_setting_heading(
        'local_sapreport/batchheading',
        get_string('settings_batch', 'local_sapreport'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapreport/batch_size',
        get_string('settings_batch_size', 'local_sapreport'),
        get_string('settings_batch_size_desc', 'local_sapreport'),
        '200',
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapreport/max_attempts',
        get_string('settings_max_attempts', 'local_sapreport'),
        get_string('settings_max_attempts_desc', 'local_sapreport'),
        '5',
        PARAM_INT
    ));

    // --- Notificaciones. ---
    $settings->add(new admin_setting_heading(
        'local_sapreport/notifheading',
        get_string('settings_notifications', 'local_sapreport'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_sapreport/notify_users',
        get_string('settings_notify_users', 'local_sapreport'),
        get_string('settings_notify_users_desc', 'local_sapreport'),
        '',
        PARAM_TEXT
    ));
}
