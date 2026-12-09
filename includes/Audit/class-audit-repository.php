<?php
/**
 * Data access for accessibility audit results.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CRUD for the custom audit-results table.
 */
class AuditRepository {

	/**
	 * Schema version — bump when the table structure changes.
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Unprefixed table slug.
	 */
	const TABLE = 'oversight_a11y_scans';

	/**
	 * Fully-prefixed table name.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Insert a scan result.
	 *
	 * @param array $data {
	 *     Scan data.
	 *
	 *     @type string $url             Scanned URL.
	 *     @type string $page_title      Page title.
	 *     @type int    $total_violations Total violations.
	 *     @type int    $total_serious   Serious+critical count.
	 *     @type array  $summary         Counts by impact.
	 *     @type array  $violations      Full violations payload.
	 * }
	 * @return int|false Inserted row ID, or false on failure.
	 */
	public static function insert( array $data ) {
		global $wpdb;

		$row = array(
			'url'              => isset( $data['url'] ) ? esc_url_raw( $data['url'] ) : '',
			'page_title'       => isset( $data['page_title'] ) ? sanitize_text_field( $data['page_title'] ) : '',
			'scanned_by'       => get_current_user_id(),
			'total_violations' => isset( $data['total_violations'] ) ? absint( $data['total_violations'] ) : 0,
			'total_serious'    => isset( $data['total_serious'] ) ? absint( $data['total_serious'] ) : 0,
			'summary'          => wp_json_encode( isset( $data['summary'] ) ? $data['summary'] : array() ),
			'violations'       => wp_json_encode( isset( $data['violations'] ) ? $data['violations'] : array() ),
			'status'           => 'open',
			'scanned_at'       => current_time( 'mysql' ),
		);

		$ok = $wpdb->insert( self::table_name(), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return $ok ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Get a single scan by ID.
	 *
	 * @param int $id Scan ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = self::table_name();
		// The table name is $wpdb->prefix + a constant; %i needs WordPress 6.2.
		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		return $row ? self::decode( $row ) : null;
	}

	/**
	 * Get the most recent scans.
	 *
	 * @param int $limit Maximum rows.
	 * @return array[] Array of decoded rows.
	 */
	public static function recent( $limit = 50 ) {
		global $wpdb;
		$table = self::table_name();
		// The table name is $wpdb->prefix + a constant; %i needs WordPress 6.2.
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB
			$wpdb->prepare( "SELECT * FROM {$table} ORDER BY scanned_at DESC LIMIT %d", absint( $limit ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		return array_map( array( __CLASS__, 'decode' ), $rows ?: array() );
	}

	/**
	 * Update the remediation status of a scan.
	 *
	 * @param int    $id     Scan ID.
	 * @param string $status open | in_progress | resolved.
	 * @return bool
	 */
	public static function set_status( $id, $status ) {
		global $wpdb;
		$allowed = array( 'open', 'in_progress', 'resolved' );
		if ( ! in_array( $status, $allowed, true ) ) {
			return false;
		}
		return (bool) $wpdb->update( // phpcs:ignore WordPress.DB
			self::table_name(),
			array( 'status' => $status ),
			array( 'id' => absint( $id ) )
		);
	}

	/**
	 * Delete a scan.
	 *
	 * @param int $id Scan ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( self::table_name(), array( 'id' => absint( $id ) ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Decode JSON columns on a raw row.
	 *
	 * @param array $row Raw DB row.
	 * @return array
	 */
	protected static function decode( array $row ) {
		$row['summary']    = isset( $row['summary'] ) ? json_decode( $row['summary'], true ) : array();
		$row['violations'] = isset( $row['violations'] ) ? json_decode( $row['violations'], true ) : array();
		return $row;
	}
}
