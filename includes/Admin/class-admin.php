<?php
/**
 * Admin bootstrap: menus, assets, and page routing.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Admin;

use Oversight\Accessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the admin menu, enqueues assets, and dispatches page views.
 */
class Admin {

	/**
	 * Capability required to manage the plugin.
	 */
	const CAP = 'manage_options';

	/**
	 * Top-level menu slug.
	 */
	const MENU_SLUG = 'oversight-a11y';

	/**
	 * Settings handler.
	 *
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Statement admin handler.
	 *
	 * @var StatementAdmin
	 */
	protected $statement;

	/**
	 * Audit admin handler.
	 *
	 * @var AuditAdmin
	 */
	protected $audit;

	/**
	 * Image Alt Manager admin handler.
	 *
	 * @var AltsAdmin
	 */
	protected $alts;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings  = new Settings();
		$this->statement = new StatementAdmin();
		$this->audit     = new AuditAdmin();
		$this->alts      = new AltsAdmin();
	}

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . OVERSIGHT_A11Y_BASENAME, array( $this, 'action_links' ) );

		// Form/action handlers.
		$this->settings->register();
		$this->statement->register();
		$this->audit->register();
		$this->alts->register();
	}

	/**
	 * Add the admin menu and subpages.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Accessibility', 'oversight-accessibility' ),
			__( 'Accessibility', 'oversight-accessibility' ),
			self::CAP,
			self::MENU_SLUG,
			array( $this->settings, 'render' ),
			'dashicons-universal-access-alt',
			81
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'oversight-accessibility' ),
			__( 'Settings', 'oversight-accessibility' ),
			self::CAP,
			self::MENU_SLUG,
			array( $this->settings, 'render' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Accessibility Statement', 'oversight-accessibility' ),
			__( 'Statement', 'oversight-accessibility' ),
			self::CAP,
			self::MENU_SLUG . '-statement',
			array( $this->statement, 'render' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Image Alts', 'oversight-accessibility' ),
			__( 'Image Alts', 'oversight-accessibility' ),
			self::CAP,
			self::MENU_SLUG . '-alts',
			array( $this->alts, 'render' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Accessibility Audit', 'oversight-accessibility' ),
			__( 'Audit', 'oversight-accessibility' ),
			self::CAP,
			self::MENU_SLUG . '-audit',
			array( $this->audit, 'render' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'About', 'oversight-accessibility' ),
			__( 'About', 'oversight-accessibility' ),
			self::CAP,
			self::MENU_SLUG . '-about',
			array( $this, 'render_about' )
		);
	}

	/**
	 * Enqueue admin CSS/JS only on the plugin's own pages.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, self::MENU_SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'oversight-a11y-admin',
			OVERSIGHT_A11Y_URL . 'assets/css/admin.css',
			array(),
			OVERSIGHT_A11Y_VERSION
		);

		// Audit page needs axe-core + the runner.
		if ( false !== strpos( $hook, self::MENU_SLUG . '-audit' ) ) {
			// axe-core is injected INTO the scan iframe (same realm) by audit.js,
			// so it is not enqueued on the admin page itself — we only pass its URL.
			wp_enqueue_script(
				'oversight-a11y-audit',
				OVERSIGHT_A11Y_URL . 'assets/js/audit.js',
				array(),
				OVERSIGHT_A11Y_VERSION,
				true
			);
			wp_localize_script(
				'oversight-a11y-audit',
				'OversightA11yAudit',
				array(
					'restUrl' => esc_url_raw( rest_url( OVERSIGHT_A11Y_REST_NAMESPACE . '/scan' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
					'homeUrl' => home_url( '/' ),
					'axeSrc'  => esc_url_raw( OVERSIGHT_A11Y_URL . 'assets/vendor/axe.min.js' ),
					'i18n'    => array(
						'scanning'     => __( 'Scanning…', 'oversight-accessibility' ),
						'error'        => __( 'Scan failed. Please try again.', 'oversight-accessibility' ),
						'saved'        => __( 'Scan saved.', 'oversight-accessibility' ),
						'sameOrigin'   => __( 'The URL must be on this site (same origin).', 'oversight-accessibility' ),
						'crossOrigin'  => __( 'Could not access the page (cross-origin).', 'oversight-accessibility' ),
						'loadFailed'   => __( 'Could not load the page.', 'oversight-accessibility' ),
						'violations'   => __( 'Violations', 'oversight-accessibility' ),
						'critical'     => _x( 'Critical', 'issue impact', 'oversight-accessibility' ),
						'serious'      => _x( 'Serious', 'issue impact', 'oversight-accessibility' ),
						'moderate'     => _x( 'Moderate', 'issue impact', 'oversight-accessibility' ),
						'minor'        => _x( 'Minor', 'issue impact', 'oversight-accessibility' ),
						'passed'       => __( 'Passed checks', 'oversight-accessibility' ),
						/* translators: %d: number of page elements affected by an issue. */
						'elements'     => __( '%d element(s)', 'oversight-accessibility' ),
						'noViolations' => __( 'No WCAG 2.0 A/AA violations detected by the automated scan. Manual testing is still required.', 'oversight-accessibility' ),
					),
				)
			);
		}

		// Image Alt Manager page needs its inline-save script.
		if ( false !== strpos( $hook, self::MENU_SLUG . '-alts' ) ) {
			wp_enqueue_script(
				'oversight-a11y-alts',
				OVERSIGHT_A11Y_URL . 'assets/js/alts-admin.js',
				array(),
				OVERSIGHT_A11Y_VERSION,
				true
			);
			wp_localize_script(
				'oversight-a11y-alts',
				'OversightA11yAlts',
				array(
					'restUrl' => esc_url_raw( rest_url( OVERSIGHT_A11Y_REST_NAMESPACE . '/alt' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
					'i18n'    => array(
						'saved'   => __( 'Saved ✓', 'oversight-accessibility' ),
						'error'   => __( 'Save failed. Please try again.', 'oversight-accessibility' ),
						'missing' => __( 'Missing', 'oversight-accessibility' ),
						'done'    => __( 'Has description', 'oversight-accessibility' ),
					),
				)
			);
		}

		wp_enqueue_script(
			'oversight-a11y-admin',
			OVERSIGHT_A11Y_URL . 'assets/js/admin.js',
			array(),
			OVERSIGHT_A11Y_VERSION,
			true
		);
	}

	/**
	 * Add a "Settings" link on the Plugins list row.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url  = admin_url( 'admin.php?page=' . self::MENU_SLUG );
		$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'oversight-accessibility' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	/**
	 * Render the About page (copyright + legal disclaimer).
	 *
	 * @return void
	 */
	public function render_about() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		require OVERSIGHT_A11Y_DIR . 'includes/Admin/views/about.php';
	}

	/**
	 * Helper: is the admin UI in Hebrew?
	 *
	 * @return bool
	 */
	public static function is_hebrew() {
		$lang = Options::get( 'language', 'auto' );
		if ( 'auto' === $lang ) {
			return 0 === strpos( get_locale(), 'he' );
		}
		return 'he' === $lang;
	}
}
