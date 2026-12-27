<?php
namespace HexaAddOns\Modules\Duplicate;

defined( 'ABSPATH' ) || exit;

/** Makes the copy: the post itself, its terms and its custom fields (the HexaBuilder layout is one of them). */
final class Copier {

	private const ACTION = 'hexa_addons_duplicate';

	/** Records that must stay single, and types with a "Duplicate" of their own (WooCommerce products). */
	private const SKIP_TYPES = array( 'attachment', 'product', 'product_variation', 'shop_order', 'shop_order_refund', 'shop_coupon', 'hexa_form_entry', 'hexa_payment', 'hexa_withdrawal', 'hexa_booking', 'hexa_cart', 'hexa_type', 'hexa_backstock', 'hexa_opinion' );

	/** Data about the original post only. HexaBuilder makes the stylesheet of the copy when it is first viewed. */
	private const SKIP_META = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_wp_desired_post_slug', '_wp_trash_meta_status', '_wp_trash_meta_time', '_hexa_css_hash', '_hexa_css_mode', '_hexa_css_inline', '_hexa_css_stamp', '_pingme', '_encloseme' );

	/** Links between translations (Polylang): a copy is not a translation of the same page. */
	private const SKIP_TAX = array( 'post_translations' );

	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_filter( 'post_row_actions', array( self::class, 'row_action' ), 20, 2 );
		add_filter( 'page_row_actions', array( self::class, 'row_action' ), 20, 2 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle' ) );
		add_action( 'admin_notices', array( self::class, 'notice' ) );
		add_filter( 'removable_query_args', static fn( $args ): array => array_merge( (array) $args, array( 'hxa_copy' ) ) );
	}

	/** May the current user copy this post? */
	public static function allowed( \WP_Post $post ): bool {
		$type = get_post_type_object( $post->post_type );
		return $type && $type->show_ui && ! in_array( $post->post_type, self::SKIP_TYPES, true )
			&& 'trash' !== $post->post_status
			&& current_user_can( $type->cap->create_posts )
			&& current_user_can( 'edit_post', $post->ID );
	}

	/**
	 * @param mixed $actions Row actions.
	 * @param mixed $post    Post.
	 */
	public static function row_action( $actions, $post ): array {
		$actions = (array) $actions;
		if ( $post instanceof \WP_Post && self::allowed( $post ) ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . '&post=' . $post->ID ), self::ACTION . '_' . $post->ID );
			/* translators: %s: title */
			$actions['hxa_copy'] = '<a href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( 'Duplicate "%s"', 'hexaaddons' ), get_the_title( $post ) ) ) . '">' . esc_html__( 'Duplicate', 'hexaaddons' ) . '</a>';
		}
		return $actions;
	}

	public static function handle(): void {
		$id = absint( $_GET['post'] ?? 0 );
		check_admin_referer( self::ACTION . '_' . $id );
		$post = get_post( $id );
		if ( ! $post || ! self::allowed( $post ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		$copy = self::copy( $post );
		if ( is_wp_error( $copy ) ) {
			wp_die( esc_html( $copy->get_error_message() ), 500 );
		}
		$back = wp_get_referer();
		$back = $back && str_contains( $back, 'edit.php' ) ? $back : admin_url( 'edit.php?post_type=' . $post->post_type );
		wp_safe_redirect( add_query_arg( 'hxa_copy', $copy, $back ) );
		exit;
	}

	/** @return int|\WP_Error ID of the copy. */
	public static function copy( \WP_Post $post ) {
		$new = wp_insert_post(
			wp_slash(
				array(
					'post_type'      => $post->post_type,
					'post_status'    => 'draft',
					/* translators: %s: title of the original */
					'post_title'     => sprintf( __( '%s (copy)', 'hexaaddons' ), $post->post_title ),
					'post_content'   => $post->post_content,
					'post_excerpt'   => $post->post_excerpt,
					'post_parent'    => $post->post_parent,
					'post_password'  => $post->post_password,
					'menu_order'     => $post->menu_order,
					'comment_status' => $post->comment_status,
					'ping_status'    => $post->ping_status,
					'post_author'    => get_current_user_id(),
				)
			),
			true
		);
		if ( is_wp_error( $new ) ) {
			return $new;
		}
		foreach ( array_diff( get_object_taxonomies( $post->post_type ), self::SKIP_TAX ) as $tax ) {
			$terms = wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) && $terms ) {
				wp_set_object_terms( $new, array_map( 'intval', $terms ), $tax );
			}
		}
		foreach ( (array) get_post_meta( $post->ID ) as $key => $values ) {
			if ( in_array( $key, self::SKIP_META, true ) ) {
				continue;
			}
			delete_post_meta( $new, $key ); // Defaults that a plugin added to the new post.
			foreach ( (array) $values as $value ) {
				add_post_meta( $new, wp_slash( (string) $key ), wp_slash( maybe_unserialize( $value ) ) );
			}
		}
		/**
		 * A copy of a post was made.
		 *
		 * @param int      $new  ID of the copy.
		 * @param \WP_Post $post Original.
		 */
		do_action( 'hexa_addons_duplicated', $new, $post );
		return $new;
	}

	public static function notice(): void {
		$id   = absint( $_GET['hxa_copy'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only a message.
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		echo '<div class="notice notice-success is-dismissible"><p>';
		/* translators: %s: title of the copy */
		echo esc_html( sprintf( __( 'Copy ready as a draft: %s.', 'hexaaddons' ), $post->post_title ) ) . ' ';
		$url   = (string) get_edit_post_link( $id );
		$label = __( 'Edit the copy', 'hexaaddons' );
		if ( get_post_meta( $id, '_hexa_enabled', true ) && is_callable( array( '\HexaBuilder\Builder\Gutenberg_Bridge', 'editor_url' ) ) ) {
			$url   = (string) \HexaBuilder\Builder\Gutenberg_Bridge::editor_url( $id );
			$label = __( 'Edit the copy with HexaBuilder', 'hexaaddons' );
		}
		echo '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>' : '';
		echo '</p></div>';
	}
}
