<?php
/**
 * Fired during plugin deactivation.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles deactivation. We intentionally keep data (options + audit table);
 * full cleanup happens in uninstall.php only.
 */
class Deactivator {

	/**
	 * Run on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
