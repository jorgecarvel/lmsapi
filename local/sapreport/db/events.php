<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Observers de eventos para local_sapreport.
 *
 * @package    local_sapreport
 * @copyright  2026 CERSAP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\user_graded',
        'callback' => '\local_sapreport\observer::grade_updated',
    ],
    [
        'eventname' => '\core\event\course_completed',
        'callback' => '\local_sapreport\observer::course_completed',
    ],
];
