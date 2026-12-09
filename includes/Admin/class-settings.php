<?php
/**
 * Settings page: render + save.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Admin;

use Oversight\Accessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the tabbed settings screen and persistence of general/widget/
 * feature/auto-fix options.
 */
class Settings {

	const ACTION = 'oversight_a11y_save_settings';
	const NONCE  = 'oversight_a11y_settings_nonce';

	/**
	 * Register the save handler.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'save' ) );
	}

	/**
	 * Render the settings page (tabbed).
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}

		$options = Options::all();
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tabs    = array(
			'general'   => __( 'General', 'oversight-accessibility' ),
			'widget'    => __( 'Widget', 'oversight-accessibility' ),
			'features'  => __( 'Toolbar Features', 'oversight-accessibility' ),
			'autofixes' => __( 'Automated Fixes', 'oversight-accessibility' ),
		);
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'general';
		}

		require OVERSIGHT_A11Y_DIR . 'includes/Admin/views/settings.php';
	}

	/**
	 * Persist submitted settings.
	 *
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'oversight-accessibility' ) );
		}
		check_admin_referer( self::ACTION, self::NONCE );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
		$in  = ( isset( $_POST['oversight_a11y'] ) && is_array( $_POST['oversight_a11y'] ) ) ? map_deep( wp_unslash( $_POST['oversight_a11y'] ), 'sanitize_text_field' ) : array();
		$tab = isset( $_POST['current_tab'] ) ? sanitize_key( wp_unslash( $_POST['current_tab'] ) ) : 'general';
		// phpcs:enable

		$allowed_tabs = array( 'general', 'widget', 'features', 'autofixes' );
		if ( ! in_array( $tab, $allowed_tabs, true ) ) {
			$tab = 'general';
		}

		// Start from the current stored settings and only mutate the section
		// that belongs to the submitted tab. Each tab's form posts only its
		// own fields, so touching other sections here would wipe them (missing
		// checkboxes read as "off").
		$clean = Options::all();

		switch ( $tab ) {
			case 'general':
				$clean['enabled']     = ! empty( $in['enabled'] );
				$clean['show_credit'] = ! empty( $in['show_credit'] );
				if ( isset( $in['language'] ) ) {
					$lang              = sanitize_key( $in['language'] );
					$clean['language'] = in_array( $lang, array( 'he', 'en', 'auto' ), true ) ? $lang : 'auto';
				}
				break;

			case 'widget':
				$w  = isset( $in['widget'] ) && is_array( $in['widget'] ) ? $in['widget'] : array();
				$cw = $clean['widget'];

				$cw['enabled']        = ! empty( $w['enabled'] );
				$cw['show_on_mobile'] = ! empty( $w['show_on_mobile'] );
				$cw['position']       = ( isset( $w['position'] ) && in_array( $w['position'], array( 'bottom-right', 'bottom-left' ), true ) ) ? $w['position'] : 'bottom-right';
				$cw['icon']           = ( isset( $w['icon'] ) && in_array( $w['icon'], array( 'accessibility', 'wheelchair', 'eye' ), true ) ) ? $w['icon'] : 'accessibility';
				// Numeric button + icon sizes (px), clamped to sane ranges.
				$cw['button_size']    = isset( $w['button_size'] ) ? min( 120, max( 32, absint( $w['button_size'] ) ) ) : 56;
				$cw['icon_size']      = isset( $w['icon_size'] ) ? min( 110, max( 12, absint( $w['icon_size'] ) ) ) : 42;
				$cw['color']          = isset( $w['color'] ) ? sanitize_hex_color( $w['color'] ) : '#1d4ed8';
				if ( empty( $cw['color'] ) ) {
					$cw['color'] = '#1d4ed8';
				}
				$cw['offset_x'] = isset( $w['offset_x'] ) ? max( 0, absint( $w['offset_x'] ) ) : 20;
				$cw['offset_y'] = isset( $w['offset_y'] ) ? max( 0, absint( $w['offset_y'] ) ) : 20;

				$clean['widget'] = $cw;
				break;

			case 'features':
				foreach ( array_keys( Options::defaults()['features'] ) as $key ) {
					$clean['features'][ $key ] = ! empty( $in['features'][ $key ] );
				}
				break;

			case 'autofixes':
				foreach ( array_keys( Options::defaults()['autofixes'] ) as $key ) {
					$clean['autofixes'][ $key ] = ! empty( $in['autofixes'][ $key ] );
				}
				break;
		}

		Options::update( $clean );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => Admin::MENU_SLUG,
					'tab'     => $tab,
					'updated' => 'true',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
