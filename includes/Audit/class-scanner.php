<?php
/**
 * Normalizes raw axe-core results into the storage shape.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns an axe-core results payload into a compact, sanitized record ready to
 * persist via {@see AuditRepository}.
 */
class Scanner {

	/**
	 * Build a storage record from an axe-core results object.
	 *
	 * @param array  $axe   Decoded axe-core results (expects a `violations` array).
	 * @param string $url   Scanned URL.
	 * @param string $title Page title.
	 * @return array Record consumable by AuditRepository::insert().
	 */
	public static function build_record( array $axe, $url, $title ) {
		$violations = isset( $axe['violations'] ) && is_array( $axe['violations'] ) ? $axe['violations'] : array();

		$summary = array(
			'critical' => 0,
			'serious'  => 0,
			'moderate' => 0,
			'minor'    => 0,
		);
		$compact = array();

		foreach ( $violations as $v ) {
			$impact = isset( $v['impact'] ) ? sanitize_key( $v['impact'] ) : 'minor';
			if ( ! isset( $summary[ $impact ] ) ) {
				$impact = 'minor';
			}
			$summary[ $impact ]++;

			$compact[] = self::compact_violation( $v );
		}

		$total   = count( $violations );
		$serious = $summary['critical'] + $summary['serious'];

		return array(
			'url'              => $url,
			'page_title'       => $title,
			'total_violations' => $total,
			'total_serious'    => $serious,
			'summary'          => $summary,
			'violations'       => $compact,
		);
	}

	/**
	 * Reduce a single axe violation to the fields we display, sanitizing text.
	 *
	 * @param array $v Raw violation.
	 * @return array
	 */
	protected static function compact_violation( array $v ) {
		$nodes = array();
		if ( isset( $v['nodes'] ) && is_array( $v['nodes'] ) ) {
			foreach ( array_slice( $v['nodes'], 0, 25 ) as $node ) {
				$target = isset( $node['target'] ) ? $node['target'] : array();
				if ( is_array( $target ) ) {
					$target = array_map( 'sanitize_text_field', array_map( 'strval', $target ) );
				} else {
					$target = array( sanitize_text_field( (string) $target ) );
				}
				$nodes[] = array( 'target' => $target );
			}
		}

		return array(
			'id'          => isset( $v['id'] ) ? sanitize_text_field( $v['id'] ) : '',
			'impact'      => isset( $v['impact'] ) ? sanitize_key( $v['impact'] ) : 'minor',
			'help'        => isset( $v['help'] ) ? sanitize_text_field( $v['help'] ) : '',
			'description' => isset( $v['description'] ) ? sanitize_text_field( $v['description'] ) : '',
			'helpUrl'     => isset( $v['helpUrl'] ) ? esc_url_raw( $v['helpUrl'] ) : '',
			'tags'        => isset( $v['tags'] ) && is_array( $v['tags'] ) ? array_map( 'sanitize_text_field', $v['tags'] ) : array(),
			'nodes'       => $nodes,
		);
	}
}
