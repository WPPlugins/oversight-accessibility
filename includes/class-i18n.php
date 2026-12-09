<?php
/**
 * Internationalization.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility;

use Oversight\Accessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies the plugin's "language" option to its text domain.
 *
 * All strings are English source strings under the 'oversight-accessibility'
 * text domain. The plugin ships no translation files: WordPress installs them
 * from translate.wordpress.org and loads them just in time. This class only
 * handles the plugin's language setting:
 *   he   → force Hebrew: load the he_IL file from wp-content/languages/plugins/
 *          even when the site language is not Hebrew (English if none exists)
 *   en   → force English (block any translation for this text domain)
 *   auto → follow the WordPress site / user-profile language (WordPress default)
 */
class I18n {

	/**
	 * Text domain.
	 */
	const DOMAIN = 'oversight-accessibility';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'apply_language' ), 1 );
	}

	/**
	 * Load or block translations according to the language setting.
	 *
	 * @return void
	 */
	public function apply_language() {
		$lang = Options::get( 'language', 'auto' );

		if ( 'en' === $lang ) {
			unload_textdomain( self::DOMAIN );
			add_filter( 'override_load_textdomain', array( $this, 'block_domain' ), 10, 2 );
			return;
		}

		// On a Hebrew site WordPress loads the he_IL file itself.
		if ( 'he' === $lang && 0 !== strpos( determine_locale(), 'he' ) ) {
			$this->load_hebrew();
		}
	}

	/**
	 * Skip loading any translation file for this plugin's text domain.
	 *
	 * @param bool   $override Whether to override loading.
	 * @param string $domain   Text domain being loaded.
	 * @return bool
	 */
	public function block_domain( $override, $domain ) {
		return self::DOMAIN === $domain ? true : $override;
	}

	/**
	 * Load the installed Hebrew translation (translate.wordpress.org language
	 * pack) on a site whose language is not Hebrew.
	 *
	 * @return void
	 */
	protected function load_hebrew() {
		$mofile = WP_LANG_DIR . '/plugins/' . self::DOMAIN . '-he_IL.mo';
		if ( ! is_readable( $mofile ) && ! is_readable( substr( $mofile, 0, -3 ) . '.l10n.php' ) ) {
			return;
		}
		unload_textdomain( self::DOMAIN );
		// No $locale argument: lookups use the current locale, so load into it.
		load_textdomain( self::DOMAIN, $mofile );
	}
}
