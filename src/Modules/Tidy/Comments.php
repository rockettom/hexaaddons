<?php
namespace HexaAddOns\Modules\Tidy;

defined( 'ABSPATH' ) || exit;

/** Comments switched off everywhere except product reviews. Nothing is deleted. Notes in the block editor use another way and stay. */
final class Comments {

	public static function init(): void {
		add_action( 'init', array( self::class, 'types' ), 100 );
		add_filter( 'comments_open', array( self::class, 'open' ), 99, 2 );
		add_filter( 'pings_open', '__return_false', 99 );
		add_filter( 'get_comments_number', static fn( $n, $id ) => self::kept( (int) $id ) ? $n : 0, 99, 2 );
		add_filter( 'comments_array', static fn( $list, $id ): array => self::kept( (int) $id ) ? (array) $list : array(), 99, 2 );
		add_filter( 'widget_comments_args', static fn( $args ): array => array( 'post_type' => 'product' ) + (array) $args );
		add_filter( 'rest_comment_query', array( self::class, 'rest' ), 99, 2 );
		add_filter( 'feed_links_show_comments_feed', '__return_false' );
		add_action( 'template_redirect', array( self::class, 'feed' ), 1 );
		add_action( 'admin_menu', array( self::class, 'menu' ), 99 );
		add_action( 'load-edit-comments.php', array( self::class, 'leave' ) );
		add_action( 'load-options-discussion.php', array( self::class, 'leave' ) );
		add_action( 'admin_bar_menu', static fn( $bar ) => $bar->remove_node( 'comments' ), 99 );
		add_action( 'admin_head-index.php', array( self::class, 'dashboard' ) );
	}

	/** Reviews of products are comments too, but they have their own switch in WooCommerce. */
	private static function kept( int $post ): bool {
		return 'product' === get_post_type( $post );
	}

	public static function types(): void {
		foreach ( get_post_types() as $type ) {
			if ( 'product' !== $type ) {
				foreach ( array( 'comments', 'trackbacks' ) as $what ) {
					post_type_supports( $type, $what ) && remove_post_type_support( $type, $what );
				}
			}
		}
	}

	public static function open( $open, $id ): bool {
		return $open && self::kept( (int) $id );
	}

	/** Old comments are not listed for visitors through the REST API either. */
	public static function rest( $args, $request ): array {
		return current_user_can( 'moderate_comments' ) || 'note' === $request['type'] ? (array) $args : array( 'post_type' => 'product' ) + (array) $args;
	}

	public static function feed(): void {
		if ( is_comment_feed() && ! is_singular( 'product' ) ) {
			wp_safe_redirect( is_singular() ? (string) get_permalink() : home_url( '/' ), 301 );
			exit;
		}
	}

	public static function menu(): void {
		remove_menu_page( 'edit-comments.php' );
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}

	public static function leave(): void {
		wp_safe_redirect( admin_url() );
		exit;
	}

	/** "Activity" on the first screen shows comments and "At a Glance" counts them. */
	public static function dashboard(): void {
		echo '<style>#latest-comments,#dashboard_right_now .comment-count,#dashboard_right_now .comment-mod-count{display:none!important}</style>';
	}
}
