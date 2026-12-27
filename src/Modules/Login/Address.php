<?php
namespace HexaAddOns\Modules\Login;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/**
 * Own login address. The request for it loads wp-login.php of WordPress, and links to wp-login.php lead to it.
 * For people who are not logged in wp-login.php and the dashboard answer "not found".
 */
final class Address {

	public const NOTE    = 'hexa_addons_login_note';
	private const TAKEN  = array( 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'wp-login', 'wp-login-php', 'admin', 'login', 'dashboard', 'feed', 'index', 'index-php', 'embed', 'page', 'search' );
	private const PUBLIC = array( 'postpass' ); // Pages with a password send their form there.

	private static bool $here = false;

	public static function init(): void {
		if ( '' === self::slug() ) {
			return;
		}
		self::$here = self::asked();
		if ( self::$here ) {
			// is_login() of WordPress and other plugins look at these two.
			$GLOBALS['pagenow']     = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- this is the login screen.
			$_SERVER['SCRIPT_NAME'] = '/' . self::slug();
			add_action( 'wp_loaded', array( self::class, 'serve' ), 99 );
		}
		add_action( 'init', array( self::class, 'guard' ), 1 );
		add_filter( 'site_url', array( self::class, 'link' ), 99, 3 );
		add_filter( 'network_site_url', array( self::class, 'link' ), 99, 3 );
		add_filter( 'wp_redirect', array( self::class, 'redirect' ), 99, 2 );
		add_filter( 'retrieve_password_message', array( self::class, 'plain' ), 5 );
	}

	/** Checked when it was saved; '' = the usual address. */
	public static function slug(): string {
		$set = is_multisite() ? array() : Module::set();
		return sanitize_title( (string) ( $set['url'] ?? '' ) );
	}

	public static function url(): string {
		return '' === get_option( 'permalink_structure' ) ? home_url( '/?' . self::slug() ) : home_url( user_trailingslashit( '/' . self::slug() ) );
	}

	/** Path of the request without slashes at the ends. */
	private static function path(): string {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		return trim( rawurldecode( (string) wp_parse_url( 'http://x' . $uri, PHP_URL_PATH ) ), '/' );
	}

