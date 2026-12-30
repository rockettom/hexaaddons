<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * Data of the site entered once in HexaBuilder ("Logo and colours", "Texts and contact") or in the skin.
 * An older HexaBuilder has no such screens: everything is empty then and modules work as before.
 */
final class Site {

	/** Which screen a value comes from. */
	private const BRAND = array( 'logo', 'primary', 'secondary', 'on_primary', 'on_secondary', 'primary_white', 'secondary_white' );

	public static function available(): bool {
		return class_exists( '\HexaBuilder\Core\Site_Data' ) && class_exists( '\HexaBuilder\Admin\Site_Screen' );
	}

	/**
	 * A value of the site; '' = not given. Besides the keys of HexaBuilder: "contact" (e-mail and phone in one line) and
	 * "primary_white" / "secondary_white" (a colour of the site on which white text is easy to read).
	 */
	public static function get( string $key ): string {
		if ( ! self::available() ) {
			return '';
		}
		$get = static fn( string $k ): string => (string) \HexaBuilder\Core\Site_Data::get( $k );
		switch ( $key ) {
			case 'contact':
				return implode( ', ', array_filter( array( $get( 'email' ), $get( 'phone' ) ) ) );
			case 'primary_white':
			case 'secondary_white':
				foreach ( 'primary_white' === $key ? array( 'primary', 'secondary' ) : array( 'secondary', 'primary' ) as $name ) {
					if ( '#ffffff' === $get( 'on_' . $name ) ) {
						return self::hex( $get( $name ) );
					}
				}
				return '';
		}
		return in_array( $key, self::BRAND, true ) && 'logo' !== $key ? self::hex( $get( $key ) ) : $get( $key );
	}

	/** Always "#rrggbb": some modules calculate with it. */
	private static function hex( string $c ): string {
		return 1 === preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $c, $m ) ? '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3] : $c;
	}

	/** Which part of the site's settings a value belongs to: brand or contact. */
	public static function part( string $key ): string {
		return in_array( $key, self::BRAND, true ) ? 'brand' : 'contact';
	}

	/** Address for messages to the owner: the module's own, the one for the whole site, or the administrator. */
	public static function notify( string $own = '' ): string {
		foreach ( array( $own, self::get( 'notify' ) ) as $email ) {
			if ( is_email( $email ) ) {
				return $email;
			}
		}
		return (string) get_option( 'admin_email' );
	}
}
