<?php
namespace HexaAddOns\Modules\Forms;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Limit;

/**
 * Receives a form: checks spam signals and fields, sends the e-mail, saves the message.
 * One endpoint (admin-post.php) for both cases: with JavaScript it answers JSON, without it redirects back.
 */
final class Submit {

	public const MIN_MS     = 2500; // a person needs at least this long to fill in a form
	public const RATE_MAX   = 5;    // messages per visitor ...
	public const RATE_SPAN  = 600;  // ... per 10 minutes
	public const MAX_LENGTH = 5000;

	public static function init(): void {
		add_action( 'admin_post_nopriv_hexa_addons_form', array( self::class, 'handle' ) );
		add_action( 'admin_post_hexa_addons_form', array( self::class, 'handle' ) );
	}

	public static function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public contact form; pages are cached, so a nonce would expire. Protection: honeypot, timing, rate limit, server-side settings.
		$post   = wp_unslash( $_POST );
		$result = self::process( is_array( $post ) ? $post : array(), self::visitor() );
		// phpcs:enable
		$ajax = isset( $_SERVER['HTTP_X_HXA_FORM'] ) || ! empty( $post['hxa_ajax'] );
		if ( $ajax ) {
			wp_send_json( $result, $result['ok'] ? 200 : ( 'spam' === $result['code'] ? 403 : 422 ) );
		}
		$back = wp_get_referer() ?: home_url( '/' );
		if ( $result['ok'] && '' !== $result['redirect'] ) {
			$back = $result['redirect'];
		} else {
			$back = strtok( $back, '#' ) . '#hxa-' . ( $result['ok'] ? 'sent' : 'error' ) . '-' . preg_replace( '/[^a-f0-9]/', '', (string) ( $post['hxa_key'] ?? '' ) );
		}
		wp_safe_redirect( $back );
		exit;
	}

	/** Anonymous id of the visitor for the rate limit (hash of the IP address, never stored as such). */
	private static function visitor(): string {
		return substr( hash_hmac( 'sha256', \HexaAddOns\Visitor::ip(), wp_salt( 'nonce' ) ), 0, 32 );
	}

	/**
	 * @param array<string,mixed> $post    Submitted data (unslashed).
	 * @param string              $visitor Visitor id for the rate limit.
	 * @return array{ok:bool,code:string,message:string,errors:array<string,string>,redirect:string}
	 */
	public static function process( array $post, string $visitor ): array {
		$fail = static fn( string $code, string $message, array $errors = array() ): array => array( 'ok' => false, 'code' => $code, 'message' => $message, 'errors' => $errors, 'redirect' => '' );

		$config = Store::get( (string) ( $post['hxa_key'] ?? '' ) );
		if ( null === $config ) {
			return $fail( 'unknown', __( 'This form is out of date. Reload the page and try again.', 'hexaaddons' ) );
		}
		// Spam signals: filled honeypot, no JavaScript timing, or sent faster than a person can type.
		$elapsed = (int) ( $post['hxa_e'] ?? 0 );
		if ( '' !== trim( (string) ( $post['hxa_website'] ?? '' ) ) || $elapsed < self::MIN_MS ) {
			return $fail( 'spam', __( 'The message could not be sent. Please try again.', 'hexaaddons' ) );
		}
		/**
		 * Another check of the sender, for example a captcha.
		 *
		 * @param string              $message Reason to refuse, '' when the sender is fine.
		 * @param array<string,mixed> $post    Submitted data (unslashed).
		 */
		$refused = (string) apply_filters( 'hexa_addons_form_spam_check', '', $post );
		if ( '' !== $refused ) {
			return $fail( 'spam', $refused );
		}
		$rate = 'form|' . $visitor;
		$many = static fn(): array => $fail( 'rate', __( 'Too many messages in a short time. Please try again in a few minutes.', 'hexaaddons' ) );
		if ( Limit::count( $rate ) >= self::RATE_MAX ) {
			return $many();
		}

		$raw    = is_array( $post['hxa_f'] ?? null ) ? $post['hxa_f'] : array();
		/**
		 * Fields to leave out of the check and of the message (e.g. hidden by a condition).
		 *
		 * @param string[]            $skip   Field names ("f1", "f2", ...).
		 * @param array<string,mixed> $config Form settings.
		 * @param array<string,mixed> $raw    Submitted values (not cleaned).
		 */
		$skip = (array) apply_filters( 'hexa_addons_form_skip_fields', array(), $config, $raw );
		$values = array();
		$errors = array();
		$email  = '';
		$name   = '';
		foreach ( (array) $config['fields'] as $f ) {
			if ( in_array( $f['name'], $skip, true ) ) {
				continue;
			}
			/**
			 * Check a field type added by an extension.
			 *
			 * @param array{value:string,error:string}|null $checked Cleaned value and error message, null for the built-in types.
			 * @param array<string,mixed>                   $f       Field.
			 * @param mixed                                 $value   Submitted value (not cleaned).
			 * @param array<string,mixed>                   $config  Form settings.
			 */
			$checked = apply_filters( 'hexa_addons_form_check_field', null, $f, $raw[ $f['name'] ] ?? '', $config );
			if ( is_array( $checked ) ) {
				if ( '' !== (string) ( $checked['error'] ?? '' ) ) {
					$errors[ $f['name'] ] = (string) $checked['error'];
				}
				$values[] = array( 'label' => (string) $f['label'], 'value' => (string) ( $checked['value'] ?? '' ) );
				continue;
			}
			$value = $raw[ $f['name'] ] ?? '';
			$value = is_scalar( $value ) ? (string) $value : '';
			$value = 'textarea' === $f['type'] ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
			$value = mb_substr( $value, 0, self::MAX_LENGTH );
			if ( 'checkbox' === $f['type'] ) {
				$value = '' !== $value ? __( 'Yes', 'hexaaddons' ) : '';
			}
			if ( '' === $value ) {
				if ( $f['required'] ) {
					$errors[ $f['name'] ] = __( 'This field is required.', 'hexaaddons' );
				}
			} elseif ( 'email' === $f['type'] && ! is_email( $value ) ) {
				$errors[ $f['name'] ] = __( 'Enter a valid e-mail address.', 'hexaaddons' );
			} elseif ( 'tel' === $f['type'] && 1 !== preg_match( '/^[0-9 +().\/-]{5,30}$/', $value ) ) {
				$errors[ $f['name'] ] = __( 'Enter a valid phone number.', 'hexaaddons' );
			} elseif ( 'select' === $f['type'] && ! in_array( $value, (array) $f['options'], true ) ) {
				$errors[ $f['name'] ] = __( 'Choose one of the options.', 'hexaaddons' );
			}
			if ( 'email' === $f['type'] && '' === $email && is_email( $value ) ) {
				$email = $value;
			}
			// The sender's name: the first text field, unless the form says which one it is.
			if ( 'text' === $f['type'] && '' === $name && ( $config['sender'] ?? $f['name'] ) === $f['name'] ) {
				$name = $value;
			}
			$values[] = array( 'label' => (string) $f['label'], 'value' => $value );
		}
		if ( ! empty( $config['consent'] ) && empty( $post['hxa_consent'] ) ) {
			$errors['consent'] = __( 'Please accept the consent to send the form.', 'hexaaddons' );
		}
		if ( $errors ) {
			return $fail( 'invalid', __( 'Please check the marked fields.', 'hexaaddons' ), $errors );
		}
		if ( Limit::hit( $rate, self::RATE_MAX, self::RATE_SPAN ) ) { // Only messages without mistakes count.
			return $many();
		}

		$page = esc_url_raw( (string) ( wp_get_referer() ?: '' ) );
		/**
		 * Deliver the message in another way than by e-mail (e.g. add the address to a newsletter).
		 *
		 * @param bool|null                                    $delivered True or false: done here, no e-mail and no saved message. Null: go on.
		 * @param array<string,mixed>                          $config    Form settings.
		 * @param array<int,array{label:string,value:string}>  $values    Fields.
		 * @param string                                       $email     Address of the sender.
		 * @param string                                       $name      Name of the sender.
		 */
		$delivered = apply_filters( 'hexa_addons_form_deliver', null, $config, $values, $email, $name );
		$entry     = 0;
		if ( null === $delivered ) {
			/**
			 * Files sent with the e-mail (full paths).
			 *
			 * @param string[]            $files  Paths.
			 * @param array<string,mixed> $config Form settings.
			 */
			$files = (array) apply_filters( 'hexa_addons_form_attachments', array(), $config );
			$sent  = self::mail( $config, $values, $email, $name, $page, array_map( 'strval', $files ) );
			if ( ! empty( $config['save'] ) ) {
				$entry = Entries::add( $config, $values, $email, $page, $sent );
			} elseif ( ! $sent ) {
				$delivered = false;
			}
		}
		if ( false === $delivered ) {
			return $fail( 'mail', __( 'The message could not be sent. Please try again later.', 'hexaaddons' ) );
		}

		$redirect = (string) ( $config['redirect'] ?? '' );
		$redirect = '' !== $redirect ? wp_validate_redirect( $redirect, '' ) : '';
		/**
		 * A message was received (after the e-mail and the saved entry).
		 *
		 * @param array<int,array{label:string,value:string}> $values Fields.
		 * @param array<string,mixed>                          $config Form settings.
		 * @param int                                          $entry  Saved message (0: not saved).
		 * @param string                                       $email  Address of the sender ('' when the form has none).
		 * @param string                                       $name   Name of the sender.
		 */
		do_action( 'hexa_addons_form_submitted', $values, $config, $entry, $email, $name );
		$success = trim( (string) ( $config['success'] ?? '' ) );
		return array(
			'ok'       => true,
			'code'     => 'sent',
			'message'  => '' !== $success ? $success : __( 'Thank you! Your message has been sent.', 'hexaaddons' ),
			'errors'   => array(),
			'redirect' => $redirect,
		);
	}

	/**
	 * @param array<int,array{label:string,value:string}> $values
	 * @param string[]                                    $files Attachments (paths).
	 */
	private static function mail( array $config, array $values, string $email, string $name, string $page, array $files ): bool {
		$to      = Recipients::resolve( (string) ( $config['recipient'] ?? '' ) );
		$site    = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$subject = '' !== (string) $config['subject'] ? (string) $config['subject'] : __( 'New message from the website', 'hexaaddons' );
		$subject = str_replace( array( "\r", "\n" ), ' ', '[' . $site . '] ' . $subject );
		$body    = '';
		foreach ( $values as $v ) {
			$body .= $v['label'] . ":\n" . ( '' !== $v['value'] ? $v['value'] : '-' ) . "\n\n";
		}
		$body   .= "--\n" . ( '' !== (string) $config['name'] ? $config['name'] . "\n" : '' ) . ( '' !== $page ? $page . "\n" : '' );
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( '' !== $email ) {
			$from_name = trim( str_replace( array( "\r", "\n", '"', '<', '>' ), '', $name ) );
			$headers[] = 'Reply-To: ' . ( '' !== $from_name ? '"' . $from_name . '" ' : '' ) . '<' . $email . '>';
		}
		return (bool) wp_mail( $to, $subject, $body, $headers, $files );
	}
}
