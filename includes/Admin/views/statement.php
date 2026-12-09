<?php
/**
 * Accessibility statement admin form.
 *
 * @package Oversight\Accessibility
 *
 * @var array  $statement Current statement settings.
 * @var int    $page_id   Statement page ID.
 * @var string $view_url  Public URL of the statement page.
 */

use Oversight\Accessibility\Admin\Admin;
use Oversight\Accessibility\Admin\StatementAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Included from inside a class method, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$is_rtl = Admin::is_hebrew();
?>
<div class="wrap oversight-a11y-wrap<?php echo $is_rtl ? ' oversight-a11y-rtl' : ''; ?>"<?php echo $is_rtl ? ' dir="rtl"' : ''; ?>>
	<h1><?php esc_html_e( 'Accessibility Statement', 'oversight-accessibility' ); ?></h1>

	<?php
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$oa_updated = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( $_GET['updated'] ) ) : '';
	?>
	<?php if ( 'agree' === $oa_updated ) : ?>
		<div class="notice notice-error is-dismissible">
			<p><?php echo esc_html__( 'To generate the statement automatically, you must check the agreement box at the bottom of the form.', 'oversight-accessibility' ); ?></p>
		</div>
	<?php elseif ( $oa_updated ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php esc_html_e( 'Statement saved.', 'oversight-accessibility' ); ?>
				<?php if ( $view_url ) : ?>
					<a href="<?php echo esc_url( $view_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View statement page', 'oversight-accessibility' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
	<?php endif; ?>

	<p class="description">
		<?php esc_html_e( 'The Equal Rights for Persons with Disabilities (Service Accessibility) Regulations, 2013 require a published accessibility statement naming an accessibility coordinator.', 'oversight-accessibility' ); ?>
	</p>

	<?php $source = ( isset( $statement['source'] ) && 'existing' === $statement['source'] ) ? 'existing' : 'generate'; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( StatementAdmin::ACTION ); ?>" />
		<?php wp_nonce_field( StatementAdmin::ACTION, StatementAdmin::NONCE ); ?>

		<h2><?php esc_html_e( 'Statement page', 'oversight-accessibility' ); ?></h2>
		<fieldset class="oa-source-choice">
			<label style="display:block;margin-bottom:6px;">
				<input type="radio" name="statement[source]" value="generate" <?php checked( $source, 'generate' ); ?> class="oa-source-radio" />
				<?php esc_html_e( 'Generate the statement automatically from the fields below', 'oversight-accessibility' ); ?>
			</label>
			<label style="display:block;">
				<input type="radio" name="statement[source]" value="existing" <?php checked( $source, 'existing' ); ?> class="oa-source-radio" />
				<?php esc_html_e( 'Use an existing page', 'oversight-accessibility' ); ?>
			</label>
		</fieldset>

		<div class="oa-source-panel oa-source-existing" style="<?php echo 'existing' === $source ? '' : 'display:none;'; ?>">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="oa-existing-page"><?php esc_html_e( 'Select a page', 'oversight-accessibility' ); ?></label></th>
					<td>
						<?php
						wp_dropdown_pages(
							array(
								'name'              => 'statement[existing_page_id]',
								'id'                => 'oa-existing-page',
								'selected'          => (int) $statement['page_id'],
								'show_option_none'  => esc_html__( '— Select a page —', 'oversight-accessibility' ),
								'option_none_value' => 0,
							)
						);
						?>
						<p class="description"><?php esc_html_e( 'The chosen page is used as the accessibility statement; its link is added to the widget and footer.', 'oversight-accessibility' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="oa-source-panel oa-source-generate" style="<?php echo 'generate' === $source ? '' : 'display:none;'; ?>">
		<p class="description">
			<?php
			/* translators: %s: title of the generated accessibility statement page. */
			echo esc_html( sprintf( __( 'Fill in the details below; a public page titled "%s" will be created/updated automatically.', 'oversight-accessibility' ), __( 'Accessibility Statement', 'oversight-accessibility' ) ) );
			?>
		</p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="oa-org"><?php esc_html_e( 'Organization / site name', 'oversight-accessibility' ); ?></label></th>
				<td><input type="text" id="oa-org" class="regular-text" name="statement[org_name]" value="<?php echo esc_attr( $statement['org_name'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="oa-cname"><?php esc_html_e( 'Accessibility coordinator name', 'oversight-accessibility' ); ?></label></th>
				<td><input type="text" id="oa-cname" class="regular-text" name="statement[coordinator_name]" value="<?php echo esc_attr( $statement['coordinator_name'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="oa-cphone"><?php esc_html_e( 'Coordinator phone', 'oversight-accessibility' ); ?></label></th>
				<td><input type="text" id="oa-cphone" class="regular-text" name="statement[coordinator_phone]" value="<?php echo esc_attr( $statement['coordinator_phone'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="oa-cemail"><?php esc_html_e( 'Coordinator email', 'oversight-accessibility' ); ?></label></th>
				<td><input type="email" id="oa-cemail" class="regular-text" name="statement[coordinator_email]" value="<?php echo esc_attr( $statement['coordinator_email'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="oa-caddr"><?php esc_html_e( 'Coordinator address', 'oversight-accessibility' ); ?></label></th>
				<td><textarea id="oa-caddr" class="large-text" rows="2" name="statement[coordinator_addr]"><?php echo esc_textarea( $statement['coordinator_addr'] ); ?></textarea></td>
			</tr>
			<tr>
				<th scope="row"><label for="oa-level"><?php esc_html_e( 'Declared conformance level', 'oversight-accessibility' ); ?></label></th>
				<td>
					<select id="oa-level" name="statement[conformance_level]">
						<option value="A" <?php selected( $statement['conformance_level'], 'A' ); ?>><?php esc_html_e( 'Level A', 'oversight-accessibility' ); ?></option>
						<option value="AA" <?php selected( $statement['conformance_level'], 'AA' ); ?>><?php esc_html_e( 'Level AA (IS 5568)', 'oversight-accessibility' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oa-review"><?php esc_html_e( 'Date of last accessibility review', 'oversight-accessibility' ); ?></label></th>
				<td><input type="date" id="oa-review" name="statement[last_review_date]" value="<?php echo esc_attr( $statement['last_review_date'] ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="oa-limits"><?php esc_html_e( 'Known limitations', 'oversight-accessibility' ); ?></label></th>
				<td>
					<textarea id="oa-limits" class="large-text" rows="3" name="statement[known_limitations]"><?php echo esc_textarea( $statement['known_limitations'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Parts of the site not yet fully accessible, and the plan/timeline to fix them.', 'oversight-accessibility' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="oa-method"><?php esc_html_e( 'Accessibility arrangements / method', 'oversight-accessibility' ); ?></label></th>
				<td><textarea id="oa-method" class="large-text" rows="3" name="statement[remediation_method]"><?php echo esc_textarea( $statement['remediation_method'] ); ?></textarea></td>
			</tr>
		</table>

		<div class="oversight-a11y-card oversight-a11y-disclaimer" style="max-width:none;">
			<p style="margin-top:0;">
				<?php
				echo esc_html__( 'Please note: the accessibility statement is generated automatically from the data entered. Generating or using it does not constitute legal advice, a professional accessibility audit, or any guarantee of legal compliance. Oversight disclaims all responsibility for the legal validity of the statement, its actual suitability to the site, or compliance with IS 5568. Sole responsibility for the statement and for auditing the site rests with the site owner.', 'oversight-accessibility' );
				?>
			</p>
			<label style="display:flex; align-items:flex-start; gap:8px; margin:0;">
				<input type="checkbox" id="oa-agree" class="oa-agree" name="statement[agreed]" value="1" <?php checked( ! empty( $statement['agreed'] ) ); ?> <?php echo ( 'generate' === $source ) ? 'required' : ''; ?> style="margin-top:3px;" />
				<span>
					<?php
					echo esc_html__( 'I agree and confirm that I have read and understood the terms. I acknowledge that the accessibility statement is generated automatically and that Oversight (and/or anyone on its behalf) bears no legal or other responsibility for the site\'s compliance with the law or accessibility regulations, and I fully and absolutely waive any claim or demand against it in this matter.', 'oversight-accessibility' );
					?>
				</span>
			</label>
		</div>
		</div><!-- /.oa-source-generate -->

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="oa-link-text"><?php echo esc_html__( 'Statement link text', 'oversight-accessibility' ); ?></label></th>
				<td>
					<input type="text" id="oa-link-text" class="regular-text" name="statement[link_text]" value="<?php echo esc_attr( $statement['link_text'] ); ?>" placeholder="<?php echo esc_attr__( 'Accessibility statement', 'oversight-accessibility' ); ?>" />
					<p class="description"><?php echo esc_html__( 'Text shown on the statement link (in the widget and footer). Leave empty for the default.', 'oversight-accessibility' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Footer link', 'oversight-accessibility' ); ?></th>
				<td><label><input type="checkbox" name="statement[auto_footer_link]" value="1" <?php checked( ! empty( $statement['auto_footer_link'] ) ); ?> /> <?php esc_html_e( 'Automatically add a link to the accessibility statement in the site footer.', 'oversight-accessibility' ); ?></label></td>
			</tr>
		</table>

		<?php submit_button( __( 'Save statement', 'oversight-accessibility' ) ); ?>
	</form>

	<?php require __DIR__ . '/partials/footer-disclaimer.php'; ?>
</div>
