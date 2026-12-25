<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * IP address of the visitor for the rate limits (forms, payments). Used only as a hash, never stored.
 * One connection gets a whole /64 network of IPv6 addresses, so all of them count as one visitor.
 *
 * Behind a proxy (Cloudflare, a load balancer) REMOTE_ADDR is the proxy, so all visitors would share one limit.
 * A header may be sent by anyone, so it counts only when the owner says which proxy the site is behind
 * (Forms > Settings).
 */
final class Visitor {

	/** Setting => server variable. */
	private const HEADERS = array(
		'cloudflare' => 'HTTP_CF_CONNECTING_IP',
		'real_ip'    => 'HTTP_X_REAL_IP',
		'forwarded'  => 'HTTP_X_FORWARDED_FOR',
	);

	/** @return array<string,string> Choices of the setting. */
	public static function choices(): array {
		return array(
			''           => __( 'Directly (most sites)', 'hexaaddons' ),
			'cloudflare' => 'Cloudflare (CF-Connecting-IP)',
			'real_ip'    => __( 'Own proxy that sends X-Real-IP', 'hexaaddons' ),
			'forwarded'  => __( 'Own proxy that sends X-Forwarded-For', 'hexaaddons' ),
		);
	}

	public static function ip(): string {
		$direct = self::server( 'REMOTE_ADDR' );
		$header = self::HEADERS[ (string) ( Admin\Options::stored( 'forms' )['proxy'] ?? '' ) ] ?? '';
		if ( '' === $header ) {
			return self::network( $direct );
		}
		// X-Forwarded-For grows from left to right: only the last entry was written by our own proxy.
		$parts = explode( ',', self::server( $header ) );
		$ip    = trim( (string) end( $parts ) );
		return self::network( false !== filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : $direct );
	}

	/** IPv4 as it is, IPv6 without its second half. */
	public static function network( string $ip ): string {
		$raw = false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ? (string) inet_pton( $ip ) : '';
		if ( 16 !== strlen( $raw ) ) {
			return $ip;
		}
		if ( str_starts_with( $raw, str_repeat( "\0", 10 ) . "\xff\xff" ) ) { // IPv4 written as IPv6.
			return (string) inet_ntop( substr( $raw, 12 ) );
		}
		return inet_ntop( substr( $raw, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
	}

	private static function server( string $key ): string {
		return isset( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
	}
}
