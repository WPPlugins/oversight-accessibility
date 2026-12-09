<?php
/**
 * Accessibility audit admin: dashboard + result actions.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Admin;

use Oversight\Accessibility\Audit\AuditRepository;
use Oversight\Accessibility\Audit\WcagMap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the audit dashboard and handles per-scan actions (status/delete).
 */
class AuditAdmin {

	const ACTION = 'oversight_a11y_audit_action';
	const NONCE  = 'oversight_a11y_audit_nonce';

	/**
	 * Register handlers.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_action' ) );
	}

	/**
	 * Render the audit dashboard.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}

		$detail_id = isset( $_GET['scan'] ) ? absint( $_GET['scan'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $detail_id ) {
			$scan = AuditRepository::get( $detail_id );
			require OVERSIGHT_A11Y_DIR . 'includes/Admin/views/audit-detail.php';
			return;
		}

		$scans = AuditRepository::recent( 100 );
		require OVERSIGHT_A11Y_DIR . 'includes/Admin/views/audit.php';
	}

	/**
	 * Handle status change / delete actions on a scan.
	 *
	 * @return void
	 */
	public function handle_action() {
		if ( ! current_user_can( Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'oversight-accessibility' ) );
		}
		check_admin_referer( self::ACTION, self::NONCE );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
		$id  = isset( $_POST['scan_id'] ) ? absint( $_POST['scan_id'] ) : 0;
		$do  = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		// phpcs:enable

		if ( $id ) {
			if ( 'delete' === $do ) {
				AuditRepository::delete( $id );
			} elseif ( 'status' === $do ) {
				$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'open'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
				AuditRepository::set_status( $id, $status );
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array( 'page' => Admin::MENU_SLUG . '-audit' ),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
