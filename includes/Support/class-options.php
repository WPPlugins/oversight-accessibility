<?php
/**
 * Typed option access and defaults.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Central registry for plugin options.
 *
 * All plugin configuration lives under a single option key (an associative
 * array) so we perform one DB read per request and keep the option surface
 * tidy. Use the typed getters/setters here rather than calling get_option()
 * directly elsewhere.
 */
class Options {

	/**
	 * Option key holding the full settings array.
	 */
	const OPTION_KEY = 'oversight_a11y_settings';

	/**
	 * Cached settings for the current request.
	 *
	 * @var array|null
	 */
	protected static $cache = null;

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		$defaults = array(
			// General.
			'enabled'            => true,
			'language'           => 'auto', // auto (follow the site language) | he | en.
			// Public "Powered by Oversight" credit in the widget and statement.
			// OFF by default — WordPress.org requires front-end credits to be opt-in.
			'show_credit'        => false,

			// Widget appearance.
			'widget'             => array(
				'enabled'        => true,
				'position'       => 'bottom-right', // bottom-right | bottom-left.
				'color'          => '#1d4ed8',
				'icon'           => 'accessibility', // accessibility | wheelchair | eye.
				'button_size'    => 56, // toggle button diameter in px.
				'icon_size'      => 42, // icon size inside the button, in px.
				'offset_x'       => 20,
				'offset_y'       => 20,
				'show_on_mobile' => true,
			),

			// Which toolbar features are available to visitors. One flag per
			// tile/slider in the widget (1:1 mapping).
			'features'           => array(
				// Sliders.
				'font_size'          => true,
				'word_spacing'       => true,
				'letter_spacing'     => true,
				'line_spacing'       => true,
				// Color / contrast tiles (grayscale/monochrome/invert are one
				// mutually-exclusive filter axis; contrast modes another).
				'grayscale'          => true,
				'monochrome'         => true,  // black & white.
				'invert_colors'      => true,
				'high_contrast'      => true,
				'dark_mode'          => false, // available, off by default.
				'light_mode'         => false,
				// Reading / navigation tiles.
				'highlight_links'    => true,
				'highlight_titles'   => true,
				'readable_font'      => true,
				'hide_images'        => true,
				'image_alt_hover'    => true,  // show image alt as a tooltip on hover.
				'image_alt_show'     => false, // show image alt as a permanent caption.
				'stop_animations'    => true,
				'reading_guide'      => true,
				'big_cursor'         => true,  // renders light + dark cursor tiles.
				'read_aloud'         => true,  // click-to-read text-to-speech.
				'screen_reader'      => true,  // full reader mode (native Web Speech API).
				'screen_reader_adapt'=> true,  // on-demand ARIA enhancements.
				'keyboard_nav'       => true,
			),

			// Automated safe fixes (conservative defaults).
			'autofixes'          => array(
				'skip_link'          => true,
				'html_lang'          => true,
				'aria_landmarks'     => true,
				'focus_outline'      => true,
				'new_window_warning' => true,
				'label_unlabeled'    => true,
				'associate_labels'   => true,
				// Risky transforms — OFF by default.
				'guess_image_alt'    => false,
			),

			// Accessibility statement.
			'statement'          => array(
				'source'             => 'generate', // generate | existing.
				'page_id'            => 0,
				'auto_footer_link'   => true,
				'link_text'          => '', // custom text for the statement link (empty = default).
				'agreed'             => false, // user accepted the auto-generation disclaimer.
				'org_name'           => '',
				'coordinator_name'   => '',
				'coordinator_phone'  => '',
				'coordinator_email'  => '',
				'coordinator_addr'   => '',
				'conformance_level'  => 'AA', // A | AA.
				'last_review_date'   => '',
				'known_limitations'  => '',
				'remediation_method' => '',
			),
		);

		/**
		 * Filter the plugin default settings.
		 *
		 * @param array $defaults Default settings array.
		 */
		return apply_filters( 'oversight_a11y_default_settings', $defaults );
	}

	/**
	 * Get the full settings array (merged with defaults).
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION_KEY, array() );
			$stored      = is_array( $stored ) ? $stored : array();
			self::$cache = self::merge_recursive( self::defaults(), $stored );
		}
		return self::$cache;
	}

	/**
	 * Get a settings value by dot-path (e.g. "widget.position").
	 *
	 * @param string $path    Dot-delimited key path.
	 * @param mixed  $default Fallback if not found.
	 * @return mixed
	 */
	public static function get( $path, $default = null ) {
		$value = self::all();
		foreach ( explode( '.', $path ) as $key ) {
			if ( is_array( $value ) && array_key_exists( $key, $value ) ) {
				$value = $value[ $key ];
			} else {
				return $default;
			}
		}
		return $value;
	}

	/**
	 * Persist the full settings array.
	 *
	 * @param array $settings Settings to store (merged with defaults).
	 * @return void
	 */
	public static function update( array $settings ) {
		$merged = self::merge_recursive( self::defaults(), $settings );
		update_option( self::OPTION_KEY, $merged );
		self::$cache = $merged;
	}

	/**
	 * Recursively merge defaults with stored values, preserving default keys.
	 *
	 * Unlike array_merge_recursive this keeps scalar overrides (does not turn
	 * them into arrays) and only recurses into associative sub-arrays.
	 *
	 * @param array $defaults Defaults.
	 * @param array $stored   Stored overrides.
	 * @return array
	 */
	protected static function merge_recursive( array $defaults, array $stored ) {
		$out = $defaults;
		foreach ( $stored as $key => $value ) {
			if ( isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) && is_array( $value ) ) {
				$out[ $key ] = self::merge_recursive( $defaults[ $key ], $value );
			} else {
				$out[ $key ] = $value;
			}
		}
		return $out;
	}

	/**
	 * Reset the request cache (useful after external updates/tests).
	 *
	 * @return void
	 */
	public static function flush_cache() {
		self::$cache = null;
	}
}
