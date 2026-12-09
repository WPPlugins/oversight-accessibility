<?php
/**
 * Image Alt Manager view: by-pages + Media Library, missing/done tabs.
 *
 * @package Oversight\Accessibility
 *
 * @var string $view          Active view: 'pages' or 'media'.
 * @var int    $paged         Current page number.
 * @var string $tab           Media tab: 'missing' or 'done'.
 * @var array  $page_groups   Groups of posts + their images (pages view).
 * @var array  $media_items   Attachment entries (media view).
 * @var int    $max_pages     Total pages for pagination.
 * @var int    $media_missing Count of attachments missing alt.
 * @var int    $media_done    Count of attachments with alt.
 */

use Oversight\Accessibility\Admin\Admin;
use Oversight\Accessibility\Admin\AltsAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Included from inside a class method, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$is_rtl   = Admin::is_hebrew();
$base_url = add_query_arg( array( 'page' => Admin::MENU_SLUG . '-alts' ), admin_url( 'admin.php' ) );

/**
 * Echo a single image card (shared by both views).
 *
 * @param array $entry  Image entry (attachment or external).
 * @param bool  $is_rtl Whether the UI is Hebrew/RTL.
 * @return void
 */
$oa_render_card = function ( $entry, $is_rtl ) {
	if ( isset( $entry['type'] ) && 'external' === $entry['type'] ) {
		$alt   = (string) $entry['alt'];
		$state = ( '' === trim( $alt ) ) ? 'missing' : 'done';
		?>
		<div class="oa-alt-card oa-alt-external" data-state="<?php echo esc_attr( $state ); ?>">
			<div class="oa-alt-thumb">
				<img src="<?php echo esc_url( $entry['src'] ); ?>" alt="" loading="lazy" />
			</div>
			<div class="oa-alt-filename"><?php echo esc_html( wp_basename( $entry['src'] ) ); ?></div>
			<div class="oa-alt-current">
				<?php echo esc_html( '' === trim( $alt ) ? __( 'No description', 'oversight-accessibility' ) : $alt ); ?>
			</div>
			<div class="oa-alt-external-note">
				<?php echo esc_html__( 'External image — edit manually in the page content', 'oversight-accessibility' ); ?>
			</div>
		</div>
		<?php
		return;
	}

	$id       = (int) $entry['id'];
	$alt      = (string) $entry['alt'];
	$state    = ( '' === trim( $alt ) ) ? 'missing' : 'done';
	$filename = get_attached_file( $id );
	$filename = $filename ? wp_basename( $filename ) : get_the_title( $id );
	?>
	<div class="oa-alt-card" data-id="<?php echo esc_attr( $id ); ?>" data-state="<?php echo esc_attr( $state ); ?>">
		<div class="oa-alt-thumb">
			<?php echo wp_get_attachment_image( $id, 'thumbnail', false, array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped markup. ?>
		</div>
		<div class="oa-alt-filename"><?php echo esc_html( $filename ); ?></div>
		<input type="text" class="oa-alt-input" value="<?php echo esc_attr( $alt ); ?>" aria-label="<?php echo esc_attr__( 'Image description', 'oversight-accessibility' ); ?>" />
		<div class="oa-alt-actions">
			<button type="button" class="button oa-alt-save"><?php echo esc_html__( 'Save', 'oversight-accessibility' ); ?></button>
			<span class="oa-status <?php echo 'done' === $state ? 'oa-status-resolved' : 'oa-status-open'; ?>">
				<?php echo esc_html( 'done' === $state ? __( 'Has description', 'oversight-accessibility' ) : __( 'Missing', 'oversight-accessibility' ) ); ?>
			</span>
			<span class="oa-alt-msg" role="status" aria-live="polite"></span>
		</div>
	</div>
	<?php
};
?>
<div class="wrap oversight-a11y-wrap<?php echo $is_rtl ? ' oversight-a11y-rtl' : ''; ?>"<?php echo $is_rtl ? ' dir="rtl"' : ''; ?>>
	<h1><?php echo esc_html__( 'Image Alt Manager', 'oversight-accessibility' ); ?></h1>

	<p class="description">
		<?php echo esc_html__( 'Review every image on the site and add or fix its alternative text (alt). Alt text lets screen readers describe images to visually impaired users.', 'oversight-accessibility' ); ?>
	</p>

	<div class="oversight-a11y-card oversight-a11y-warning">
		<p style="margin:0;">
			<?php
			echo esc_html__( 'Note: updates are saved to the Media Library. Images already embedded in content with an inline description keep that embedded text until the page is re-saved. The Audit tab will continue to detect descriptions that are actually missing.', 'oversight-accessibility' );
			?>
		</p>
	</div>

	<?php
	$pages_url = add_query_arg( array( 'view' => AltsAdmin::VIEW_PAGES ), $base_url );
	$media_url = add_query_arg( array( 'view' => AltsAdmin::VIEW_MEDIA ), $base_url );
	?>
	<h2 class="nav-tab-wrapper">
		<a href="<?php echo esc_url( $pages_url ); ?>" class="nav-tab<?php echo AltsAdmin::VIEW_MEDIA === $view ? '' : ' nav-tab-active'; ?>"><?php echo esc_html__( 'By page', 'oversight-accessibility' ); ?></a>
		<a href="<?php echo esc_url( $media_url ); ?>" class="nav-tab<?php echo AltsAdmin::VIEW_MEDIA === $view ? ' nav-tab-active' : ''; ?>"><?php echo esc_html__( 'Media Library', 'oversight-accessibility' ); ?></a>
	</h2>

	<?php if ( AltsAdmin::VIEW_MEDIA === $view ) : ?>
		<?php
		// Server-side tabs for the Media Library view.
		$missing_tab_url = add_query_arg( array( 'view' => AltsAdmin::VIEW_MEDIA, 'tab' => 'missing' ), $base_url );
		$done_tab_url    = add_query_arg( array( 'view' => AltsAdmin::VIEW_MEDIA, 'tab' => 'done' ), $base_url );
		?>
		<div class="oa-alt-tabs">
			<a href="<?php echo esc_url( $missing_tab_url ); ?>" class="button oa-alt-tab<?php echo 'done' === $tab ? '' : ' active'; ?>">
				<?php
				/* translators: %d: number of images without alt text. */
				echo esc_html( sprintf( _x( 'Missing (%d)', 'images tab', 'oversight-accessibility' ), (int) $media_missing ) );
				?>
			</a>
			<a href="<?php echo esc_url( $done_tab_url ); ?>" class="button oa-alt-tab<?php echo 'done' === $tab ? ' active' : ''; ?>">
				<?php
				/* translators: %d: number of images with alt text. */
				echo esc_html( sprintf( _x( 'Done (%d)', 'images tab', 'oversight-accessibility' ), (int) $media_done ) );
				?>
			</a>
		</div>

		<?php if ( empty( $media_items ) ) : ?>
			<p><?php echo esc_html__( 'No images found in this category.', 'oversight-accessibility' ); ?></p>
		<?php else : ?>
			<div class="oa-alt-grid">
				<?php foreach ( $media_items as $entry ) : ?>
					<?php $oa_render_card( $entry, $is_rtl ); ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

	<?php else : ?>
		<?php // By-pages view: client-side filter tabs (counts computed by JS). ?>
		<div class="oa-alt-tabs" data-scope="pages">
			<button type="button" class="button oa-alt-tab active" data-tab="missing">
				<?php echo esc_html_x( 'Missing', 'images tab', 'oversight-accessibility' ); ?> (<span class="oa-alt-count" data-count="missing">0</span>)
			</button>
			<button type="button" class="button oa-alt-tab" data-tab="done">
				<?php echo esc_html_x( 'Done', 'images tab', 'oversight-accessibility' ); ?> (<span class="oa-alt-count" data-count="done">0</span>)
			</button>
		</div>

		<?php if ( empty( $page_groups ) ) : ?>
			<p><?php echo esc_html__( 'No images found in the published content on this page.', 'oversight-accessibility' ); ?></p>
		<?php else : ?>
			<?php foreach ( $page_groups as $group ) : ?>
				<div class="oversight-a11y-card oa-alt-group">
					<h2>
						<a href="<?php echo esc_url( $group['permalink'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( get_the_title( $group['post'] ) ); ?></a>
					</h2>
					<div class="oa-alt-grid">
						<?php foreach ( $group['images'] as $entry ) : ?>
							<?php $oa_render_card( $entry, $is_rtl ); ?>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	<?php endif; ?>

	<?php
	// Pagination (both views).
	if ( $max_pages > 1 ) {
		$page_link_base = ( AltsAdmin::VIEW_MEDIA === $view )
			? add_query_arg( array( 'view' => AltsAdmin::VIEW_MEDIA, 'tab' => $tab ), $base_url )
			: add_query_arg( array( 'view' => AltsAdmin::VIEW_PAGES ), $base_url );

		$links = paginate_links(
			array(
				'base'      => add_query_arg( 'paged', '%#%', $page_link_base ),
				'format'    => '',
				'current'   => $paged,
				'total'     => $max_pages,
				'prev_text' => __( '« Prev', 'oversight-accessibility' ),
				'next_text' => __( 'Next »', 'oversight-accessibility' ),
			)
		);
		if ( $links ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
		}
	}
	?>

	<?php require __DIR__ . '/partials/footer-disclaimer.php'; ?>
</div>
