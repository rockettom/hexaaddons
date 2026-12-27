<?php
namespace HexaAddOns\Modules\Login;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Limit;
use HexaAddOns\Qr;

/**
 * The second step of logging in. After a right password the new session is ended and the visitor goes to a screen of
 * wp-login.php that asks for the code; the session starts only there. Ten recovery codes work once each.
 */
final class Codes {

	public const META     = '_hexa_addons_two';
	public const NEXT     = '_hexa_addons_two_new';
	private const ACTION  = 'hxa_code';
	private const WAIT    = 'hxa_two_';
	private const SHOW    = 'hxa_two_show_';
	private const MINUTES = 10;

	private static string $token  = '';
	private static bool $remember = false;
	private static bool $passed   = false;
	private static bool $app      = false;

	public static function init(): void {
		add_action( 'application_password_did_authenticate', static function (): void {
			self::$app = true;
		} );
		add_filter( 'authenticate', array( self::class, 'password' ), 10001 );
		add_action( 'set_logged_in_cookie', array( self::class, 'session' ), 10, 6 );
		add_action( 'wp_login', array( self::class, 'stop' ), 1, 2 );
		add_action( 'login_form_' . self::ACTION, array( self::class, 'screen' ) );
		if ( is_admin() ) {
			add_action( 'show_user_profile', array( self::class, 'own' ) );
			add_action( 'edit_user_profile', array( self::class, 'other' ) );
			add_action( 'user_profile_update_errors', array( self::class, 'save_own' ), 10, 3 );
			add_action( 'edit_user_profile_update', array( self::class, 'save_other' ) );
			add_action( 'admin_init', array( self::class, 'must' ) );
			add_action( 'admin_notices', array( self::class, 'notices' ) );
		}
	}

	/** @return array{key:string,since:int,back:string[]}|null */
	private static function get( int $user ): ?array {
		$two = $user > 0 ? get_user_meta( $user, self::META, true ) : null;
		return is_array( $two ) && ! empty( $two['key'] ) ? $two : null;
	}

	public static function on( int $user ): bool {
		return null !== self::get( $user );
	}

	// ---- Logging in ----

