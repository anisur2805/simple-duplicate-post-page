<?php
/**
 * Uninstall handler.
 *
 * @package Lightweight_Pro_Duplicator
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove plugin options.
delete_option( 'lpduplicator_settings' );

