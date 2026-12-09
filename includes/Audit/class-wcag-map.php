<?php
/**
 * Maps axe-core rule tags / WCAG success criteria to human-readable,
 * translatable references, including IS 5568 notes.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Static lookup helpers for WCAG 2.0 success criteria.
 */
class WcagMap {

	/**
	 * WCAG 2.0 Level A/AA success criteria relevant to IS 5568 Part 1.
	 *
	 * Keyed by success-criterion number. Each entry has a translated title,
	 * the conformance level, and an optional IS 5568 note where the Israeli
	 * standard adjusts the WCAG level.
	 *
	 * @return array
	 */
	public static function criteria() {
		return array(
			'1.1.1' => array( 'level' => 'A',  'title' => __( 'Non-text Content', 'oversight-accessibility' ) ),
			'1.2.1' => array( 'level' => 'A',  'title' => __( 'Audio-only and Video-only', 'oversight-accessibility' ) ),
			'1.2.2' => array( 'level' => 'A',  'title' => __( 'Captions (Prerecorded)', 'oversight-accessibility' ) ),
			'1.2.3' => array( 'level' => 'A',  'title' => __( 'Audio Description or Media Alternative', 'oversight-accessibility' ) ),
			'1.2.4' => array( 'level' => 'AA', 'title' => __( 'Captions (Live)', 'oversight-accessibility' ), 'is5568' => __( 'The Israeli standard sets a different level', 'oversight-accessibility' ) ),
			'1.2.5' => array( 'level' => 'AA', 'title' => __( 'Audio Description (Prerecorded)', 'oversight-accessibility' ), 'is5568' => __( 'The Israeli standard sets a different level', 'oversight-accessibility' ) ),
			'1.3.1' => array( 'level' => 'A',  'title' => __( 'Info and Relationships', 'oversight-accessibility' ) ),
			'1.3.2' => array( 'level' => 'A',  'title' => __( 'Meaningful Sequence', 'oversight-accessibility' ) ),
			'1.3.3' => array( 'level' => 'A',  'title' => __( 'Sensory Characteristics', 'oversight-accessibility' ) ),
			'1.4.1' => array( 'level' => 'A',  'title' => __( 'Use of Color', 'oversight-accessibility' ) ),
			'1.4.2' => array( 'level' => 'A',  'title' => __( 'Audio Control', 'oversight-accessibility' ) ),
			'1.4.3' => array( 'level' => 'AA', 'title' => __( 'Contrast (Minimum)', 'oversight-accessibility' ) ),
			'1.4.4' => array( 'level' => 'AA', 'title' => __( 'Resize Text', 'oversight-accessibility' ) ),
			'1.4.5' => array( 'level' => 'AA', 'title' => __( 'Images of Text', 'oversight-accessibility' ) ),
			'2.1.1' => array( 'level' => 'A',  'title' => __( 'Keyboard', 'oversight-accessibility' ) ),
			'2.1.2' => array( 'level' => 'A',  'title' => __( 'No Keyboard Trap', 'oversight-accessibility' ) ),
			'2.2.1' => array( 'level' => 'A',  'title' => __( 'Timing Adjustable', 'oversight-accessibility' ) ),
			'2.2.2' => array( 'level' => 'A',  'title' => __( 'Pause, Stop, Hide', 'oversight-accessibility' ) ),
			'2.3.1' => array( 'level' => 'A',  'title' => __( 'Three Flashes or Below Threshold', 'oversight-accessibility' ) ),
			'2.4.1' => array( 'level' => 'A',  'title' => __( 'Bypass Blocks', 'oversight-accessibility' ) ),
			'2.4.2' => array( 'level' => 'A',  'title' => __( 'Page Titled', 'oversight-accessibility' ) ),
			'2.4.3' => array( 'level' => 'A',  'title' => __( 'Focus Order', 'oversight-accessibility' ) ),
			'2.4.4' => array( 'level' => 'A',  'title' => __( 'Link Purpose (In Context)', 'oversight-accessibility' ) ),
			'2.4.5' => array( 'level' => 'AA', 'title' => __( 'Multiple Ways', 'oversight-accessibility' ) ),
			'2.4.6' => array( 'level' => 'AA', 'title' => __( 'Headings and Labels', 'oversight-accessibility' ) ),
			'2.4.7' => array( 'level' => 'AA', 'title' => __( 'Focus Visible', 'oversight-accessibility' ) ),
			'2.4.10'=> array( 'level' => 'AA', 'title' => __( 'Section Headings', 'oversight-accessibility' ), 'is5568' => __( 'The Israeli standard sets a different level', 'oversight-accessibility' ) ),
			'3.1.1' => array( 'level' => 'A',  'title' => __( 'Language of Page', 'oversight-accessibility' ) ),
			'3.1.2' => array( 'level' => 'AA', 'title' => __( 'Language of Parts', 'oversight-accessibility' ), 'is5568' => __( 'The Israeli standard sets a different level', 'oversight-accessibility' ) ),
			'3.2.1' => array( 'level' => 'A',  'title' => __( 'On Focus', 'oversight-accessibility' ) ),
			'3.2.2' => array( 'level' => 'A',  'title' => __( 'On Input', 'oversight-accessibility' ) ),
			'3.2.3' => array( 'level' => 'AA', 'title' => __( 'Consistent Navigation', 'oversight-accessibility' ) ),
			'3.2.4' => array( 'level' => 'AA', 'title' => __( 'Consistent Identification', 'oversight-accessibility' ) ),
			'3.3.1' => array( 'level' => 'A',  'title' => __( 'Error Identification', 'oversight-accessibility' ) ),
			'3.3.2' => array( 'level' => 'A',  'title' => __( 'Labels or Instructions', 'oversight-accessibility' ) ),
			'3.3.3' => array( 'level' => 'AA', 'title' => __( 'Error Suggestion', 'oversight-accessibility' ) ),
			'3.3.4' => array( 'level' => 'AA', 'title' => __( 'Error Prevention (Legal, Financial)', 'oversight-accessibility' ) ),
			'4.1.1' => array( 'level' => 'A',  'title' => __( 'Parsing', 'oversight-accessibility' ) ),
			'4.1.2' => array( 'level' => 'A',  'title' => __( 'Name, Role, Value', 'oversight-accessibility' ) ),
		);
	}

	/**
	 * Extract WCAG success-criterion numbers from a set of axe-core tags.
	 *
	 * axe-core encodes criteria as tags like "wcag111", "wcag143", "wcag2aa".
	 *
	 * @param array $tags axe-core rule tags.
	 * @return string[] Success-criterion numbers (e.g. ["1.1.1"]).
	 */
	public static function criteria_from_tags( array $tags ) {
		$found = array();
		foreach ( $tags as $tag ) {
			if ( preg_match( '/^wcag(\d)(\d)(\d+)$/', $tag, $m ) ) {
				$found[] = $m[1] . '.' . $m[2] . '.' . ltrim( $m[3], '0' );
			}
		}
		return array_values( array_unique( $found ) );
	}

	/**
	 * Build a display label for a success criterion.
	 *
	 * @param string $sc Success-criterion number.
	 * @return string
	 */
	public static function label( $sc ) {
		$all = self::criteria();
		if ( ! isset( $all[ $sc ] ) ) {
			return $sc;
		}
		$entry = $all[ $sc ];
		/* translators: 1: success-criterion number, 2: criterion title, 3: conformance level (A or AA). */
		return sprintf( __( '%1$s %2$s (Level %3$s)', 'oversight-accessibility' ), $sc, $entry['title'], $entry['level'] );
	}
}
