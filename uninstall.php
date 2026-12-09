<?php
/**
 * Uninstall routine — runs when the user deletes the plugin.
 *
 * Removes all plugin data: options and the audit-results table.
 *
 * @package Oversight\Accessibility
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Remove options.
delete_option( 'oversight_a11y_settings' );
delete_option( 'oversight_a11y_db_version' );

// Leftover cache from the pre-WordPress.org private updater (<= 1.0.20).
delete_transient( 'oversight_a11y_update_info' );

// Drop the audit-results table.
// The table name is $wpdb->prefix + a constant (no user input); %i needs WordPress 6.2.
$oversight_a11y_table = $wpdb->prefix . 'oversight_a11y_scans';
$wpdb->query( "DROP TABLE IF EXISTS {$oversight_a11y_table}" ); // phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB.UnescapedDBParameter

// Note: the generated accessibility-statement page is intentionally left in
// place so a site does not silently lose a published legal page on delete.
