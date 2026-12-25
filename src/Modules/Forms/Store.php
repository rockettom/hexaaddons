<?php
namespace HexaAddOns\Modules\Forms;

defined( 'ABSPATH' ) || exit;

/**
 * Form settings kept on the server. The page HTML carries only a key; the recipient address and the
 * field list are looked up here when a message arrives, so nobody can send mail to another address
 * or add fields by changing the page in the browser. Works wherever the widget is used (pages,
 * templates, global elements), because the key is made from the settings themselves.
 */
final class Store {

	public const OPTION = 'hexa_addons_forms';
	private const MAX   = 300;

	/**
	 * Remember a form's settings and return its key.
	 *
	 * @param array<string,mixed> $config Normalized settings (see Contact_Form::config()).
	 */
	public static function remember( array $config ): string {
		$json = (string) wp_json_encode( $config );
		$key  = substr( hash_hmac( 'sha256', $json, wp_salt( 'auth' ) ), 0, 20 );
		$all  = self::all();
		$now  = time();
		// Write only for a new form or once a day (last use keeps the list from growing forever).
		if ( ! isset( $all[ $key ] ) || (int) ( $all[ $key ]['t'] ?? 0 ) < $now - DAY_IN_SECONDS ) {
			$all[ $key ] = array( 'c' => $config, 't' => $now );
			if ( count( $all ) > self::MAX ) {
				uasort( $all, static fn( $a, $b ) => (int) ( $b['t'] ?? 0 ) <=> (int) ( $a['t'] ?? 0 ) );
				$all = array_slice( $all, 0, self::MAX, true );
			}
			update_option( self::OPTION, $all, false );
		}
		return $key;
	}

	/** @return array<string,mixed>|null */
	public static function get( string $key ): ?array {
		if ( 1 !== preg_match( '/^[a-f0-9]{20}$/', $key ) ) {
			return null;
		}
		$c = self::all()[ $key ]['c'] ?? null;
		return is_array( $c ) ? $c : null;
	}

	/** @return string[] Recipient addresses of the remembered forms. */
	public static function recipients(): array {
		return array_values( array_filter( array_map( static fn( $f ): string => (string) ( $f['c']['recipient'] ?? '' ), self::all() ) ) );
	}

	/** @return array<string,array{c:array<string,mixed>,t:int}> */
	private static function all(): array {
		$all = get_option( self::OPTION, array() );
		return is_array( $all ) ? $all : array();
	}
}
