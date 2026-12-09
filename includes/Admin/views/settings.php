<?php
/**
 * Settings page view (tabbed).
 *
 * @package Oversight\Accessibility
 *
 * @var array  $options Current settings.
 * @var string $tab     Active tab key.
 * @var array  $tabs    Tab key => label map.
 */

use Oversight\Accessibility\Admin\Admin;
use Oversight\Accessibility\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Included from inside a class method, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$is_rtl   = Admin::is_hebrew();
$base_url = admin_url( 'admin.php?page=' . Admin::MENU_SLUG );
?>
<div class="wrap oversight-a11y-wrap<?php echo $is_rtl ? ' oversight-a11y-rtl' : ''; ?>"<?php echo $is_rtl ? ' dir="rtl"' : ''; ?>>
	<h1><?php esc_html_e( 'Oversight Accessibility', 'oversight-accessibility' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'oversight-accessibility' ); ?></p></div>
	<?php endif; ?>

	<h2 class="nav-tab-wrapper">
		<?php foreach ( $tabs as $key => $label ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'tab', $key, $base_url ) ); ?>"
			   class="nav-tab <?php echo ( $tab === $key ) ? 'nav-tab-active' : ''; ?>">
				<?php echo esc_html( $label ); ?>
			</a>
		<?php endforeach; ?>
	</h2>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( Settings::ACTION ); ?>" />
		<input type="hidden" name="current_tab" value="<?php echo esc_attr( $tab ); ?>" />
		<?php wp_nonce_field( Settings::ACTION, Settings::NONCE ); ?>

		<?php if ( 'general' === $tab ) : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable plugin', 'oversight-accessibility' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="oversight_a11y[enabled]" value="1" <?php checked( $options['enabled'] ); ?> />
							<?php esc_html_e( 'Master switch for all front-end output (widget & auto-fixes).', 'oversight-accessibility' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="oa-language"><?php esc_html_e( 'Interface language', 'oversight-accessibility' ); ?></label></th>
					<td>
						<select id="oa-language" name="oversight_a11y[language]">
							<option value="he" <?php selected( $options['language'], 'he' ); ?>><?php esc_html_e( 'Hebrew (RTL)', 'oversight-accessibility' ); ?></option>
							<option value="en" <?php selected( $options['language'], 'en' ); ?>><?php esc_html_e( 'English', 'oversight-accessibility' ); ?></option>
							<option value="auto" <?php selected( $options['language'], 'auto' ); ?>><?php esc_html_e( 'Auto (match site locale)', 'oversight-accessibility' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Language of the front-end toolbar and the accessibility statement. Auto (the default) follows the WordPress site language.', 'oversight-accessibility' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__( 'Credit', 'oversight-accessibility' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="oversight_a11y[show_credit]" value="1" <?php checked( ! empty( $options['show_credit'] ) ); ?> />
							<?php echo esc_html__( 'Show a "Powered by Oversight" credit link in the toolbar and at the bottom of the accessibility statement.', 'oversight-accessibility' ); ?>
						</label>
						<p class="description"><?php echo esc_html__( 'Off by default. The link points to the Oversight website.', 'oversight-accessibility' ); ?></p>
					</td>
				</tr>
			</table>

		<?php elseif ( 'widget' === $tab ) : $w = $options['widget']; ?>
			<div class="oa-widget-preview" id="oa-widget-preview"
				data-icon="<?php echo esc_attr( $w['icon'] ); ?>"
				data-color="<?php echo esc_attr( $w['color'] ); ?>"
				data-btn-size="<?php echo esc_attr( $w['button_size'] ); ?>"
				data-icon-size="<?php echo esc_attr( $w['icon_size'] ); ?>">
				<span class="oa-preview-btn" id="oa-preview-btn" aria-hidden="true"></span>
				<span class="oa-preview-note"><?php echo esc_html__( 'Live preview — this is how the button will look on your site.', 'oversight-accessibility' ); ?></span>
			</div>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Show toolbar', 'oversight-accessibility' ); ?></th>
					<td><label><input type="checkbox" name="oversight_a11y[widget][enabled]" value="1" <?php checked( $w['enabled'] ); ?> /> <?php esc_html_e( 'Display the accessibility toolbar on the front end.', 'oversight-accessibility' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="oa-position"><?php esc_html_e( 'Position', 'oversight-accessibility' ); ?></label></th>
					<td>
						<select id="oa-position" name="oversight_a11y[widget][position]">
							<option value="bottom-right" <?php selected( $w['position'], 'bottom-right' ); ?>><?php esc_html_e( 'Bottom right', 'oversight-accessibility' ); ?></option>
							<option value="bottom-left" <?php selected( $w['position'], 'bottom-left' ); ?>><?php esc_html_e( 'Bottom left', 'oversight-accessibility' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="oa-icon"><?php esc_html_e( 'Button icon', 'oversight-accessibility' ); ?></label></th>
					<td>
						<select id="oa-icon" name="oversight_a11y[widget][icon]">
							<option value="accessibility" <?php selected( $w['icon'], 'accessibility' ); ?>><?php esc_html_e( 'Accessibility (person)', 'oversight-accessibility' ); ?></option>
							<option value="wheelchair" <?php selected( $w['icon'], 'wheelchair' ); ?>><?php esc_html_e( 'Wheelchair', 'oversight-accessibility' ); ?></option>
							<option value="eye" <?php selected( $w['icon'], 'eye' ); ?>><?php esc_html_e( 'Eye', 'oversight-accessibility' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="oa-btn-size"><?php echo esc_html__( 'Button size (px)', 'oversight-accessibility' ); ?></label></th>
					<td>
						<input type="number" id="oa-btn-size" name="oversight_a11y[widget][button_size]" value="<?php echo esc_attr( $w['button_size'] ); ?>" min="32" max="120" step="1" class="small-text" />
						<p class="description"><?php echo esc_html__( 'Diameter of the floating accessibility button (recommended 44–70).', 'oversight-accessibility' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="oa-icon-size"><?php echo esc_html__( 'Icon size (px)', 'oversight-accessibility' ); ?></label></th>
					<td>
						<input type="number" id="oa-icon-size" name="oversight_a11y[widget][icon_size]" value="<?php echo esc_attr( $w['icon_size'] ); ?>" min="12" max="110" step="1" class="small-text" />
						<p class="description"><?php echo esc_html__( 'Size of the icon inside the button. Keep it smaller than the button size.', 'oversight-accessibility' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="oa-color"><?php esc_html_e( 'Button color', 'oversight-accessibility' ); ?></label></th>
					<td><input type="color" id="oa-color" name="oversight_a11y[widget][color]" value="<?php echo esc_attr( $w['color'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Distance from edge (px)', 'oversight-accessibility' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Horizontal', 'oversight-accessibility' ); ?> <input type="number" min="0" name="oversight_a11y[widget][offset_x]" value="<?php echo esc_attr( $w['offset_x'] ); ?>" class="small-text" /></label>
						<label style="margin-inline-start:1em;"><?php esc_html_e( 'Vertical', 'oversight-accessibility' ); ?> <input type="number" min="0" name="oversight_a11y[widget][offset_y]" value="<?php echo esc_attr( $w['offset_y'] ); ?>" class="small-text" /></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Mobile', 'oversight-accessibility' ); ?></th>
					<td><label><input type="checkbox" name="oversight_a11y[widget][show_on_mobile]" value="1" <?php checked( $w['show_on_mobile'] ); ?> /> <?php esc_html_e( 'Show the toolbar on mobile devices.', 'oversight-accessibility' ); ?></label></td>
				</tr>
			</table>

		<?php elseif ( 'features' === $tab ) : ?>
			<p class="description"><?php esc_html_e( 'Choose which adjustments visitors can make from the toolbar.', 'oversight-accessibility' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				$feature_labels = array(
					'font_size'           => __( 'Font size (slider)', 'oversight-accessibility' ),
					'word_spacing'        => __( 'Word spacing (slider)', 'oversight-accessibility' ),
					'letter_spacing'      => __( 'Letter spacing (slider)', 'oversight-accessibility' ),
					'line_spacing'        => __( 'Line spacing (slider)', 'oversight-accessibility' ),
					'grayscale'           => __( 'Grayscale', 'oversight-accessibility' ),
					'monochrome'          => __( 'Black & white', 'oversight-accessibility' ),
					'invert_colors'       => __( 'Invert colors', 'oversight-accessibility' ),
					'high_contrast'       => __( 'High contrast', 'oversight-accessibility' ),
					'dark_mode'           => __( 'Dark mode', 'oversight-accessibility' ),
					'light_mode'          => __( 'Light mode', 'oversight-accessibility' ),
					'highlight_links'     => __( 'Highlight links', 'oversight-accessibility' ),
					'highlight_titles'    => __( 'Highlight headings', 'oversight-accessibility' ),
					'readable_font'       => __( 'Readable font', 'oversight-accessibility' ),
					'hide_images'         => __( 'Hide images', 'oversight-accessibility' ),
					'image_alt_hover'     => __( 'Image description on hover', 'oversight-accessibility' ),
					'image_alt_show'      => __( 'Show image descriptions (always)', 'oversight-accessibility' ),
					'stop_animations'     => __( 'Stop animations', 'oversight-accessibility' ),
					'reading_guide'       => __( 'Reading guide', 'oversight-accessibility' ),
					'big_cursor'          => __( 'Large cursor (light + dark)', 'oversight-accessibility' ),
					'read_aloud'          => __( 'Read aloud (click to hear)', 'oversight-accessibility' ),
					'screen_reader'       => __( 'Screen reader mode (native text-to-speech)', 'oversight-accessibility' ),
					'screen_reader_adapt' => __( 'Screen-reader adaptation (ARIA)', 'oversight-accessibility' ),
					'keyboard_nav'        => __( 'Keyboard navigation hints', 'oversight-accessibility' ),
				);
				foreach ( $feature_labels as $key => $label ) :
					?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td><label><input type="checkbox" name="oversight_a11y[features][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $options['features'][ $key ] ) ); ?> /> <?php esc_html_e( 'Enabled', 'oversight-accessibility' ); ?></label></td>
					</tr>
				<?php endforeach; ?>
			</table>

		<?php elseif ( 'autofixes' === $tab ) : ?>
			<p class="description"><?php esc_html_e( 'Conservative fixes applied automatically to the front end. These help, but do not replace fixing the underlying content.', 'oversight-accessibility' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				$fix_labels = array(
					'skip_link'          => __( 'Add "skip to content" link', 'oversight-accessibility' ),
					'html_lang'          => __( 'Ensure <html> has a language attribute', 'oversight-accessibility' ),
					'aria_landmarks'     => __( 'Add ARIA landmark roles where missing', 'oversight-accessibility' ),
					'focus_outline'      => __( 'Enforce a visible keyboard focus outline', 'oversight-accessibility' ),
					'new_window_warning' => __( 'Warn on links opening in a new window', 'oversight-accessibility' ),
					'label_unlabeled'    => __( 'Add aria-label to unlabeled form controls', 'oversight-accessibility' ),
					'associate_labels'   => __( 'Associate orphan labels with their inputs', 'oversight-accessibility' ),
				);
				foreach ( $fix_labels as $key => $label ) :
					?>
					<tr>
						<th scope="row"><?php echo wp_kses( $label, array( 'html' => array() ) ); ?></th>
						<td><label><input type="checkbox" name="oversight_a11y[autofixes][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $options['autofixes'][ $key ] ) ); ?> /> <?php esc_html_e( 'Enabled', 'oversight-accessibility' ); ?></label></td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row" style="color:#b32d2e;"><?php esc_html_e( 'Guess image alt text (risky)', 'oversight-accessibility' ); ?></th>
					<td>
						<label><input type="checkbox" name="oversight_a11y[autofixes][guess_image_alt]" value="1" <?php checked( ! empty( $options['autofixes']['guess_image_alt'] ) ); ?> /> <?php esc_html_e( 'Fill empty alt attributes with the file name.', 'oversight-accessibility' ); ?></label>
						<p class="description"><?php esc_html_e( 'Off by default. Machine-guessed alt text is usually wrong; prefer writing real alt text. Enabling only prevents "missing alt" errors, not poor descriptions.', 'oversight-accessibility' ); ?></p>
					</td>
				</tr>
			</table>
		<?php endif; ?>

		<?php submit_button( __( 'Save changes', 'oversight-accessibility' ) ); ?>
	</form>

	<?php require __DIR__ . '/partials/footer-disclaimer.php'; ?>
</div>
