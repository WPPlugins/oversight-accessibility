<?php
/**
 * Front-end widget: asset enqueue + config injection + footer link.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Frontend;

use Oversight\Accessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads and configures the visitor-facing accessibility toolbar.
 */
class Frontend {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! Options::get( 'enabled' ) ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_root' ) );
		add_action( 'wp_footer', array( $this, 'render_footer_statement_link' ), 20 );
	}

	/**
	 * Enqueue widget CSS/JS with localized config.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! Options::get( 'widget.enabled' ) ) {
			return;
		}

		wp_enqueue_style(
			'oversight-a11y-widget',
			OVERSIGHT_A11Y_URL . 'assets/css/widget.css',
			array(),
			OVERSIGHT_A11Y_VERSION
		);

		if ( $this->is_rtl() ) {
			wp_enqueue_style(
				'oversight-a11y-widget-rtl',
				OVERSIGHT_A11Y_URL . 'assets/css/widget-rtl.css',
				array( 'oversight-a11y-widget' ),
				OVERSIGHT_A11Y_VERSION
			);
		}

		wp_enqueue_script(
			'oversight-a11y-widget',
			OVERSIGHT_A11Y_URL . 'assets/js/widget.js',
			array(),
			OVERSIGHT_A11Y_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script( 'oversight-a11y-widget', 'OversightA11y', $this->config() );
	}

	/**
	 * Build the config array passed to the widget script.
	 *
	 * @return array
	 */
	protected function config() {
		$widget    = Options::get( 'widget' );
		$features  = Options::get( 'features' );
		$statement = Options::get( 'statement' );
		$lang      = $this->is_rtl() ? 'he' : 'en';

		$statement_url = '';
		if ( ! empty( $statement['page_id'] ) ) {
			$statement_url = get_permalink( (int) $statement['page_id'] );
		}

		return array(
			'lang'         => $lang,
			'rtl'          => $this->is_rtl(),
			'widget'       => array(
				'position'     => $widget['position'],
				'color'        => $widget['color'],
				'icon'         => $widget['icon'],
				'buttonSize'   => (int) $widget['button_size'],
				'iconSize'     => (int) $widget['icon_size'],
				'offsetX'      => (int) $widget['offset_x'],
				'offsetY'      => (int) $widget['offset_y'],
				'showOnMobile' => (bool) $widget['show_on_mobile'],
			),
			'features'      => array_map( 'boolval', $features ),
			'statementUrl'  => $statement_url ? esc_url( $statement_url ) : '',
			'statementText' => ! empty( $statement['link_text'] ) ? $statement['link_text'] : '',
			'credit'        => $this->credit(),
			'i18n'          => $this->strings(),
		);
	}

	/**
	 * Opt-in "Powered by Oversight" credit (Settings > General, off by default).
	 *
	 * Nothing about the credit, neither its text nor its link, reaches the
	 * page unless the site owner has turned it on.
	 *
	 * @return array|false Credit label and URL, or false when the credit is off.
	 */
	protected function credit() {
		if ( ! Options::get( 'show_credit' ) ) {
			return false;
		}
		return array(
			'label' => _x( 'Powered by', 'accessibility toolbar', 'oversight-accessibility' ),
			'url'   => esc_url( OVERSIGHT_A11Y_SITE_URL ),
		);
	}

	/**
	 * Localized UI strings for the widget.
	 *
	 * Translated through the plugin text domain, so the toolbar follows the
	 * plugin language setting (see I18n) like the rest of the plugin.
	 *
	 * @return array
	 */
	protected function strings() {
		return array(
			'title'            => _x( 'Accessibility menu', 'accessibility toolbar', 'oversight-accessibility' ),
			'open'             => _x( 'Open accessibility menu', 'accessibility toolbar', 'oversight-accessibility' ),
			'close'            => _x( 'Close', 'accessibility toolbar', 'oversight-accessibility' ),
			'reset'            => _x( 'Reset settings', 'accessibility toolbar', 'oversight-accessibility' ),
			// Sliders.
			'fontSize'         => _x( 'Text size', 'accessibility toolbar', 'oversight-accessibility' ),
			'wordSpacing'      => _x( 'Word spacing', 'accessibility toolbar', 'oversight-accessibility' ),
			'letterSpacing'    => _x( 'Letter spacing', 'accessibility toolbar', 'oversight-accessibility' ),
			'lineSpacing'      => _x( 'Line spacing', 'accessibility toolbar', 'oversight-accessibility' ),
			'sizeDecrease'     => _x( 'Decrease text', 'accessibility toolbar', 'oversight-accessibility' ),
			'sizeReset'        => _x( 'Reset size', 'accessibility toolbar', 'oversight-accessibility' ),
			'sizeIncrease'     => _x( 'Increase text', 'accessibility toolbar', 'oversight-accessibility' ),
			'spacingDecrease'  => _x( 'Decrease spacing', 'accessibility toolbar', 'oversight-accessibility' ),
			'spacingReset'     => _x( 'Reset spacing', 'accessibility toolbar', 'oversight-accessibility' ),
			'spacingIncrease'  => _x( 'Increase spacing', 'accessibility toolbar', 'oversight-accessibility' ),
			// Color / contrast.
			'grayscale'        => _x( 'Grayscale', 'accessibility toolbar', 'oversight-accessibility' ),
			'monochrome'       => _x( 'Black & white', 'accessibility toolbar', 'oversight-accessibility' ),
			'invertColors'     => _x( 'Invert colors', 'accessibility toolbar', 'oversight-accessibility' ),
			'highContrast'     => _x( 'High contrast', 'accessibility toolbar', 'oversight-accessibility' ),
			'darkMode'         => _x( 'Dark mode', 'accessibility toolbar', 'oversight-accessibility' ),
			'lightMode'        => _x( 'Light mode', 'accessibility toolbar', 'oversight-accessibility' ),
			// Reading / navigation.
			'highlightLinks'   => _x( 'Highlight links', 'accessibility toolbar', 'oversight-accessibility' ),
			'highlightTitles'  => _x( 'Highlight headings', 'accessibility toolbar', 'oversight-accessibility' ),
			'readableFont'     => _x( 'Readable font', 'accessibility toolbar', 'oversight-accessibility' ),
			'hideImages'       => _x( 'Hide images', 'accessibility toolbar', 'oversight-accessibility' ),
			'imageAltHover'    => _x( 'Image description on hover', 'accessibility toolbar', 'oversight-accessibility' ),
			'imageAltShow'     => _x( 'Show image descriptions', 'accessibility toolbar', 'oversight-accessibility' ),
			'altNone'          => _x( 'No image description', 'accessibility toolbar', 'oversight-accessibility' ),
			'stopAnimations'   => _x( 'Stop animations', 'accessibility toolbar', 'oversight-accessibility' ),
			'readingGuide'     => _x( 'Reading guide', 'accessibility toolbar', 'oversight-accessibility' ),
			'cursorLight'      => _x( 'Large cursor (light)', 'accessibility toolbar', 'oversight-accessibility' ),
			'cursorDark'       => _x( 'Large cursor (dark)', 'accessibility toolbar', 'oversight-accessibility' ),
			'readAloud'        => _x( 'Read aloud', 'accessibility toolbar', 'oversight-accessibility' ),
			'screenReaderMode' => _x( 'Screen reader', 'accessibility toolbar', 'oversight-accessibility' ),
			'screenReader'     => _x( 'Screen-reader adaptation', 'accessibility toolbar', 'oversight-accessibility' ),
			'keyboardNav'      => _x( 'Keyboard navigation', 'accessibility toolbar', 'oversight-accessibility' ),
			'increase'         => _x( 'Increase', 'accessibility toolbar', 'oversight-accessibility' ),
			'decrease'         => _x( 'Decrease', 'accessibility toolbar', 'oversight-accessibility' ),
			'statement'        => _x( 'Accessibility statement', 'accessibility toolbar', 'oversight-accessibility' ),
			// Screen-reader control bar + spoken role names.
			'readerPlay'       => _x( 'Play', 'accessibility toolbar', 'oversight-accessibility' ),
			'readerPause'      => _x( 'Pause', 'accessibility toolbar', 'oversight-accessibility' ),
			'readerNext'       => _x( 'Next', 'accessibility toolbar', 'oversight-accessibility' ),
			'readerPrev'       => _x( 'Previous', 'accessibility toolbar', 'oversight-accessibility' ),
			'readerStop'       => _x( 'Stop', 'accessibility toolbar', 'oversight-accessibility' ),
			'readerFaster'     => _x( 'Faster', 'accessibility toolbar', 'oversight-accessibility' ),
			'readerSlower'     => _x( 'Slower', 'accessibility toolbar', 'oversight-accessibility' ),
			'readerClose'      => _x( 'Close reader', 'accessibility toolbar', 'oversight-accessibility' ),
			'roleHeading'      => _x( 'Heading level', 'accessibility toolbar', 'oversight-accessibility' ),
			'roleLink'         => _x( 'Link', 'accessibility toolbar', 'oversight-accessibility' ),
			'roleButton'       => _x( 'Button', 'accessibility toolbar', 'oversight-accessibility' ),
			'roleImage'        => _x( 'Image', 'accessibility toolbar', 'oversight-accessibility' ),
			'roleField'        => _x( 'Field', 'accessibility toolbar', 'oversight-accessibility' ),
			'roleListItem'     => _x( 'List item', 'accessibility toolbar', 'oversight-accessibility' ),
			'kbdHint'          => _x( 'Keyboard shortcuts active — press the key shown on each button', 'accessibility toolbar', 'oversight-accessibility' ),
		);
	}

	/**
	 * Output the root element the widget mounts into.
	 *
	 * @return void
	 */
	public function render_root() {
		if ( ! Options::get( 'widget.enabled' ) ) {
			return;
		}
		echo '<div id="oversight-a11y-root" data-oversight-a11y></div>';
	}

	/**
	 * Add a footer link to the accessibility statement, if enabled.
	 *
	 * @return void
	 */
	public function render_footer_statement_link() {
		$statement = Options::get( 'statement' );
		if ( empty( $statement['auto_footer_link'] ) || empty( $statement['page_id'] ) ) {
			return;
		}
		$url = get_permalink( (int) $statement['page_id'] );
		if ( ! $url ) {
			return;
		}
		$label = ! empty( $statement['link_text'] )
			? $statement['link_text']
			: __( 'Accessibility statement', 'oversight-accessibility' );
		printf(
			'<div class="oversight-a11y-footer-link" style="text-align:center;padding:8px;font-size:14px;"><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></div>',
			esc_url( $url ),
			esc_html( $label )
		);
	}

	/**
	 * Whether the widget should render right-to-left.
	 *
	 * @return bool
	 */
	protected function is_rtl() {
		$lang = Options::get( 'language', 'auto' );
		if ( 'auto' === $lang ) {
			return is_rtl() || 0 === strpos( get_locale(), 'he' );
		}
		return 'he' === $lang;
	}
}
