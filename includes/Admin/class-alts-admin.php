<?php
/**
 * Image Alt Manager admin: list images by page + Media Library, inline save.
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the Image Alt Manager page.
 *
 * Two views: "pages" (published content grouped by post, incl. featured
 * images) and "media" (full Media Library grid). Saves go through the plugin
 * REST API (/alt), so there are no admin_post handlers here.
 */
class AltsAdmin {

	const VIEW_PAGES = 'pages';
	const VIEW_MEDIA = 'media';

	/**
	 * Posts per page in the "by pages" view.
	 */
	const PAGES_PER_PAGE = 10;

	/**
	 * Attachments per page in the Media Library view.
	 */
	const MEDIA_PER_PAGE = 36;

	/**
	 * Register handlers.
	 *
	 * Saves go through REST, so nothing to hook here. Kept for pattern
	 * consistency with the other sub-admins.
	 *
	 * @return void
	 */
	public function register() {
		// Intentionally empty — inline saves use the REST /alt route.
	}

	/**
	 * Render the Image Alt Manager page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only view state.
		$view  = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : self::VIEW_PAGES;
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'missing';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( self::VIEW_MEDIA !== $view ) {
			$view = self::VIEW_PAGES;
		}
		if ( 'done' !== $tab ) {
			$tab = 'missing';
		}

		// Data buckets consumed by the view.
		$page_groups   = array();
		$media_items   = array();
		$max_pages     = 1;
		$media_missing = 0;
		$media_done    = 0;

		if ( self::VIEW_MEDIA === $view ) {
			$data          = $this->get_media_data( $paged, $tab );
			$media_items   = $data['items'];
			$max_pages     = $data['max_pages'];
			$media_missing = $data['missing_count'];
			$media_done    = $data['done_count'];
		} else {
			$data        = $this->get_pages_data( $paged );
			$page_groups = $data['groups'];
			$max_pages   = $data['max_pages'];
		}

		require OVERSIGHT_A11Y_DIR . 'includes/Admin/views/alts.php';
	}

	/**
	 * Collect published posts (paginated) and the images each one uses.
	 *
	 * @param int $paged Current page number (1-based).
	 * @return array{groups:array,max_pages:int}
	 */
	protected function get_pages_data( $paged ) {
		$types = get_post_types( array( 'public' => true ) );
		unset( $types['attachment'] );
		$types = array_values( $types );

		$query = new \WP_Query(
			array(
				'post_type'              => $types,
				'post_status'            => 'publish',
				'posts_per_page'         => self::PAGES_PER_PAGE,
				'paged'                  => $paged,
				'orderby'                => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$groups = array();

		foreach ( $query->posts as $post ) {
			$images = $this->collect_post_images( $post );
			if ( empty( $images ) ) {
				continue;
			}
			$groups[] = array(
				'post'      => $post,
				'permalink' => get_permalink( $post ),
				'images'    => $images,
			);
		}

		return array(
			'groups'    => $groups,
			'max_pages' => max( 1, (int) $query->max_num_pages ),
		);
	}

	/**
	 * Extract the image entries used by a single post.
	 *
	 * Attachment entries are deduped by ID; external (unresolvable) images are
	 * deduped by src.
	 *
	 * @param \WP_Post $post Post object.
	 * @return array List of image entries.
	 */
	protected function collect_post_images( $post ) {
		$attachments = array(); // id => entry.
		$externals   = array(); // src => entry.

		// Featured image first.
		$thumb_id = (int) get_post_thumbnail_id( $post );
		if ( $thumb_id > 0 ) {
			$attachments[ $thumb_id ] = $this->attachment_entry( $thumb_id );
		}

		$content = (string) $post->post_content;
		if ( '' !== $content && preg_match_all( '/<img\b[^>]*>/i', $content, $matches ) ) {
			foreach ( $matches[0] as $tag ) {
				$id = $this->attachment_id_from_tag( $tag );

				if ( $id > 0 ) {
					if ( ! isset( $attachments[ $id ] ) ) {
						$attachments[ $id ] = $this->attachment_entry( $id );
					}
					continue;
				}

				// Unresolvable — treat as an external image (read-only card).
				$src = $this->attr_from_tag( $tag, 'src' );
				if ( '' === $src ) {
					continue;
				}
				if ( ! isset( $externals[ $src ] ) ) {
					$externals[ $src ] = array(
						'type' => 'external',
						'src'  => $src,
						'alt'  => $this->attr_from_tag( $tag, 'alt' ),
					);
				}
			}
		}

		return array_merge( array_values( $attachments ), array_values( $externals ) );
	}

	/**
	 * Build an attachment image entry.
	 *
	 * @param int $id Attachment ID.
	 * @return array
	 */
	protected function attachment_entry( $id ) {
		return array(
			'type' => 'attachment',
			'id'   => (int) $id,
			'alt'  => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		);
	}

	/**
	 * Resolve an attachment ID from a single <img> tag.
	 *
	 * Prefers the wp-image-{ID} class; falls back to resolving the src via
	 * attachment_url_to_postid() after stripping a -WxH size suffix.
	 *
	 * @param string $tag The full <img ...> tag.
	 * @return int Attachment ID, or 0 if unresolvable.
	 */
	protected function attachment_id_from_tag( $tag ) {
		if ( preg_match( '/wp-image-(\d+)/', $tag, $m ) ) {
			return (int) $m[1];
		}

		$src = $this->attr_from_tag( $tag, 'src' );
		if ( '' === $src ) {
			return 0;
		}

		// Strip a -WxH size suffix before the extension (e.g. foo-300x200.jpg).
		$full = preg_replace( '/-\d+x\d+(\.[a-zA-Z0-9]+)$/', '$1', $src );

		$id = attachment_url_to_postid( $full );
		if ( ! $id && $full !== $src ) {
			$id = attachment_url_to_postid( $src );
		}

		return (int) $id;
	}

	/**
	 * Read a single attribute value from an <img> tag.
	 *
	 * @param string $tag  The full <img ...> tag.
	 * @param string $attr Attribute name (e.g. 'src', 'alt').
	 * @return string Attribute value (may be empty).
	 */
	protected function attr_from_tag( $tag, $attr ) {
		$pattern = '/\b' . preg_quote( $attr, '/' ) . '\s*=\s*("([^"]*)"|\'([^\']*)\')/i';
		if ( preg_match( $pattern, $tag, $m ) ) {
			return isset( $m[3] ) && '' !== $m[3] ? $m[3] : $m[2];
		}
		return '';
	}

	/**
	 * Query image attachments for the Media Library view, with accurate counts.
	 *
	 * @param int    $paged Current page number (1-based).
	 * @param string $tab   'missing' or 'done'.
	 * @return array{items:array,max_pages:int,missing_count:int,done_count:int}
	 */
	protected function get_media_data( $paged, $tab ) {
		$missing_meta = array(
			'relation' => 'OR',
			array(
				'key'     => '_wp_attachment_image_alt',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_wp_attachment_image_alt',
				'value'   => '',
				'compare' => '=',
			),
		);

		$done_meta = array(
			'relation' => 'AND',
			array(
				'key'     => '_wp_attachment_image_alt',
				'compare' => 'EXISTS',
			),
			array(
				'key'     => '_wp_attachment_image_alt',
				'value'   => '',
				'compare' => '!=',
			),
		);

		$meta_query = ( 'done' === $tab ) ? $done_meta : $missing_meta;

		$query = new \WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => 'image',
				'posts_per_page'         => self::MEDIA_PER_PAGE,
				'paged'                  => $paged,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'meta_query'             => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'update_post_term_cache' => false,
			)
		);

		$items = array();
		foreach ( $query->posts as $att ) {
			$items[] = $this->attachment_entry( $att->ID );
		}

		return array(
			'items'         => $items,
			'max_pages'     => max( 1, (int) $query->max_num_pages ),
			'missing_count' => $this->count_media( $missing_meta ),
			'done_count'    => $this->count_media( $done_meta ),
		);
	}

	/**
	 * Lightweight count of image attachments matching a meta query.
	 *
	 * @param array $meta_query Meta query clause.
	 * @return int Total matching attachments.
	 */
	protected function count_media( $meta_query ) {
		$query = new \WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => 'image',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => false,
				'meta_query'             => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		return (int) $query->found_posts;
	}
}
