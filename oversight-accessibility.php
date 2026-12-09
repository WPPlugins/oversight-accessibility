<?php
/**
 * Plugin Name:       Oversight Accessibility
 * Description:       Makes WordPress sites more accessible toward the Israeli standard IS 5568 (WCAG 2.0 AA): a front-end accessibility toolbar, an accessibility-statement generator, automated safe fixes, and a WCAG audit/scanner. Assistive tool only — see the legal disclaimer.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Oversight
 * Author URI:        https://www.oversight.co.il/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       oversight-accessibility
 *
 * @package Oversight\Accessibility
 *
 * © Oversight. This tool assists with accessibility but Oversight is not
 * responsible for the site's legal compliance with IS 5568 or any law.
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Constants.
// ---------------------------------------------------------------------------
define( 'OVERSIGHT_A11Y_VERSION', '1.1.0' );
define( 'OVERSIGHT_A11Y_FILE', __FILE__ );
define( 'OVERSIGHT_A11Y_DIR', plugin_dir_path( __FILE__ ) );
define( 'OVERSIGHT_A11Y_URL', plugin_dir_url( __FILE__ ) );
define( 'OVERSIGHT_A11Y_BASENAME', plugin_basename( __FILE__ ) );

// Branding / legal.
define( 'OVERSIGHT_A11Y_COPYRIGHT', '© Oversight' );
define( 'OVERSIGHT_A11Y_SITE_URL', 'https://www.oversight.co.il/' );
define( 'OVERSIGHT_A11Y_REST_NAMESPACE', 'oversight-a11y/v1' );

/**
 * Simple PSR-4-style SPL autoloader for the Oversight\Accessibility namespace.
 *
 * Maps Oversight\Accessibility\Sub\ThingName to
 * includes/Sub/class-thing-name.php (WordPress file-naming convention).
 *
 * @param string $class Fully-qualified class name.
 * @return void
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'Oversight\\Accessibility\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$parts    = explode( '\\', $relative );
		$class_nm = array_pop( $parts );

		// Convert CamelCase class name to class-kebab-case.php.
		$file_name = 'class-' . strtolower( preg_replace( '/(?<!^)[A-Z]/', '-$0', $class_nm ) ) . '.php';

		$path = OVERSIGHT_A11Y_DIR . 'includes/';
		if ( ! empty( $parts ) ) {
			$path .= implode( '/', $parts ) . '/';
		}
		$path .= $file_name;

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

// ---------------------------------------------------------------------------
// Activation / deactivation.
// ---------------------------------------------------------------------------
register_activation_hook(
	__FILE__,
	array( \Oversight\Accessibility\Activator::class, 'activate' )
);
register_deactivation_hook(
	__FILE__,
	array( \Oversight\Accessibility\Deactivator::class, 'deactivate' )
);

// ---------------------------------------------------------------------------
// Boot.
// ---------------------------------------------------------------------------
add_action(
	'plugins_loaded',
	function () {
		\Oversight\Accessibility\Plugin::instance()->run();
	}
);