	private static function asked(): bool {
		$path = self::path();
		$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		$path = '' !== $home && str_starts_with( $path . '/', $home . '/' ) ? ltrim( substr( $path, strlen( $home ) ), '/' ) : $path;
		if ( '' === get_option( 'permalink_structure' ) ) {
			return in_array( $path, array( '', 'index.php' ), true ) && isset( $_GET[ self::slug() ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which page is asked for.
		}
		return self::slug() === $path;
	}

	/** @param mixed $url @param mixed $path @param mixed $scheme */
	public static function link( $url, $path = '', $scheme = null ): string {
		$path = ltrim( (string) $path, '/' );
		if ( ! str_starts_with( $path, 'wp-login.php' ) || 1 === preg_match( '/[?&]action=(' . implode( '|', self::PUBLIC ) . ')\b/', $path ) ) {
			return (string) $url;
		}
		$query = (string) wp_parse_url( $path, PHP_URL_QUERY );
		$new   = set_url_scheme( self::url(), is_string( $scheme ) ? $scheme : null );
		return $new . ( '' !== $query ? ( str_contains( $new, '?' ) ? '&' : '?' ) . $query : '' );
	}

	/** WordPress sometimes writes "wp-login.php?checkemail=confirm" itself. @param mixed $url @param mixed $status */
	public static function redirect( $url, $status = 302 ): string {
		$url = (string) $url;
		// redirect_canonical() takes old addresses such as /wp-register.php to the login screen, which would show where it is.
		if ( 301 === (int) $status && ! self::$here && ! is_user_logged_in() && doing_action( 'template_redirect' ) && str_starts_with( $url, self::url() ) ) {
			self::missing();
		}
		if ( 1 === preg_match( '~^/?(wp-login\.php.*)$~', $url, $m ) ) {
			return self::link( $url, $m[1] );
		}
		return $url;
	}

	/** Another module (Customer account) looks for the usual address in this message to replace it with its own page. @param mixed $text */
	public static function plain( $text ): string {
		return '' === (string) ( Options::stored( 'account' )['page'] ?? '' ) ? (string) $text : (string) preg_replace( '~' . preg_quote( self::url(), '~' ) . '[?&](?=\S*action=rp)~', trailingslashit( (string) get_option( 'siteurl' ) ) . 'wp-login.php?', (string) $text );
	}

	public static function guard(): void {
		remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 ); // It takes /login and /admin to the login screen.
		if ( self::$here || is_user_logged_in() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		// This file is no longer in WordPress, so most servers give the request to index.php.
		$file   = 'wp-register.php' === basename( self::path() ) ? 'wp-register.php' : (string) ( $GLOBALS['pagenow'] ?? '' );
		$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which page is asked for.
		if ( 'wp-login.php' === $file ? in_array( $action, self::PUBLIC, true ) : ( ! in_array( $file, array( 'wp-register.php', 'wp-signup.php', 'wp-activate.php' ), true ) && ( ! is_admin() || 'admin-post.php' === $file ) ) ) {
			return;
		}
		self::missing();
	}

	private static function missing(): never {
		nocache_headers();
		wp_die( esc_html__( 'This page does not exist. If you work on this site, log in at the address you were given.', 'hexaaddons' ), esc_html__( 'Page not found', 'hexaaddons' ), array( 'response' => 404, 'link_url' => esc_url( home_url( '/' ) ), 'link_text' => esc_html__( 'Go to the home page', 'hexaaddons' ) ) );
	}

	public static function serve(): void {
		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- read by cache plugins.
		do_action( 'litespeed_control_set_nocache', 'login' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of LiteSpeed Cache.
		global $error, $interim_login, $action, $user_login; // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- wp-login.php expects to run in the global scope.
		require_once ABSPATH . 'wp-login.php';
		exit;
	}

	/** Why an address cannot be used; '' when it can. */
	public static function problem( string $slug ): string {
		if ( '' === $slug ) {
			return '';
		}
		if ( is_multisite() ) {
			return __( 'The own login address does not work in a network of sites.', 'hexaaddons' );
		}
		if ( strlen( $slug ) < 4 || in_array( $slug, self::TAKEN, true ) ) {
			return __( 'This login address is too easy to guess or is used by WordPress. Choose another one.', 'hexaaddons' );
		}
		return get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) ) ? __( 'A page with this address already exists. Choose another login address.', 'hexaaddons' ) : '';
	}

	/** After the settings were saved: a wrong address is not used, a new one is sent to the person who set it. */
	public static function saved( string $old, string $new ): void {
		$slug  = sanitize_title( $new );
		$wrong = self::problem( $slug );
		if ( '' !== $new && '' === $slug ) {
			$wrong = __( 'Use letters, digits and dashes in the login address.', 'hexaaddons' );
		}
		if ( '' !== $wrong ) {
			$slug = '' === self::problem( sanitize_title( $old ) ) ? sanitize_title( $old ) : '';
			set_transient( self::NOTE, $wrong, 5 * MINUTE_IN_SECONDS );
		}
		if ( $slug !== $new ) {
			update_option( Options::name( 'login' ), array( 'url' => $slug ) + Options::stored( 'login' ), true );
			Options::reset();
		}
		if ( '' !== $slug && $slug !== sanitize_title( $old ) && ! Module::off() ) {
			$user = wp_get_current_user();
			$name = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
			/* translators: %s: site name */
			wp_mail( $user->user_email ?: (string) get_option( 'admin_email' ), sprintf( __( 'New login address - %s', 'hexaaddons' ), $name ), __( 'From now on you log in to your site here:', 'hexaaddons' ) . "\n" . self::url() . "\n\n" . __( 'If this address ever stops working, add this line to wp-config.php and use wp-login.php again:', 'hexaaddons' ) . "\ndefine( 'HEXA_ADDONS_LOGIN_OFF', true );" );
		}
	}
}
