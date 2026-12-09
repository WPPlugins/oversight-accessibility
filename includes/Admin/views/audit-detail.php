<?php
/**
 * Single-scan detail: violations grouped by WCAG success criterion.
 *
 * @package Oversight\Accessibility
 *
 * @var array|null $scan Decoded scan row.
 */

use Oversight\Accessibility\Admin\Admin;
use Oversight\Accessibility\Admin\AuditAdmin;
use Oversight\Accessibility\Audit\WcagMap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Included from inside a class method, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$is_rtl   = Admin::is_hebrew();
$back_url = add_query_arg( array( 'page' => Admin::MENU_SLUG . '-audit' ), admin_url( 'admin.php' ) );
?>
<div class="wrap oversight-a11y-wrap<?php echo $is_rtl ? ' oversight-a11y-rtl' : ''; ?>"<?php echo $is_rtl ? ' dir="rtl"' : ''; ?>>
	<h1><?php esc_html_e( 'Scan details', 'oversight-accessibility' ); ?></h1>
	<p><a href="<?php echo esc_url( $back_url ); ?>">&larr; <?php esc_html_e( 'Back to audits', 'oversight-accessibility' ); ?></a></p>

	<?php if ( ! $scan ) : ?>
		<div class="notice notice-error"><p><?php esc_html_e( 'Scan not found.', 'oversight-accessibility' ); ?></p></div>
	<?php else : ?>
		<div class="oversight-a11y-card">
			<p>
				<strong><?php esc_html_e( 'URL:', 'oversight-accessibility' ); ?></strong>
				<a href="<?php echo esc_url( $scan['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $scan['url'] ); ?></a><br />
				<strong><?php esc_html_e( 'Scanned:', 'oversight-accessibility' ); ?></strong> <?php echo esc_html( $scan['scanned_at'] ); ?><br />
				<strong><?php esc_html_e( 'Total violations:', 'oversight-accessibility' ); ?></strong> <?php echo esc_html( (int) $scan['total_violations'] ); ?>
				(<?php echo esc_html( (int) $scan['total_serious'] ); ?> <?php esc_html_e( 'serious or critical', 'oversight-accessibility' ); ?>)
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( AuditAdmin::ACTION ); ?>" />
				<input type="hidden" name="scan_id" value="<?php echo esc_attr( (int) $scan['id'] ); ?>" />
				<input type="hidden" name="do" value="status" />
				<?php wp_nonce_field( AuditAdmin::ACTION, AuditAdmin::NONCE ); ?>
				<label for="oa-status"><?php esc_html_e( 'Remediation status:', 'oversight-accessibility' ); ?></label>
				<select id="oa-status" name="status">
					<option value="open" <?php selected( $scan['status'], 'open' ); ?>><?php esc_html_e( 'Open', 'oversight-accessibility' ); ?></option>
					<option value="in_progress" <?php selected( $scan['status'], 'in_progress' ); ?>><?php esc_html_e( 'In progress', 'oversight-accessibility' ); ?></option>
					<option value="resolved" <?php selected( $scan['status'], 'resolved' ); ?>><?php esc_html_e( 'Resolved', 'oversight-accessibility' ); ?></option>
				</select>
				<button type="submit" class="button"><?php esc_html_e( 'Update', 'oversight-accessibility' ); ?></button>
			</form>
		</div>

		<?php
		$violations = is_array( $scan['violations'] ) ? $scan['violations'] : array();
		if ( empty( $violations ) ) :
			?>
			<div class="notice notice-success"><p><?php esc_html_e( 'No violations recorded for this scan. 🎉', 'oversight-accessibility' ); ?></p></div>
		<?php else : ?>
			<?php foreach ( $violations as $v ) : ?>
				<?php
				$tags     = isset( $v['tags'] ) && is_array( $v['tags'] ) ? $v['tags'] : array();
				$criteria = WcagMap::criteria_from_tags( $tags );
				$impact   = isset( $v['impact'] ) ? $v['impact'] : 'minor';
				$nodes    = isset( $v['nodes'] ) && is_array( $v['nodes'] ) ? $v['nodes'] : array();
				?>
				<div class="oversight-a11y-card oa-violation oa-impact-<?php echo esc_attr( $impact ); ?>">
					<h3>
						<span class="oa-impact-badge oa-impact-<?php echo esc_attr( $impact ); ?>"><?php echo esc_html( $impact ); ?></span>
						<?php echo esc_html( isset( $v['help'] ) ? $v['help'] : ( isset( $v['id'] ) ? $v['id'] : '' ) ); ?>
					</h3>
					<?php if ( ! empty( $v['description'] ) ) : ?>
						<p><?php echo esc_html( $v['description'] ); ?></p>
					<?php endif; ?>

					<?php if ( $criteria ) : ?>
						<p><strong><?php esc_html_e( 'WCAG / IS 5568:', 'oversight-accessibility' ); ?></strong>
							<?php
							$labels = array();
							foreach ( $criteria as $sc ) {
								$labels[] = WcagMap::label( $sc );
							}
							echo esc_html( implode( '; ', $labels ) );
							?>
						</p>
					<?php endif; ?>

					<p><strong><?php echo esc_html( sprintf( /* translators: %d: count */ __( 'Affected elements: %d', 'oversight-accessibility' ), count( $nodes ) ) ); ?></strong></p>
					<?php if ( $nodes ) : ?>
						<ul class="oa-nodes">
							<?php foreach ( array_slice( $nodes, 0, 10 ) as $node ) : ?>
								<li><code><?php echo esc_html( isset( $node['target'] ) ? ( is_array( $node['target'] ) ? implode( ' ', $node['target'] ) : $node['target'] ) : '' ); ?></code></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ( ! empty( $v['helpUrl'] ) ) : ?>
						<p><a href="<?php echo esc_url( $v['helpUrl'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'How to fix this', 'oversight-accessibility' ); ?> &rarr;</a></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	<?php endif; ?>

	<?php require __DIR__ . '/partials/footer-disclaimer.php'; ?>
</div>
