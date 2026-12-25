<?php
namespace HexaAddOns\Modules\Maintenance;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/**
 * Decides who sees the site while it is closed and what the others get.
 * The log-in page, the admin, cron, robots.txt and form submissions are never blocked.
 */
final class Gate {

	public const PARAM = 'hexa_preview';
	public const TOKEN = '/^[A-Za-z0-9_-]{8,64}$/';
	private const COOKIE = 'hxa_preview';

	public static function init(): void {
		if ( 'off' === self::mode() ) {
			return;
		}
		add_action( 'init', array( self::class, 'preview_link' ), 1 );
		add_filter( 'request', array( self::class, 'request' ), PHP_INT_MAX );
		add_action( 'template_redirect', array( self::class, 'show' ), -100 );
		add_filter( 'rest_pre_dispatch', array( self::class, 'rest' ), 10, 3 );
		add_action( 'admin_bar_menu', array( self::class, 'admin_bar' ), 100 );
	}

	/** off | soon | maintenance; off once the opening date has passed. */
	public static function mode(): string {
		$mode = (string) ( Options::stored( 'maintenance' )['mode'] ?? '' );
		if ( ! in_array( $mode, array( 'soon', 'maintenance' ), true ) ) {
			return 'off';
		}
		$until = self::until();
		return $until && $until <= time() ? 'off' : $mode;
	}

	/** Opening time as a Unix timestamp, 0 when not set. */
	public static function until(): int {
		$raw = (string) ( Options::stored( 'maintenance' )['until'] ?? '' );
		if ( '' === $raw ) {
			return 0;
		}
		$date = date_create_immutable( $raw, wp_timezone() );
		return $date ? $date->getTimestamp() : 0;
	}

	private static function cookie_value( string $token ): string {
		return substr( hash_hmac( 'sha256', $token, wp_salt( 'auth' ) ), 0, 32 );
	}

	/** Whether the current visitor sees the real site. */
	public static function allowed(): bool {
		if ( current_user_can( 'edit_posts' ) ) {
			return true;
		}
		$token  = (string) ( Options::stored( 'maintenance' )['token'] ?? '' );
		$cookie = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		$ok     = 1 === preg_match( self::TOKEN, $token ) && hash_equals( self::cookie_value( $token ), $cookie );
		/**
		 * Let more visitors in while the site is closed.
		 *
		 * @param bool $ok Whether this visitor sees the site.
		 */
		return (bool) apply_filters( 'hexa_addons_maintenance_allowed', $ok );
	}

	/** ?hexa_preview=<password>: remember the visitor for a week and drop the password from the address. */
	public static function preview_link(): void {
		if ( ! isset( $_GET[ self::PARAM ] ) || is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the password itself is the check.
			return;
		}
		$given = sanitize_text_field( wp_unslash( $_GET[ self::PARAM ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token = (string) ( Options::stored( 'maintenance' )['token'] ?? '' );
		if ( 1 !== preg_match( self::TOKEN, $token ) || ! hash_equals( $token, $given ) ) {
			return;
		}
		setcookie( self::COOKIE, self::cookie_value( $token ), array( 'expires' => time() + WEEK_IN_SECONDS, 'path' => COOKIEPATH ?: '/', 'domain' => (string) COOKIE_DOMAIN, 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		nocache_headers();
		wp_safe_redirect( remove_query_arg( self::PARAM ) );
		exit;
	}

	/** The chosen page, when it can be shown. */
	private static function page(): int {
		$id = absint( Options::stored( 'maintenance' )['page'] ?? 0 );
		return $id && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/**
	 * Every address leads to the chosen page.
	 *
	 * @param array<string,mixed> $vars Query variables.
	 * @return array<string,mixed>
	 */
	public static function request( $vars ): array {
		$vars = (array) $vars;
		if ( is_admin() || isset( $vars['robots'] ) || isset( $vars['favicon'] ) || isset( $vars['rest_route'] ) || self::allowed() ) {
			return $vars;
		}
		$page = self::page();
		return $page ? array( 'page_id' => $page ) : array();
	}

	public static function show(): void {
		if ( is_robots() || is_favicon() || self::allowed() ) {
			return;
		}
		remove_action( 'template_redirect', 'redirect_canonical' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- standard constant read by page-cache plugins.
		}
		nocache_headers();
		$closed = 'maintenance' === self::mode();
		status_header( $closed ? 503 : 200 );
		if ( $closed ) {
			$until = self::until();
			header( 'Retry-After: ' . ( $until ? max( 60, $until - time() ) : HOUR_IN_SECONDS ) );
		}
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		if ( ! self::page() ) {
			require __DIR__ . '/view.php';
			exit;
		}
	}

	/**
	 * Content is not readable through the REST API either while the site is closed.
	 *
	 * @param mixed            $result  Response so far.
	 * @param \WP_REST_Server  $server  Server.
	 * @param \WP_REST_Request $request Request.
	 */
	public static function rest( $result, $server, $request ) {
		if ( null !== $result || 1 !== preg_match( '#^/(wp/v2|wc/store|oembed|hexa-addons/v1/(search|events))#', (string) $request->get_route() ) || self::allowed() ) {
			return $result;
		}
		return new \WP_Error( 'hexaaddons_closed', __( 'The site is closed for now.', 'hexaaddons' ), array( 'status' => 503 ) );
	}

	/** @param \WP_Admin_Bar $bar Toolbar. */
	public static function admin_bar( $bar ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'hxa-maintenance',
				'title' => '<span style="background:#b45309;color:#fff;padding:2px 8px;border-radius:3px">' . esc_html( 'soon' === self::mode() ? __( 'Coming soon mode', 'hexaaddons' ) : __( 'Maintenance mode', 'hexaaddons' ) ) . '</span>',
				'href'  => \HexaAddOns\Admin\Screen::url( array( 'module' => 'maintenance' ) ),
			)
		);
	}
}
