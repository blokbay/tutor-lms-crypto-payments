<?php
/**
 * Removes the settings of the optional chat button when the plugin is deleted, unless another active Blokbay plugin uses them.
 * Orders, enrollments and the payment settings of Tutor LMS stay untouched.
 *
 * @package Blokbay_Tutor
 * @license GPL-2.0-or-later
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-blokbay-tutor-chat.php';
Blokbay_Tutor_Chat::uninstall( WP_UNINSTALL_PLUGIN );