	/** @param mixed $user */
	public static function password( $user ) {
		if ( ! $user instanceof \WP_User || self::$app || ! self::on( $user->ID ) ) {
			return $user;
		}
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return new \WP_Error( 'hxa_code', esc_html__( 'This account needs a code from an app. Log in on the login screen of WordPress; programs can use an application password.', 'hexaaddons' ) );
		}
		add_filter( 'send_auth_cookies', '__return_false', 99 ); // No cookie leaves before the code.
		return $user;
	}

	/** Remembers the session made after the password. */
	public static function session( $cookie, $expire, $expiration, $user, $scheme, $token ): void {
		self::$token    = (string) $token;
		self::$remember = (int) $expire > 0;
	}

	/** @param mixed $name @param mixed $user */
	public static function stop( $name, $user = null ): void {
		if ( self::$passed || ! $user instanceof \WP_User || ! self::on( $user->ID ) ) {
			return;
		}
		if ( '' !== self::$token ) {
			\WP_Session_Tokens::get_instance( $user->ID )->destroy( self::$token );
		}
		remove_filter( 'send_auth_cookies', '__return_false', 99 );
		wp_clear_auth_cookie();
		wp_set_current_user( 0 );
		$to = '';
		foreach ( array( 'redirect_to', 'redirect', 'to' ) as $key ) { // WordPress, WooCommerce and our own widget.
			$to = '' === $to && isset( $_REQUEST[ $key ] ) && is_string( $_REQUEST[ $key ] ) ? esc_url_raw( wp_unslash( $_REQUEST[ $key ] ) ) : $to; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked by wp_validate_redirect() below.
		}
		if ( '' === $to && 'wp-login.php' !== ( $GLOBALS['pagenow'] ?? '' ) ) {
			$to = (string) wp_get_referer();
		}
		$key = wp_generate_password( 40, false );
		set_transient( self::WAIT . wp_hash( $key ), array( 'user' => $user->ID, 'to' => wp_validate_redirect( $to, '' ), 'remember' => self::$remember ), self::MINUTES * MINUTE_IN_SECONDS );
		$url = add_query_arg( array_filter( array( 'action' => self::ACTION, 'hxa_t' => $key, 'interim-login' => isset( $_REQUEST['interim-login'] ) ? '1' : '' ) ), self::login() ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which look the screen has.
		nocache_headers();
		wp_safe_redirect( $url, 303 );
		exit;
	}

	/** The login screen of WordPress, also when another module sends people to its own page. */
	private static function login(): string {
		return site_url( 'wp-login.php', 'login' );
	}

	/** Is this the current code or an unused recovery code? Works once. */
	private static function valid( int $user, string $typed ): bool {
		$two   = self::get( $user );
		$typed = strtolower( (string) preg_replace( '/[\s-]/', '', $typed ) );
		if ( ! $two ) {
			return false;
		}
		if ( 1 === preg_match( '/^\d{6}$/', $typed ) ) {
			$step = Totp::check( $two['key'], $typed );
			return $step > 0 && ! Limit::hit( 'two-step|' . $user . '|' . $step, 1, 5 * MINUTE_IN_SECONDS );
		}
		foreach ( 8 === strlen( $typed ) ? $two['back'] : array() as $i => $hash ) {
			if ( wp_verify_fast_hash( $typed, $hash ) && ! Limit::hit( 'two-back|' . $user . '|' . $hash, 1, HOUR_IN_SECONDS ) ) {
				unset( $two['back'][ $i ] );
				update_user_meta( $user, self::META, array( 'back' => array_values( $two['back'] ) ) + $two );
				return true;
			}
		}
		return false;
	}

	/** Screen of wp-login.php that asks for the code. */
	public static function screen(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- the random key from the address proves that the password was right.
		$key   = isset( $_REQUEST['hxa_t'] ) && is_string( $_REQUEST['hxa_t'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['hxa_t'] ) ) : '';
		$name  = self::WAIT . wp_hash( $key );
		$wait  = '' !== $key ? get_transient( $name ) : false;
		$user  = is_array( $wait ) ? get_userdata( (int) $wait['user'] ) : false;
		$typed = isset( $_POST['hxa_code'] ) && is_string( $_POST['hxa_code'] ) ? sanitize_text_field( wp_unslash( $_POST['hxa_code'] ) ) : '';
		$small = isset( $_REQUEST['interim-login'] );
		// phpcs:enable
		if ( ! is_array( $wait ) || ! $user ) {
			wp_safe_redirect( self::login() );
			exit;
		}
		$errors = new \WP_Error();
		if ( '' !== $typed ) {
			if ( Limit::hit( 'two|' . $user->ID, 6, 15 * MINUTE_IN_SECONDS ) ) {
				$errors->add( 'hxa_many', esc_html__( 'Too many wrong codes. Please wait 15 minutes.', 'hexaaddons' ) );
			} elseif ( self::valid( $user->ID, $typed ) ) {
				Limit::clear( 'two|' . $user->ID );
				delete_transient( $name );
				self::enter( $user, $wait, $small );
			} else {
				$errors->add( 'hxa_code', esc_html__( 'This code is wrong or has already been used. Wait for the next one and check the clock of the phone.', 'hexaaddons' ) );
			}
		}
		if ( $small ) {
			$GLOBALS['interim_login'] = true; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- read by login_header().
		}
		login_header( __( 'Code from the app', 'hexaaddons' ), '', $errors );
		echo '<form method="post" action="' . esc_url( add_query_arg( 'action', self::ACTION, self::login() ) ) . '"><p><label for="hxa-code">' . esc_html__( 'Code from the app on your phone', 'hexaaddons' ) . '</label><input type="text" name="hxa_code" id="hxa-code" class="input" value="" size="20" inputmode="numeric" autocomplete="one-time-code" autocapitalize="off" spellcheck="false" autofocus required></p><p class="description" style="margin:0 0 16px">' . esc_html__( 'No phone at hand? Type one of your recovery codes.', 'hexaaddons' ) . '</p><input type="hidden" name="hxa_t" value="' . esc_attr( $key ) . '">' . ( $small ? '<input type="hidden" name="interim-login" value="1">' : '' ) . '<p class="submit"><input type="submit" class="button button-primary button-large" value="' . esc_attr__( 'Log in', 'hexaaddons' ) . '"></p></form>';
		login_footer( 'hxa-code' );
		exit;
	}

	/** @param array{user:int,to:string,remember:bool} $wait */
	private static function enter( \WP_User $user, array $wait, bool $small ): void {
		self::$passed = true;
		wp_set_auth_cookie( $user->ID, $wait['remember'] );
		wp_set_current_user( $user->ID );
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of WordPress.
		if ( $small ) { // The window over the dashboard after a finished session.
			$GLOBALS['interim_login'] = 'success'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- as in wp-login.php.
			login_header( '', '<p class="message">' . esc_html__( 'You have logged in.', 'hexaaddons' ) . '</p>' );
			echo '</div>';
			do_action( 'login_footer' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of WordPress.
			echo '</body></html>';
			exit;
		}
		$to = '' !== $wait['to'] ? $wait['to'] : ( user_can( $user, 'edit_posts' ) ? admin_url() : home_url( '/' ) );
		$to = (string) apply_filters( 'login_redirect', $to, $wait['to'], $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of WordPress.
		wp_safe_redirect( $to );
		exit;
	}

	// ---- Profile ----

	private static function head( string $text ): void {
		echo '<h2 id="hxa-two">' . esc_html__( 'Two-step login', 'hexaaddons' ) . '</h2><p>' . esc_html( $text ) . '</p>';
	}

	private static function input( string $label, string $help ): void {
		echo '<table class="form-table" role="presentation"><tbody><tr><th scope="row"><label for="hxa-two-code">' . esc_html( $label ) . '</label></th><td><input type="text" id="hxa-two-code" name="hxa_two_code" value="" class="regular-text" style="max-width:180px" inputmode="numeric" autocomplete="off"><p class="description">' . esc_html( $help ) . '</p></td></tr></tbody></table>';
	}

	public static function own( \WP_User $user ): void {
		$two = self::get( $user->ID );
		if ( $two ) {
			self::head( __( 'Your account is protected with a code from an app.', 'hexaaddons' ) );
			/* translators: %d: number of codes */
			echo '<p>' . esc_html( sprintf( __( 'Unused recovery codes: %d', 'hexaaddons' ), count( $two['back'] ) ) ) . '</p><fieldset><legend class="screen-reader-text">' . esc_html__( 'Two-step login', 'hexaaddons' ) . '</legend>';
			foreach ( array( '' => __( 'Leave as it is', 'hexaaddons' ), 'codes' => __( 'Make new recovery codes', 'hexaaddons' ), 'off' => __( 'Switch the codes off', 'hexaaddons' ) ) as $k => $label ) {
				echo '<label><input type="radio" name="hxa_two_do" value="' . esc_attr( $k ) . '"' . checked( '', $k, false ) . '> ' . esc_html( $label ) . '</label><br>';
			}
			echo '</fieldset>';
			self::input( __( 'Current code', 'hexaaddons' ), __( 'Needed for both changes. Then save the profile.', 'hexaaddons' ) );
			return;
		}
		$new = (string) get_user_meta( $user->ID, self::NEXT, true );
		if ( 1 !== preg_match( '/^[A-Z2-7]{32}$/', $new ) ) {
			$new = Totp::secret();
			update_user_meta( $user->ID, self::NEXT, $new );
		}
		self::head( __( 'After the password you will also type a code from an app on your phone. A stolen password is then not enough to get in.', 'hexaaddons' ) );
		$link = Totp::link( $new, html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ), $user->user_login );
		echo '<details' . ( self::needed( $user ) ? ' open' : '' ) . '><summary style="cursor:pointer;font-weight:600">' . esc_html__( 'Set it up', 'hexaaddons' ) . '</summary><ol><li>' . esc_html__( 'Install an app such as Google Authenticator, Microsoft Authenticator or 1Password.', 'hexaaddons' ) . '</li><li>' . esc_html__( 'Scan this picture in the app, or type the key by hand.', 'hexaaddons' ) . '</li><li>' . esc_html__( 'Type the six digits the app shows and save the profile.', 'hexaaddons' ) . '</li></ol>'
			. Qr::svg( $link, 220, __( 'QR code for the app', 'hexaaddons' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- our own SVG with an escaped label.
			. '<p>' . esc_html__( 'Key:', 'hexaaddons' ) . ' <code>' . esc_html( trim( chunk_split( $new, 4, ' ' ) ) ) . '</code> <a href="' . esc_url( $link, array( 'otpauth' ) ) . '">' . esc_html__( 'Open in the app on this device', 'hexaaddons' ) . '</a></p>';
		self::input( __( 'Code from the app', 'hexaaddons' ), __( 'Leave empty when you do not want to change anything.', 'hexaaddons' ) );
		echo '</details>';
	}

	/** @param mixed $errors @param mixed $update @param mixed $user */
	public static function save_own( $errors, $update, $user ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- user-edit.php has checked the nonce of the profile.
		$id   = (int) ( $user->ID ?? 0 );
		$code = isset( $_POST['hxa_two_code'] ) && is_string( $_POST['hxa_two_code'] ) ? sanitize_text_field( wp_unslash( $_POST['hxa_two_code'] ) ) : '';
		$do   = isset( $_POST['hxa_two_do'] ) && is_string( $_POST['hxa_two_do'] ) ? sanitize_key( $_POST['hxa_two_do'] ) : '';
		// phpcs:enable
		if ( ! $update || get_current_user_id() !== $id || ( '' === $code && '' === $do ) || ! $errors instanceof \WP_Error || $errors->has_errors() ) {
			return;
		}
		if ( Limit::hit( 'two-set|' . $id, 10, 15 * MINUTE_IN_SECONDS ) ) {
			$errors->add( 'hxa_two', esc_html__( 'Too many wrong codes. Please wait 15 minutes.', 'hexaaddons' ) );
			return;
		}
		if ( ! self::on( $id ) ) {
			$new = (string) get_user_meta( $id, self::NEXT, true );
			if ( '' === $new || 0 === Totp::check( $new, (string) preg_replace( '/\s/', '', $code ) ) ) {
				$errors->add( 'hxa_two', esc_html__( 'The code from the app is wrong. Check the clock of the phone and type the code shown now.', 'hexaaddons' ) );
				return;
			}
			update_user_meta( $id, self::META, array( 'key' => $new, 'since' => time(), 'back' => self::fresh( $id ) ) );
			delete_user_meta( $id, self::NEXT );
			\WP_Session_Tokens::get_instance( $id )->destroy_others( wp_get_session_token() ); // Somebody else may be logged in with a stolen password.
			self::tell( $id, __( 'Two-step login was switched on for your account.', 'hexaaddons' ) );
			return;
		}
		if ( '' === $do ) {
			return;
		}
		if ( ! self::valid( $id, $code ) ) {
			$errors->add( 'hxa_two', esc_html__( 'This code is wrong or has already been used. Wait for the next one and check the clock of the phone.', 'hexaaddons' ) );
		} elseif ( 'off' === $do ) {
			self::switch_off( $id );
		} elseif ( 'codes' === $do ) {
			update_user_meta( $id, self::META, array( 'back' => self::fresh( $id ) ) + (array) self::get( $id ) );
		}
	}

	/** Ten new recovery codes: kept as hashes, shown once. @return string[] */
	private static function fresh( int $user ): array {
		$codes = array();
		for ( $i = 0; $i < 10; $i++ ) {
			$code = '';
			for ( $j = 0; $j < 8; $j++ ) {
				$code .= 'abcdefghjkmnpqrstuvwxyz23456789'[ random_int( 0, 30 ) ];
			}
			$codes[] = $code;
		}
		set_transient( self::SHOW . $user, $codes, 10 * MINUTE_IN_SECONDS );
		return array_map( 'wp_fast_hash', $codes );
	}

	private static function switch_off( int $id ): void {
		if ( delete_user_meta( $id, self::META ) ) {
			self::tell( $id, __( 'Two-step login was switched off for your account.', 'hexaaddons' ) );
		}
	}

	private static function tell( int $id, string $text ): void {
		$user = get_userdata( $id );
		$name = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		if ( $user ) {
			/* translators: %s: site name */
			wp_mail( $user->user_email, sprintf( __( 'Change of your login - %s', 'hexaaddons' ), $name ), $text . "\n\n" . __( 'If it was not you, change your password and tell the administrator of the site.', 'hexaaddons' ) . "\n\n" . $name . "\n" . home_url( '/' ) );
		}
	}

	/** Somebody else's account: an administrator can help when the phone is lost. */
	public static function other( \WP_User $user ): void {
		if ( ! self::on( $user->ID ) ) {
			self::head( __( 'This person does not use codes from an app. Everybody sets them up in their own profile.', 'hexaaddons' ) );
			return;
		}
		self::head( __( 'This account is protected with a code from an app.', 'hexaaddons' ) );
		echo '<p><label><input type="checkbox" name="hxa_two_reset" value="1"> ' . esc_html__( 'Switch the codes off (the phone and the recovery codes are lost)', 'hexaaddons' ) . '</label></p>';
	}

	/** @param mixed $id */
	public static function save_other( $id ): void {
		if ( ! empty( $_POST['hxa_two_reset'] ) && current_user_can( 'edit_user', (int) $id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- user-edit.php has checked it.
			self::switch_off( (int) $id );
		}
	}

	/** Must this person use codes? */
	private static function needed( \WP_User $user ): bool {
		$must = (string) ( Module::set()['must'] ?? 'no' );
		return 'no' !== $must && ( user_can( $user, 'manage_options' ) || ( 'staff' === $must && ( user_can( $user, 'edit_others_posts' ) || user_can( $user, 'manage_woocommerce' ) ) ) );
	}

	private static function waits(): bool {
		$user = wp_get_current_user();
		return $user->ID > 0 && self::needed( $user ) && ! self::on( $user->ID );
	}

	public static function must(): void {
		if ( ! wp_doing_ajax() && ! in_array( $GLOBALS['pagenow'] ?? '', array( 'profile.php', 'admin-post.php' ), true ) && self::waits() ) {
			wp_safe_redirect( admin_url( 'profile.php#hxa-two' ) );
			exit;
		}
	}

	public static function notices(): void {
		$id    = get_current_user_id();
		$codes = get_transient( self::SHOW . $id );
		if ( 'profile.php' === ( $GLOBALS['pagenow'] ?? '' ) && is_array( $codes ) ) {
			delete_transient( self::SHOW . $id );
			echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Your recovery codes. Write them down now, they will not be shown again.', 'hexaaddons' ) . '</strong><br>' . esc_html__( 'Each works once, when you do not have the phone.', 'hexaaddons' ) . '</p><p style="font:16px/1.8 monospace;columns:2;max-width:260px">' . nl2br( esc_html( implode( "\n", array_map( static fn( $c ): string => substr( (string) $c, 0, 4 ) . '-' . substr( (string) $c, 4 ), $codes ) ) ) ) . '</p></div>';
		} elseif ( self::waits() ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Your account needs a code from an app. Set it up below to use the dashboard.', 'hexaaddons' ) . '</p></div>';
		}
	}
}
