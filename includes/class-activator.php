<?php
/**
 * Fired during plugin activation.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility;

use Oversight\Accessibility\Support\Options;
use Oversight\Accessibility\Audit\AuditRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles activation: create the audit table and seed default options.
 */
class Activator {

	/**
	 * Run on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::create_tables();

		// Seed defaults only if not previously configured.
		if ( false === get_option( Options::OPTION_KEY, false ) ) {
			Options::update( Options::defaults() );
		}

		// Store the DB schema version so we can migrate later.
		update_option( 'oversight_a11y_db_version', AuditRepository::DB_VERSION );

		flush_rewrite_rules();
	}

	/**
	 * Create the custom audit results table via dbDelta().
	 *
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table           = AuditRepository::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		// dbDelta is picky about formatting: two spaces after PRIMARY KEY,
		// one field per line, no backticks around field names in KEY defs.
		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			url varchar(500) NOT NULL DEFAULT '',
			page_title varchar(255) NOT NULL DEFAULT '',
			scanned_by bigint(20) unsigned NOT NULL DEFAULT 0,
			total_violations int(10) unsigned NOT NULL DEFAULT 0,
			total_serious int(10) unsigned NOT NULL DEFAULT 0,
			summary longtext NULL,
			violations longtext NULL,
			status varchar(20) NOT NULL DEFAULT 'open',
			scanned_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY url (url(191)),
			KEY status (status),
			KEY scanned_at (scanned_at)
		) {$charset_collate};";

		dbDelta( $sql );
	}
}
