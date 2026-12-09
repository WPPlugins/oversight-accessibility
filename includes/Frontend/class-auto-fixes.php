<?php
/**
 * Automated, conservative accessibility fixes for the front end.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Frontend;

use Oversight\Accessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies safe, opt-out fixes: a skip link, html lang, focus outline (server
 * side), plus DOM-level fixes (landmarks, labels, new-window warnings) via a
 * small front-end script. Each fix is individually toggleable and defaults to
 * conservative behavior.
 */
class AutoFixes {

	/**
	 * Register hooks based on which fixes are enabled.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! Options::get( 'enabled' ) ) {
			return;
		}
		$fixes = Options::get( 'autofixes' );

		if ( ! empty( $fixes['html_lang'] ) ) {
			add_filter( 'language_attributes', array( $this, 'ensure_lang' ), 10, 1 );
		}
		if ( ! empty( $fixes['skip_link'] ) ) {
			add_action( 'wp_body_open', array( $this, 'render_skip_link' ), 1 );
		}
		if ( ! empty( $fixes['skip_link'] ) || ! empty( $fixes['focus_outline'] ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_inline_css' ) );
		}

		// DOM-level fixes handled in the browser.
		if ( $this->needs_script( $fixes ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_script' ) );
		}
	}

	/**
	 * Are any client-side fixes enabled?
	 *
	 * @param array $fixes Fix toggles.
	 * @return bool
	 */
	protected function needs_script( $fixes ) {
		$keys = array( 'aria_landmarks', 'new_window_warning', 'label_unlabeled', 'associate_labels', 'guess_image_alt' );
		foreach ( $keys as $k ) {
			if ( ! empty( $fixes[ $k ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Ensure the <html> element declares a language.
	 *
	 * @param string $output Existing language attributes string.
	 * @return string
	 */
	public function ensure_lang( $output ) {
		if ( false === strpos( $output, 'lang=' ) ) {
			$locale = get_bloginfo( 'language' );
			$locale = $locale ? $locale : 'he-IL';
			$output = trim( $output . ' lang="' . esc_attr( $locale ) . '"' );
		}
		return $output;
	}

	/**
	 * Output a "skip to content" link as the first focusable element.
	 *
	 * @return void
	 */
	public function render_skip_link() {
		printf(
			'<a class="oversight-a11y-skip-link" href="#content">%s</a>',
			esc_html__( 'Skip to main content', 'oversight-accessibility' )
		);
	}

	/**
	 * Attach small inline CSS for the skip link + enforced focus outline.
	 *
	 * Uses a source-less registered style so the CSS goes through
	 * wp_add_inline_style() instead of being echoed into wp_head.
	 *
	 * @return void
	 */
	public function enqueue_inline_css() {
		$fixes = Options::get( 'autofixes' );
		$css   = '';

		if ( ! empty( $fixes['skip_link'] ) ) {
			// Hidden with the clip technique (not left:-9999px, which adds a huge
			// horizontal scroll on RTL pages). Becomes visible on keyboard focus.
			$css .= '.oversight-a11y-skip-link{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0 0 0 0);clip-path:inset(50%);border:0;white-space:nowrap;}';
			$css .= '.oversight-a11y-skip-link:focus{position:fixed;top:8px;inset-inline-start:8px;width:auto;height:auto;margin:0;padding:10px 16px;clip:auto;clip-path:none;background:#000;color:#fff;border-radius:6px;z-index:2147483001;}';
		}
		if ( ! empty( $fixes['focus_outline'] ) ) {
			$css .= 'a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible,[tabindex]:focus-visible{outline:3px solid #1d4ed8 !important;outline-offset:2px !important;}';
		}

		if ( $css ) {
			wp_register_style( 'oversight-a11y-autofix', false, array(), OVERSIGHT_A11Y_VERSION );
			wp_enqueue_style( 'oversight-a11y-autofix' );
			wp_add_inline_style( 'oversight-a11y-autofix', $css );
		}
	}

	/**
	 * Enqueue the DOM-fixes script with its config.
	 *
	 * @return void
	 */
	public function enqueue_script() {
		$fixes = Options::get( 'autofixes' );

		wp_enqueue_script(
			'oversight-a11y-autofix',
			OVERSIGHT_A11Y_URL . 'assets/js/autofixes.js',
			array(),
			OVERSIGHT_A11Y_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script(
			'oversight-a11y-autofix',
			'OversightA11yFixes',
			array(
				'fixes' => array(
					'ariaLandmarks'    => ! empty( $fixes['aria_landmarks'] ),
					'newWindowWarning' => ! empty( $fixes['new_window_warning'] ),
					'labelUnlabeled'   => ! empty( $fixes['label_unlabeled'] ),
					'associateLabels'  => ! empty( $fixes['associate_labels'] ),
					'guessImageAlt'    => ! empty( $fixes['guess_image_alt'] ),
				),
				'i18n'  => array(
					'newWindow' => __( '(opens in a new window)', 'oversight-accessibility' ),
					'search'    => __( 'Search', 'oversight-accessibility' ),
				),
			)
		);
	}
}
