<?php
namespace HexaAddOns\Modules\Gsignin;

defined( 'ABSPATH' ) || exit;

/** The way through Google: to the sign-in page, back with a code, the code for the data of the person, and in. */
final class Flow {

	public const META   = '_hexa_google_sub';
	private const COOKIE = 'hexa_gs';
	private const AUTH   = 'https://accounts.google.com/o/oauth2/v2/auth';
	private const TOKEN  = 'https://oauth2.googleapis.com/token';

	public static function init(): void {
		add_action( 'admin_post_nopriv_hexa_gsignin', array( self::class, 'start' ) );
		add_action( 'admin_post_hexa_gsignin', array( self::class, 'start' ) );
		add_action( 'admin_post_nopriv_hexa_gsignin_cb', array( self::class, 'back' ) );
		add_action( 'admin_post_hexa_gsignin_cb', array( self::class, 'back' ) );
		foreach ( array( 'login_form', 'register_form', 'woocommerce_login_form_end', 'woocommerce_register_form_end' ) as $hook ) {
			add_action( $hook, array( self::class, 'button' ) );
		}
		add_filter( 'login_message', array( self::class, 'message' ) );
	}

	public static function callback_url(): string {
		return admin_url( 'admin-post.php?action=hexa_gsignin_cb' );
	}

	public static function button(): void {
		$set = Module::set();
		if ( ! $set || is_user_logged_in() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only passes on the address to go to after logging in.
		$to    = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( (string) $_REQUEST['redirect_to'] ) ) : '';
		$url   = add_query_arg( array( 'action' => 'hexa_gsignin', 'redirect_to' => rawurlencode( $to ) ), admin_url( 'admin-post.php' ) );
		$label = '' !== trim( (string) $set['label'] ) ? (string) $set['label'] : __( 'Sign in with Google', 'hexaaddons' );
		echo '<p class="hxa-gsignin" style="margin:12px 0;text-align:center"><a class="button button-large hxa-gsignin__btn" style="display:inline-block;width:100%;text-align:center;box-sizing:border-box" rel="nofollow" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';
	}

	/** Why a try failed, on the login screen. @param mixed $message */
	public static function message( $message ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- picks one of the texts below.
		$code = isset( $_GET['hxa-gs'] ) ? sanitize_key( wp_unslash( (string) $_GET['hxa-gs'] ) ) : '';
		$say  = array(
			'failed'  => __( 'Signing in with Google did not work. Please try again.', 'hexaaddons' ),
			'mail'    => __( 'Google has not confirmed your e-mail address, so we cannot sign you in.', 'hexaaddons' ),
			'none'    => __( 'There is no account for this e-mail address. Sign up first.', 'hexaaddons' ),
			'staff'   => __( 'This account cannot be opened with Google. Please log in with your password.', 'hexaaddons' ),
			'other'   => __( 'This account is linked to a different Google account.', 'hexaaddons' ),
			'cancel'  => __( 'Signing in with Google was cancelled.', 'hexaaddons' ),
		);
		return (string) $message . ( isset( $say[ $code ] ) ? '<div id="login_error" class="notice notice-error" style="padding:10px;margin:0 0 16px">' . esc_html( $say[ $code ] ) . '</div>' : '' );
	}

	private static function login_url( string $code ): string {
		return add_query_arg( 'hxa-gs', $code, wp_login_url() );
	}

