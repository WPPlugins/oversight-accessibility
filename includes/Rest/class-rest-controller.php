<?php
/**
 * REST API used by the admin screens: scan ingestion, audit/config read and
 * the Image Alt Manager.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Rest;

use Oversight\Accessibility\Support\Options;
use Oversight\Accessibility\Audit\Scanner;
use Oversight\Accessibility\Audit\AuditRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the oversight-a11y/v1 namespace and its routes.
 *
 * Every route requires a logged-in administrator (manage_options).
 */
class RestController {

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Define the routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$ns = OVERSIGHT_A11Y_REST_NAMESPACE;

		// Ingest a scan result from the admin audit runner.
		register_rest_route(
			$ns,
			'/scan',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'ingest_scan' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => array(
					'url'     => array( 'required' => true, 'type' => 'string' ),
					'title'   => array( 'required' => false, 'type' => 'string' ),
					'results' => array( 'required' => true, 'type' => 'object' ),
				),
			)
		);

		// List recent scans (dashboard read).
		register_rest_route(
			$ns,
			'/scans',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_scans' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);

		// Read current config (dashboard read).
		register_rest_route(
			$ns,
			'/config',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_config' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);

		// Save an image attachment's alt text (Image Alt Manager).
		register_rest_route(
			$ns,
			'/alt',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_alt' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => array(
					'attachment_id' => array(
						'required' => true,
						'type'     => 'integer',
					),
					'alt'           => array(
						'required' => false,
						'type'     => 'string',
						'default'  => '',
					),
				),
			)
		);
	}

	/**
	 * Permission check.
	 *
	 * Allows a logged-in administrator (cookie + nonce) only.
	 *
	 * @return bool|\WP_Error
	 */
	public function permission_check() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		return new \WP_Error(
			'oversight_a11y_forbidden',
			__( 'You are not allowed to access this endpoint.', 'oversight-accessibility' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Ingest and store a scan result.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function ingest_scan( $request ) {
		$url     = esc_url_raw( (string) $request->get_param( 'url' ) );
		$title   = sanitize_text_field( (string) $request->get_param( 'title' ) );
		$results = $request->get_param( 'results' );

		if ( ! is_array( $results ) ) {
			return new \WP_Error( 'oversight_a11y_bad_payload', __( 'Invalid results payload.', 'oversight-accessibility' ), array( 'status' => 400 ) );
		}

		$record = Scanner::build_record( $results, $url, $title );
		$id     = AuditRepository::insert( $record );

		if ( ! $id ) {
			return new \WP_Error( 'oversight_a11y_store_failed', __( 'Could not store the scan.', 'oversight-accessibility' ), array( 'status' => 500 ) );
		}

		/**
		 * Fires after a scan is stored.
		 *
		 * @param int   $id     Scan ID.
		 * @param array $record Scan record (summary + violations).
		 */
		do_action( 'oversight_a11y_scan_stored', $id, $record );

		return new \WP_REST_Response(
			array(
				'id'               => $id,
				'total_violations' => $record['total_violations'],
				'total_serious'    => $record['total_serious'],
				'summary'          => $record['summary'],
			),
			201
		);
	}

	/**
	 * Return recent scans.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function list_scans( $request ) {
		$limit = absint( $request->get_param( 'limit' ) );
		$limit = $limit ? min( $limit, 200 ) : 50;
		return new \WP_REST_Response( AuditRepository::recent( $limit ), 200 );
	}

	/**
	 * Save an image attachment's alt text.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_alt( $request ) {
		$id = absint( $request->get_param( 'attachment_id' ) );
		if ( ! $id ) {
			return new \WP_Error( 'oversight_a11y_bad_request', __( 'A valid attachment ID is required.', 'oversight-accessibility' ), array( 'status' => 400 ) );
		}

		$post = get_post( $id );
		if ( ! $post || 'attachment' !== $post->post_type || ! wp_attachment_is_image( $id ) ) {
			return new \WP_Error( 'oversight_a11y_not_found', __( 'No image attachment found for that ID.', 'oversight-accessibility' ), array( 'status' => 404 ) );
		}

		$alt = sanitize_text_field( (string) $request->get_param( 'alt' ) );
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );

		return new \WP_REST_Response(
			array(
				'id'      => $id,
				'alt'     => $alt,
				'has_alt' => ( '' !== $alt ),
			),
			200
		);
	}

	/**
	 * Return the current (non-sensitive) config.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_config() {
		$config = Options::all();
		// Drop the retired remote-reporting block if an older version stored it.
		unset( $config['remote'] );
		return new \WP_REST_Response( $config, 200 );
	}
}
