<?php
/**
 * Audit dashboard: run a scan + list recent scans.
 *
 * @package Oversight\Accessibility
 *
 * @var array[] $scans Recent scan rows.
 */

use Oversight\Accessibility\Admin\Admin;
use Oversight\Accessibility\Admin\AuditAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Included from inside a class method, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$is_rtl = Admin::is_hebrew();
?>
<div class="wrap oversight-a11y-wrap<?php echo $is_rtl ? ' oversight-a11y-rtl' : ''; ?>"<?php echo $is_rtl ? ' dir="rtl"' : ''; ?>>
	<h1><?php esc_html_e( 'Accessibility Audit', 'oversight-accessibility' ); ?></h1>

	<p class="description">
		<?php esc_html_e( 'Scan a page against WCAG 2.0 (Level A/AA) using axe-core. Results are mapped to IS 5568 success criteria. Fix the underlying issues in your content and theme — the audit guides real remediation.', 'oversight-accessibility' ); ?>
	</p>

	<div class="oversight-a11y-card">
		<h2><?php esc_html_e( 'Run a scan', 'oversight-accessibility' ); ?></h2>
		<p>
			<label for="oa-scan-url"><?php esc_html_e( 'URL to scan (must be on this site):', 'oversight-accessibility' ); ?></label><br />
			<input type="url" id="oa-scan-url" class="regular-text" value="<?php echo esc_url( home_url( '/' ) ); ?>" />
			<button type="button" class="button button-primary" id="oa-scan-run"><?php esc_html_e( 'Scan page', 'oversight-accessibility' ); ?></button>
			<span id="oa-scan-status" role="status" aria-live="polite"></span>
		</p>
		<div id="oa-scan-results"></div>
		<iframe id="oa-scan-frame" title="scan target" style="width:0;height:0;border:0;position:absolute;left:-9999px;" aria-hidden="true"></iframe>
	</div>

	<h2><?php esc_html_e( 'Recent scans', 'oversight-accessibility' ); ?></h2>
	<?php if ( empty( $scans ) ) : ?>
		<p><?php esc_html_e( 'No scans yet.', 'oversight-accessibility' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Date', 'oversight-accessibility' ); ?></th>
					<th><?php esc_html_e( 'Page', 'oversight-accessibility' ); ?></th>
					<th><?php esc_html_e( 'Violations', 'oversight-accessibility' ); ?></th>
					<th><?php esc_html_e( 'Serious+', 'oversight-accessibility' ); ?></th>
					<th><?php esc_html_e( 'Status', 'oversight-accessibility' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'oversight-accessibility' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $scans as $scan ) : ?>
					<?php $detail_url = add_query_arg( array( 'page' => Admin::MENU_SLUG . '-audit', 'scan' => (int) $scan['id'] ), admin_url( 'admin.php' ) ); ?>
					<tr>
						<td><?php echo esc_html( $scan['scanned_at'] ); ?></td>
						<td>
							<a href="<?php echo esc_url( $detail_url ); ?>"><?php echo esc_html( $scan['page_title'] ? $scan['page_title'] : $scan['url'] ); ?></a>
							<div class="row-actions"><span class="oa-muted"><?php echo esc_html( $scan['url'] ); ?></span></div>
						</td>
						<td><?php echo esc_html( (int) $scan['total_violations'] ); ?></td>
						<td><?php echo esc_html( (int) $scan['total_serious'] ); ?></td>
						<td><span class="oa-status oa-status-<?php echo esc_attr( $scan['status'] ); ?>"><?php echo esc_html( $scan['status'] ); ?></span></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
								<input type="hidden" name="action" value="<?php echo esc_attr( AuditAdmin::ACTION ); ?>" />
								<input type="hidden" name="scan_id" value="<?php echo esc_attr( (int) $scan['id'] ); ?>" />
								<input type="hidden" name="do" value="delete" />
								<?php wp_nonce_field( AuditAdmin::ACTION, AuditAdmin::NONCE ); ?>
								<button type="submit" class="button-link delete" onclick="return confirm('<?php echo esc_js( __( 'Delete this scan?', 'oversight-accessibility' ) ); ?>');"><?php esc_html_e( 'Delete', 'oversight-accessibility' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php require __DIR__ . '/partials/footer-disclaimer.php'; ?>
</div>