	public static function start(): void {
		$set = Module::set();
		if ( ! $set ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the visitor has no session yet; the state below protects the way back.
		$to    = isset( $_GET['redirect_to'] ) ? esc_url_raw( rawurldecode( wp_unslash( (string) $_GET['redirect_to'] ) ) ) : '';
		$nonce = bin2hex( random_bytes( 16 ) );
		$state = $nonce . '.' . hash_hmac( 'sha256', $nonce, wp_salt( 'auth' ) );
		set_transient( 'hxa_gs_' . $nonce, $to, 10 * MINUTE_IN_SECONDS );
		setcookie( self::COOKIE, $nonce, array( 'expires' => time() + 600, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		$url = add_query_arg(
			array(
				'client_id'     => (string) $set['id'],
				'redirect_uri'  => self::callback_url(),
				'response_type' => 'code',
				'scope'         => 'openid email profile',
				'state'         => $state,
				'prompt'        => 'select_account',
			),
			self::AUTH
		);
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Google.
		exit;
	}

	public static function back(): void {
		$set = Module::set();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the signed state below is the protection.
		$state  = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['state'] ) ) : '';
		$code   = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['code'] ) ) : '';
		$cancel = isset( $_GET['error'] );
		$cookie = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( (string) $_COOKIE[ self::COOKIE ] ) ) : '';
		// phpcs:enable
		$go = static function ( string $why ): void {
			wp_safe_redirect( self::login_url( $why ) );
			exit;
		};
		if ( ! $set ) {
			$go( 'failed' );
		}
		setcookie( self::COOKIE, '', array( 'expires' => time() - 3600, 'path' => '/' ) );
		[ $nonce, $mac ] = array_pad( explode( '.', $state, 2 ), 2, '' );
		if ( $cancel ) {
			$go( 'cancel' );
		}
		if ( '' === $code || '' === $nonce || ! hash_equals( hash_hmac( 'sha256', $nonce, wp_salt( 'auth' ) ), $mac ) || ! hash_equals( $nonce, $cookie ) ) {
			$go( 'failed' );
		}
		$to = get_transient( 'hxa_gs_' . $nonce );
		if ( false === $to ) {
			$go( 'failed' );
		}
		delete_transient( 'hxa_gs_' . $nonce );
		$who = self::person( $set, $code );
		if ( ! is_array( $who ) ) {
			$go( 'failed' );
		}
		$user = self::user( $set, $who );
		if ( ! $user instanceof \WP_User ) {
			$go( (string) $user );
		}
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true );
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- the hook of WordPress.
		wp_safe_redirect( '' !== (string) $to ? (string) $to : ( function_exists( 'wc_get_page_permalink' ) && user_can( $user, 'customer' ) ? (string) wc_get_page_permalink( 'myaccount' ) : home_url( '/' ) ) );
		exit;
	}

	/**
	 * What Google says about the person; the data come straight from Google over a secure connection.
	 *
	 * @param array<string,mixed> $set Settings.
	 * @return array{sub:string,email:string,name:string}|null
	 */
	public static function person( array $set, string $code ): ?array {
		$resp = wp_remote_post(
			self::TOKEN,
			array(
				'timeout' => 10,
				'body'    => array(
					'code'          => $code,
					'client_id'     => (string) $set['id'],
					'client_secret' => (string) $set['secret'],
					'redirect_uri'  => self::callback_url(),
					'grant_type'    => 'authorization_code',
				),
			)
		);
		if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
			return null;
		}
		$body  = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		$parts = explode( '.', is_array( $body ) ? (string) ( $body['id_token'] ?? '' ) : '' );
		if ( 3 !== count( $parts ) ) {
			return null;
		}
		$claims = json_decode( (string) base64_decode( strtr( $parts[1], '-_', '+/' ), true ), true );
		if ( ! is_array( $claims ) ) {
			return null;
		}
		$aud = $claims['aud'] ?? '';
		$ok  = in_array( (string) ( $claims['iss'] ?? '' ), array( 'https://accounts.google.com', 'accounts.google.com' ), true )
			&& ( $aud === (string) $set['id'] || ( is_array( $aud ) && in_array( (string) $set['id'], $aud, true ) ) )
			&& (int) ( $claims['exp'] ?? 0 ) > time() - 60
			&& '' !== (string) ( $claims['sub'] ?? '' );
		if ( ! $ok ) {
			return null;
		}
		return array(
			'sub'      => (string) $claims['sub'],
			'email'    => strtolower( (string) ( $claims['email'] ?? '' ) ),
			'verified' => true === ( $claims['email_verified'] ?? false ) || 'true' === ( $claims['email_verified'] ?? '' ) ? '1' : '',
			'name'     => (string) ( $claims['name'] ?? '' ),
		);
	}

	/**
	 * The account of the person.
	 *
	 * @param array<string,mixed> $set Settings.
	 * @param array<string,string> $who Data from Google.
	 * @return \WP_User|string User, or the code of what went wrong.
	 */
	public static function user( array $set, array $who ) {
		if ( ! is_email( $who['email'] ) || '1' !== ( $who['verified'] ?? '' ) ) {
			return 'mail';
		}
		$user = get_user_by( 'email', $who['email'] );
		if ( ! $user ) {
			if ( empty( $set['create'] ) ) {
				return 'none';
			}
			$role = (string) $set['role'];
			$role = 'customer' === $role && get_role( 'customer' ) ? 'customer' : ( 'subscriber' === $role ? 'subscriber' : (string) get_option( 'default_role', 'subscriber' ) );
			$base = sanitize_user( (string) strstr( $who['email'], '@', true ), true );
			$name = '' !== $base ? $base : 'user';
			for ( $i = 2; username_exists( $name ); $i++ ) {
				$name = ( '' !== $base ? $base : 'user' ) . $i;
			}
			$id = wp_insert_user(
				array(
					'user_login'   => $name,
					'user_email'   => $who['email'],
					'user_pass'    => wp_generate_password( 32, true, true ),
					'display_name' => '' !== $who['name'] ? $who['name'] : $name,
					'role'         => $role,
				)
			);
			if ( is_wp_error( $id ) ) {
				return 'failed';
			}
			update_user_meta( (int) $id, self::META, $who['sub'] );
			return new \WP_User( (int) $id );
		}
		$known = (string) get_user_meta( $user->ID, self::META, true );
		if ( '' !== $known && $known !== $who['sub'] ) {
			return 'other';
		}
		if ( empty( $set['staff'] ) && ( user_can( $user, 'edit_posts' ) || user_can( $user, 'manage_woocommerce' ) || user_can( $user, 'manage_options' ) ) ) {
			return 'staff';
		}
		if ( '' === $known ) {
			update_user_meta( $user->ID, self::META, $who['sub'] );
		}
		return $user;
	}
}
