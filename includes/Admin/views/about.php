<?php
/**
 * About page: overview, copyright, and the full legal disclaimer.
 *
 * @package Oversight\Accessibility
 */

use Oversight\Accessibility\Admin\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Included from inside a class method, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$is_rtl = Admin::is_hebrew();
?>
<div class="wrap oversight-a11y-wrap<?php echo $is_rtl ? ' oversight-a11y-rtl' : ''; ?>"<?php echo $is_rtl ? ' dir="rtl"' : ''; ?>>
	<h1><?php esc_html_e( 'About Oversight Accessibility', 'oversight-accessibility' ); ?></h1>

	<div class="oversight-a11y-card">
		<h2><?php esc_html_e( 'What this plugin does', 'oversight-accessibility' ); ?></h2>
		<p><?php esc_html_e( 'This plugin helps move a WordPress site toward the Israeli standard IS 5568 Part 1, which adopts WCAG 2.0 Level AA. It provides four things:', 'oversight-accessibility' ); ?></p>
		<ol>
			<li><?php esc_html_e( 'A front-end accessibility toolbar for visitors (font size, contrast, spacing, and more).', 'oversight-accessibility' ); ?></li>
			<li><?php esc_html_e( 'An accessibility statement generator (as required by the 2013 regulations).', 'oversight-accessibility' ); ?></li>
			<li><?php esc_html_e( 'Automated, conservative safe fixes.', 'oversight-accessibility' ); ?></li>
			<li><?php esc_html_e( 'A WCAG audit/scanner that maps issues to IS 5568 success criteria.', 'oversight-accessibility' ); ?></li>
		</ol>
	</div>

	<div class="oversight-a11y-card oversight-a11y-warning">
		<h2><?php esc_html_e( 'Important: a widget alone is not compliance', 'oversight-accessibility' ); ?></h2>
		<p><?php esc_html_e( 'A front-end accessibility widget/overlay by itself does NOT make a website legally compliant with IS 5568 or WCAG. True compliance requires the site\'s own content, markup, media, and design to meet the success criteria. Use the Audit tab to find real issues, and remediate them in your content and theme.', 'oversight-accessibility' ); ?></p>
	</div>

	<div class="oversight-a11y-card oversight-a11y-disclaimer">
		<h2><?php esc_html_e( 'Legal disclaimer', 'oversight-accessibility' ); ?></h2>
		<p><strong><?php echo esc_html( OVERSIGHT_A11Y_COPYRIGHT ); ?></strong></p>
		<p>
			<?php
			esc_html_e(
				'This plugin is an assistive tool intended to help improve website accessibility toward Israeli Standard IS 5568 (which adopts WCAG 2.0) and related guidelines. It does NOT guarantee, and Oversight is NOT responsible for, the website\'s legal compliance with IS 5568, the Equal Rights for Persons with Disabilities (Service Accessibility) Regulations 5773-2013, WCAG, or any other law, standard, or regulation.',
				'oversight-accessibility'
			);
			?>
		</p>
		<p>
			<?php
			esc_html_e(
				'Full legal compliance requires review and remediation of the site\'s own content and code, and is the sole responsibility of the site owner. Use of this plugin does not create any liability on the part of Oversight.',
				'oversight-accessibility'
			);
			?>
		</p>
	</div>

	<div class="oversight-a11y-card">
		<h2><?php esc_html_e( 'References', 'oversight-accessibility' ); ?></h2>
		<ul>
			<li><a href="https://www.w3.org/TR/WCAG20/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WCAG 2.0 (W3C)', 'oversight-accessibility' ); ?></a></li>
			<li><a href="https://www.sii.org.il/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'The Standards Institution of Israel (SII) — IS 5568', 'oversight-accessibility' ); ?></a></li>
		</ul>
		<p class="description"><?php echo esc_html( sprintf( /* translators: %s: version */ __( 'Version %s', 'oversight-accessibility' ), OVERSIGHT_A11Y_VERSION ) ); ?></p>
	</div>

	<div class="oversight-a11y-card">
		<h2><?php echo esc_html__( 'Contact', 'oversight-accessibility' ); ?></h2>
		<p><?php echo esc_html__( 'For any matter regarding this plugin, you are welcome to contact Oversight through the following channels:', 'oversight-accessibility' ); ?></p>
		<ul>
			<li><?php echo esc_html__( 'Website:', 'oversight-accessibility' ); ?> <a href="<?php echo esc_url( OVERSIGHT_A11Y_SITE_URL ); ?>" target="_blank" rel="noopener noreferrer">oversight.co.il</a></li>
			<li><?php echo esc_html__( 'Email:', 'oversight-accessibility' ); ?> <a href="mailto:service@oversight.co.il">service@oversight.co.il</a></li>
		</ul>
	</div>
</div>
