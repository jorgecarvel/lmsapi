<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Post-install: crea la categoria y campos de perfil personalizados sap_*.
 *
 * @package    local_sapsync
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

function xmldb_local_sapsync_install() {
    global $DB;

    $categoryname = get_string('profilecategory', 'local_sapsync');
    $category = $DB->get_record('user_info_category', ['name' => $categoryname]);
    if (!$category) {
        $sortmax = $DB->get_field_sql('SELECT MAX(sortorder) FROM {user_info_category}');
        $category = new stdClass();
        $category->name = $categoryname;
        $category->sortorder = ((int) $sortmax) + 1;
        $category->id = $DB->insert_record('user_info_category', $category);
    }

    $fields = [
        [
            'shortname' => 'sap_puesto',
            'name' => get_string('profilefield_puesto', 'local_sapsync'),
            'visible' => 1, // Visible para el propio usuario.
        ],
        [
            'shortname' => 'sap_rfc',
            'name' => get_string('profilefield_rfc', 'local_sapsync'),
            'visible' => 0, // Dato personal, oculto (solo administracion). Ver spec 8.1.
        ],
        [
            'shortname' => 'sap_licencia',
            'name' => get_string('profilefield_licencia', 'local_sapsync'),
            'visible' => 0, // Dato personal, oculto (solo administracion).
        ],
    ];

    foreach ($fields as $index => $field) {
        if ($DB->record_exists('user_info_field', ['shortname' => $field['shortname']])) {
            continue;
        }
        $record = new stdClass();
        $record->shortname = $field['shortname'];
        $record->name = $field['name'];
        $record->datatype = 'text';
        $record->description = '';
        $record->descriptionformat = FORMAT_HTML;
        $record->categoryid = $category->id;
        $record->sortorder = $index + 1;
        $record->required = 0;
        $record->locked = 1; // Solo el plugin (o un admin) debe modificarlo, no el propio usuario.
        $record->visible = $field['visible'];
        $record->forceunique = 0;
        $record->signup = 0;
        $record->defaultdata = '';
        $record->defaultdataformat = FORMAT_HTML;
        $record->param1 = 30;
        $record->param2 = 2048;
        $record->param3 = 0;
        $DB->insert_record('user_info_field', $record);
    }
}
