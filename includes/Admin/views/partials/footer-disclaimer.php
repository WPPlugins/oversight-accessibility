<?php
/**
 * Shared admin footer: Oversight copyright + short legal disclaimer.
 *
 * @package Oversight\Accessibility
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Included from inside a class method, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$oa_link = '<a href="' . esc_url( OVERSIGHT_A11Y_SITE_URL ) . '" target="_blank" rel="noopener noreferrer">Oversight</a>';
?>
<hr />
<p class="oversight-a11y-footer description">
	<?php
	// © + linked Oversight, then the As-Is disclaimer.
	echo '© ' . $oa_link . ' &nbsp;&middot;&nbsp; '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link built with esc_url.
	esc_html_e( 'The plugin is provided As-Is, without any warranty or undertaking. Oversight is in no way responsible for the site\'s compliance with IS 5568, for immunity from lawsuits, or for any other legal obligation. Use of the plugin is at the user\'s sole responsibility.', 'oversight-accessibility' );
	?>
</p>
