<?php
/**
 * Core plugin orchestrator.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility;

use Oversight\Accessibility\Admin\Admin;
use Oversight\Accessibility\Frontend\Frontend;
use Oversight\Accessibility\Frontend\AutoFixes;
use Oversight\Accessibility\Frontend\StatementPage;
use Oversight\Accessibility\Rest\RestController;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Singleton that boots and wires together all plugin modules.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	protected static $instance = null;

	/**
	 * Whether run() has already executed.
	 *
	 * @var bool
	 */
	protected $booted = false;

	/**
	 * Get the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Boot all modules and register their hooks.
	 *
	 * @return void
	 */
	public function run() {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		// Translations.
		( new I18n() )->register();

		// Admin-only modules.
		if ( is_admin() ) {
			( new Admin() )->register();
		}

		// REST API (needed in both admin and front-end contexts).
		( new RestController() )->register();

		// Front-end modules.
		( new Frontend() )->register();
		( new AutoFixes() )->register();
		( new StatementPage() )->register();

		/**
		 * Fires after all core modules have registered their hooks.
		 * Extension point for add-ons.
		 *
		 * @param Plugin $plugin The plugin instance.
		 */
		do_action( 'oversight_a11y_loaded', $this );
	}
}
