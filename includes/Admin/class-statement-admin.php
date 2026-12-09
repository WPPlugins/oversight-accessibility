<?php
/**
 * Accessibility statement admin: form, save, and page provisioning.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Admin;

use Oversight\Accessibility\Support\Options;
use Oversight\Accessibility\Frontend\StatementPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the accessibility-statement settings and the auto-created page.
 */
class StatementAdmin {

	const ACTION = 'oversight_a11y_save_statement';
	const NONCE  = 'oversight_a11y_statement_nonce';

	/**
	 * Register the save handler.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'save' ) );
	}

	/**
	 * Render the statement admin page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}
		$statement = Options::get( 'statement' );
		$page_id   = (int) $statement['page_id'];
		$view_url  = $page_id ? get_permalink( $page_id ) : '';
		require OVERSIGHT_A11Y_DIR . 'includes/Admin/views/statement.php';
	}

	/**
	 * Save statement settings and ensure the public page exists.
	 *
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'oversight-accessibility' ) );
		}
		check_admin_referer( self::ACTION, self::NONCE );

		// Sanitized as a whole on read (keeping line breaks), then per field below.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$in    = ( isset( $_POST['statement'] ) && is_array( $_POST['statement'] ) ) ? map_deep( wp_unslash( $_POST['statement'] ), 'sanitize_textarea_field' ) : array();
		$clean = Options::all();
		$s     = $clean['statement'];

		$s['org_name']           = isset( $in['org_name'] ) ? sanitize_text_field( $in['org_name'] ) : '';
		$s['coordinator_name']   = isset( $in['coordinator_name'] ) ? sanitize_text_field( $in['coordinator_name'] ) : '';
		$s['coordinator_phone']  = isset( $in['coordinator_phone'] ) ? sanitize_text_field( $in['coordinator_phone'] ) : '';
		$s['coordinator_email']  = isset( $in['coordinator_email'] ) ? sanitize_email( $in['coordinator_email'] ) : '';
		$s['coordinator_addr']   = isset( $in['coordinator_addr'] ) ? sanitize_textarea_field( $in['coordinator_addr'] ) : '';
		$s['conformance_level']  = ( isset( $in['conformance_level'] ) && in_array( $in['conformance_level'], array( 'A', 'AA' ), true ) ) ? $in['conformance_level'] : 'AA';
		$s['last_review_date']   = isset( $in['last_review_date'] ) ? sanitize_text_field( $in['last_review_date'] ) : '';
		$s['known_limitations']  = isset( $in['known_limitations'] ) ? sanitize_textarea_field( $in['known_limitations'] ) : '';
		$s['remediation_method'] = isset( $in['remediation_method'] ) ? sanitize_textarea_field( $in['remediation_method'] ) : '';
		$s['auto_footer_link']   = ! empty( $in['auto_footer_link'] );
		$s['link_text']          = isset( $in['link_text'] ) ? sanitize_text_field( $in['link_text'] ) : '';
		$s['agreed']             = ! empty( $in['agreed'] );

		// Page source: generate the statement automatically, or use an existing page.
		$s['source'] = ( isset( $in['source'] ) && 'existing' === $in['source'] ) ? 'existing' : 'generate';

		$notice = 'true';

		if ( 'existing' === $s['source'] ) {
			$chosen = isset( $in['existing_page_id'] ) ? absint( $in['existing_page_id'] ) : 0;
			$post   = $chosen ? get_post( $chosen ) : null;
			// Only accept a real, non-trashed page.
			$s['page_id'] = ( $post && 'page' === $post->post_type && 'trash' !== $post->post_status ) ? $chosen : 0;
		} elseif ( ! $s['agreed'] ) {
			// Generating requires accepting the auto-generation disclaimer.
			$notice = 'agree';
		} else {
			// Provision or update the auto-generated statement page.
			$s['page_id'] = $this->ensure_page( (int) $s['page_id'] );
		}

		$clean['statement'] = $s;
		Options::update( $clean );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => Admin::MENU_SLUG . '-statement',
					'updated' => $notice,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Ensure a published page containing the statement shortcode exists.
	 *
	 * @param int $existing_id Currently stored page ID (0 if none).
	 * @return int Page ID.
	 */
	protected function ensure_page( $existing_id ) {
		// Titled in the plugin's interface language, like the statement text
		// (Hebrew on a Hebrew site, as required for Israeli sites).
		$title = __( 'Accessibility Statement', 'oversight-accessibility' );

		// Reuse the page only if it is one we generated (contains our shortcode),
		// so a customer's own page selected in "existing" mode is never hijacked.
		if ( $existing_id > 0 ) {
			$post = get_post( $existing_id );
			if ( $post && 'page' === $post->post_type && 'trash' !== $post->post_status
				&& has_shortcode( $post->post_content, StatementPage::SHORTCODE ) ) {
				if ( $title !== $post->post_title ) {
					wp_update_post(
						array(
							'ID'         => $existing_id,
							'post_title' => $title,
						)
					);
				}
				return $existing_id;
			}
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_name'    => sanitize_title( $title ),
				'post_content' => '[' . StatementPage::SHORTCODE . ']',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);

		return is_wp_error( $page_id ) ? 0 : (int) $page_id;
	}
}
