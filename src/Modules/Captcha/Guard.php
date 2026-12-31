<?php
namespace HexaAddOns\Modules\Captcha;

defined( 'ABSPATH' ) || exit;

/** Puts the captcha in the forms and checks the answer. */
final class Guard {

	/** @var array<string,mixed> */
	private static array $set = array();

	/** @param array<string,mixed> $set Settings. */
	public static function init( array $set ): void {
		self::$set = $set;
		if ( ! empty( $set['login'] ) ) {
			add_action( 'login_form', array( self::class, 'show' ) );
			add_action( 'woocommerce_login_form', array( self::class, 'show' ) );
			add_filter( 'authenticate', array( self::class, 'login' ), 5, 2 );
		}
		if ( ! empty( $set['register'] ) ) {
			add_action( 'register_form', array( self::class, 'show' ) );
			add_action( 'woocommerce_register_form', array( self::class, 'show' ) );
			add_filter( 'registration_errors', array( self::class, 'errors' ), 5 );
			add_filter( 'woocommerce_process_registration_errors', array( self::class, 'errors' ), 5 );
		}
		if ( ! empty( $set['lost'] ) ) {
			add_action( 'lostpassword_form', array( self::class, 'show' ) );
			add_action( 'woocommerce_lostpassword_form', array( self::class, 'show' ) );
			add_action( 'lostpassword_post', array( self::class, 'lost' ), 5 );
		}
		if ( ! empty( $set['comments'] ) ) {
			add_filter( 'comment_form_submit_field', array( self::class, 'comment_field' ) );
			add_filter( 'preprocess_comment', array( self::class, 'comment' ), 1 );
		}
		if ( ! empty( $set['checkout'] ) ) {
			add_action( 'woocommerce_review_order_before_submit', array( self::class, 'show' ) );
			add_action( 'woocommerce_after_checkout_validation', array( self::class, 'checkout' ), 10, 2 );
		}
		if ( ! empty( $set['forms'] ) ) {
			add_filter( 'hexa_addons_form_extra_html', array( self::class, 'form_field' ) );
			add_filter( 'hexa_addons_form_spam_check', array( self::class, 'form' ), 10, 2 );
		}
	}

	/** The place where the service draws its box. */
	public static function box(): string {
		self::assets();
		return '<div class="hxa-captcha" data-hxa-captcha></div>';
	}

	public static function show(): void {
		echo self::box(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup.
	}

	/** @param string $html Field of the comment form. */
	public static function comment_field( $html ): string {
		return is_user_logged_in() ? (string) $html : self::box() . $html;
	}

	/** @param string $html Fields of the form. */
	public static function form_field( $html ): string {
		return (string) $html . self::box();
	}

	private static function assets(): void {
		wp_enqueue_script( 'hxa-captcha', HEXAADDONS_URL . 'assets/captcha/captcha.js', array(), HEXAADDONS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'hxa-captcha',
			'hxaCaptcha',
			array(
				'provider' => (string) self::$set['provider'],
				'key'      => (string) self::$set['site'],
				'src'      => Provider::script( (string) self::$set['provider'] ),
				'load'     => 'now' === ( self::$set['load'] ?? 'view' ) ? 'now' : 'view',
			)
		);
	}

	/**
	 * Checks the answer of the request.
	 *
	 * @return string Message for the visitor; '' when everything is right.
	 */
	public static function verify(): string {
		$answer = isset( $_POST[ Provider::field( (string) self::$set['provider'] ) ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ Provider::field( (string) self::$set['provider'] ) ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- a captcha, not a change of data.
		$state  = Provider::check( self::$set, $answer );
		if ( 'ok' === $state || ( 'down' === $state && ! empty( self::$set['down'] ) ) ) {
			return '';
		}
		return '' === trim( $answer )
			? __( 'Please confirm that you are not a robot.', 'hexaaddons' )
			: __( 'The check that you are not a robot failed. Please try again.', 'hexaaddons' );
	}

	/** @param mixed $user Result so far. @return mixed */
	public static function login( $user, $username ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- only recognises the login forms.
		$form = ( isset( $_POST['log'], $_POST['pwd'] ) && 'wp-login.php' === ( $GLOBALS['pagenow'] ?? '' ) ) || isset( $_POST['woocommerce-login-nonce'] );
		// phpcs:enable
		if ( ! $form || '' === (string) $username || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $user;
		}
		$bad = self::verify();
		return '' === $bad ? $user : new \WP_Error( 'hexa_captcha', esc_html( $bad ) );
	}

	/** @param mixed $errors @return mixed */
	public static function errors( $errors ) {
		$bad = self::verify();
		if ( '' !== $bad && $errors instanceof \WP_Error ) {
			$errors->add( 'hexa_captcha', esc_html( $bad ) );
		}
		return $errors;
	}

	/** @param \WP_Error $errors Errors of the "forgotten password" request. */
	public static function lost( $errors ): void {
		$bad = self::verify();
		if ( '' !== $bad && $errors instanceof \WP_Error ) {
			$errors->add( 'hexa_captcha', esc_html( $bad ) );
		}
	}

	/** @param array<string,mixed> $commentdata Comment. @return array<string,mixed> */
	public static function comment( $commentdata ): array {
		$commentdata = (array) $commentdata;
		if ( is_user_logged_in() || in_array( (string) ( $commentdata['comment_type'] ?? '' ), array( 'pingback', 'trackback' ), true ) ) {
			return $commentdata;
		}
		$bad = self::verify();
		if ( '' !== $bad ) {
			wp_die( esc_html( $bad ), esc_html__( 'Comment not sent', 'hexaaddons' ), array( 'response' => 403, 'back_link' => true ) );
		}
		return $commentdata;
	}

	/** @param mixed $data Checkout data. @param \WP_Error $errors Errors. */
	public static function checkout( $data, $errors ): void {
		$bad = self::verify();
		if ( '' !== $bad && $errors instanceof \WP_Error ) {
			$errors->add( 'hexa_captcha', esc_html( $bad ) );
		}
	}

	/**
	 * Contact form of HexaAddOns.
	 *
	 * @param string              $message Message so far.
	 * @param array<string,mixed> $post    Submitted data.
	 */
	public static function form( $message, $post ): string {
		if ( '' !== (string) $message ) {
			return (string) $message;
		}
		$field  = Provider::field( (string) self::$set['provider'] );
		$answer = is_string( $post[ $field ] ?? null ) ? sanitize_text_field( (string) $post[ $field ] ) : '';
		$state  = Provider::check( self::$set, $answer );
		if ( 'ok' === $state || ( 'down' === $state && ! empty( self::$set['down'] ) ) ) {
			return '';
		}
		return '' === $answer ? __( 'Please confirm that you are not a robot.', 'hexaaddons' ) : __( 'The check that you are not a robot failed. Please try again.', 'hexaaddons' );
	}
}
