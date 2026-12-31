<?php
namespace HexaAddOns\Modules\Captcha;

defined( 'ABSPATH' ) || exit;

/** The services and the check of an answer. */
final class Provider {

	/** @var array<string,array{script:string,verify:string,field:string}> */
	public const ALL = array(
		'turnstile' => array(
			'script' => 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- the service draws the box and its script must come from the service.
			'verify' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- address of the check of an answer, not a file loaded into the page.
			'field'  => 'cf-turnstile-response',
		),
		'hcaptcha'  => array(
			'script' => 'https://js.hcaptcha.com/1/api.js?render=explicit', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- the service draws the box and its script must come from the service.
			'verify' => 'https://api.hcaptcha.com/siteverify',
			'field'  => 'h-captcha-response',
		),
		'recaptcha' => array(
			'script' => 'https://www.google.com/recaptcha/api.js?render=explicit', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- the service draws the box and its script must come from the service.
			'verify' => 'https://www.google.com/recaptcha/api/siteverify',
			'field'  => 'g-recaptcha-response',
		),
	);

	/**
	 * Asks the service whether the answer is right.
	 *
	 * @param array<string,mixed> $set Settings.
	 * @return string 'ok', 'bad' (the answer is wrong or missing) or 'down' (the service did not answer).
	 */
	public static function check( array $set, string $answer ): string {
		$answer = trim( $answer );
		if ( '' === $answer || strlen( $answer ) > 4096 ) {
			return 'bad';
		}
		$p    = self::ALL[ $set['provider'] ];
		$resp = wp_remote_post(
			$p['verify'],
			array(
				'timeout' => 8,
				'body'    => array( 'secret' => (string) $set['secret'], 'response' => $answer ),
			)
		);
		if ( is_wp_error( $resp ) || (int) wp_remote_retrieve_response_code( $resp ) >= 500 ) {
			return 'down';
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		if ( ! is_array( $body ) ) {
			return 'down';
		}
		return ! empty( $body['success'] ) ? 'ok' : 'bad';
	}

	/** Address of the script of the service: the service itself draws the box, so the script cannot come from this site. */
	public static function script( string $provider ): string {
		return isset( self::ALL[ $provider ] ) ? self::ALL[ $provider ]['script'] : '';
	}

	public static function field( string $provider ): string {
		return self::ALL[ $provider ]['field'] ?? '';
	}
}
