<?php
namespace HexaAddOns\Modules\Tidy;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Own order of posts, pages and other types: kept in menu_order, the column WordPress has for it. */
final class Order {

	private const COL = 'hxa_order';

	public static function init(): void {
		add_action( 'pre_get_posts', array( self::class, 'query' ) );
		if ( is_admin() ) {
			add_action( 'load-edit.php', array( self::class, 'screen' ) );
			add_action( 'wp_ajax_hexa_addons_order', array( self::class, 'save' ) );
		}
	}

	/** @return array<string,string> Types that can be put in order. Products have their own sorting in WooCommerce, our events go by date. */
	public static function types(): array {
		$out = array();
		foreach ( get_post_types( array( 'public' => true, 'show_ui' => true ), 'objects' ) as $type ) {
			if ( ! in_array( $type->name, array( 'attachment', 'product' ), true ) && ! str_starts_with( $type->name, 'hexa_' ) ) {
				$out[ $type->name ] = $type->labels->name;
			}
		}
		return $out;
	}

	private static function on( string $type ): bool {
		return '' !== $type && ! empty( Options::stored( 'tidy' )[ 'o_' . $type ] );
	}

	/** @param \WP_Query $q */
	public static function query( $q ): void {
		$type = $q->get( 'post_type' );
		$type = is_array( $type ) ? ( 1 === count( $type ) ? (string) reset( $type ) : '' ) : (string) $type;
		if ( '' === $type && $q->is_main_query() && ( $q->is_home() || $q->is_category() || $q->is_tag() || $q->is_author() ) ) {
			$type = 'post';
		}
		if ( ! self::on( $type ) || $q->is_search() || $q->is_feed() || $q->is_singular() || ! empty( $q->get( 'orderby' ) ) ) {
			return;
		}
		if ( is_admin() ? ! $q->is_main_query() || ! self::plain_list() : wp_doing_cron() ) {
			return;
		}
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC', 'ID' => 'DESC' ) );
	}

	/** The list in the dashboard as it opens: not sorted by a column and not searched. */
	private static function plain_list(): bool {
		return empty( $_GET['orderby'] ) && empty( $_GET['s'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- how the list is shown.
	}

	public static function screen(): void {
		$screen = get_current_screen();
		$type   = $screen ? $screen->post_type : '';
		$object = get_post_type_object( $type );
		$status = isset( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which list is shown.
		if ( ! $object || ! self::on( $type ) || ! current_user_can( $object->cap->edit_others_posts ) || ! self::plain_list() || 'trash' === $status ) {
			return;
		}
		add_filter( 'manage_' . $type . '_posts_columns', static fn( $cols ): array => array( self::COL => '<span class="screen-reader-text">' . esc_html__( 'Order', 'hexaaddons' ) . '</span>' ) + (array) $cols, 99 );
		add_action( 'manage_' . $type . '_posts_custom_column', array( self::class, 'handle' ), 10, 2 );
		add_filter( 'list_table_primary_column', static fn( $c ) => self::COL === $c ? 'title' : $c );
		add_action(
			'admin_enqueue_scripts',
			static function () use ( $type ): void {
				wp_enqueue_script( 'hxa-order', HEXAADDONS_URL . 'assets/tidy/order.js', array( 'jquery-ui-sortable' ), HEXAADDONS_VERSION, true );
				wp_enqueue_style( 'hxa-order', HEXAADDONS_URL . 'assets/tidy/order.css', array(), HEXAADDONS_VERSION );
				wp_localize_script(
					'hxa-order',
					'hxaOrder',
					array(
						'nonce' => wp_create_nonce( 'hexa_addons_order_' . $type ),
						'type'  => $type,
						'tree'  => is_post_type_hierarchical( $type ),
						'saved' => __( 'The new order is saved.', 'hexaaddons' ),
						'error' => __( 'The order was not saved. Reload the page and try again.', 'hexaaddons' ),
					)
				);
			}
		);
	}

	public static function handle( $col, $id ): void {
		if ( self::COL === $col ) {
			/* translators: %s: title of a post */
			echo '<button type="button" class="hxa-order__handle" aria-label="' . esc_attr( sprintf( __( 'Move "%s": drag, or use the up and down arrow keys', 'hexaaddons' ), get_the_title( (int) $id ) ) ) . '"><span class="dashicons dashicons-menu" aria-hidden="true"></span></button>';
		}
	}

	public static function save(): void {
		$type   = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$object = get_post_type_object( $type );
		if ( ! check_ajax_referer( 'hexa_addons_order_' . $type, 'nonce', false ) || ! $object || ! self::on( $type ) || ! current_user_can( $object->cap->edit_others_posts ) ) {
			wp_send_json_error( null, 403 );
		}
		$ids = isset( $_POST['ids'] ) && is_string( $_POST['ids'] ) ? wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) : array();
		self::arrange( $type, $ids );
		\HexaAddOns\Page_Cache::purge();
		wp_send_json_success();
	}

	/**
	 * Puts the given posts in this order. Only their own places are used, so the posts of other pages of the list stay
	 * where they were. Pages are put in order among the pages of the same parent.
	 *
	 * @param int[] $ids
	 */
	public static function arrange( string $type, array $ids ): void {
		global $wpdb;
		$all = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_parent, menu_order FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ( 'trash', 'auto-draft', 'inherit' ) ORDER BY menu_order ASC, " . ( is_post_type_hierarchical( $type ) ? 'post_title ASC, ID ASC' : 'post_date DESC, ID DESC' ), $type ) ); // phpcs:ignore WordPress.DB -- the whole order is needed; the changing part is one of two constant texts.
		$groups = array();
		foreach ( $all as $row ) {
			$groups[ is_post_type_hierarchical( $type ) ? (int) $row->post_parent : 0 ][ (int) $row->ID ] = (int) $row->menu_order;
		}
		foreach ( $groups as $group ) {
			$moved = array_values( array_filter( $ids, static fn( int $id ): bool => isset( $group[ $id ] ) ) );
			if ( count( $moved ) < 2 ) {
				continue;
			}
			$place = 0;
			$next  = 0;
			foreach ( array_keys( $group ) as $id ) {
				$id = in_array( $id, $moved, true ) ? $moved[ $next++ ] : $id;
				++$place;
				if ( $group[ $id ] !== $place ) {
					$wpdb->update( $wpdb->posts, array( 'menu_order' => $place ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the date of the last change must stay; the cache is cleared below.
					clean_post_cache( $id );
				}
			}
		}
	}
}
