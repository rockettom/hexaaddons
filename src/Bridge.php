<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * The only place that knows how HexaAddOns talks to HexaBuilder (extension API 1, HexaBuilder 1.8.0+).
 */
final class Bridge {

	public const MIN_VERSION = '1.8.0';
	public const MIN_API     = 1;
	public const PARENT_MENU = 'hexa-addons'; // Our own top-level menu (Admin\Screen::menu()).

	public static function available(): bool {
		return defined( 'HEXA_VERSION' )
			&& defined( 'HEXA_API_VERSION' )
			&& (int) HEXA_API_VERSION >= self::MIN_API
			&& class_exists( '\HexaBuilder\Widgets\Widget_Base' )
			&& class_exists( '\HexaBuilder\Widgets\Registry' );
	}

	public static function problem(): string {
		if ( ! defined( 'HEXA_VERSION' ) ) {
			return __( 'HexaAddOns needs the HexaBuilder plugin (Free or PRO). Install and activate it first.', 'hexaaddons' );
		}
		if ( ! self::available() ) {
			/* translators: %s: minimum HexaBuilder version */
			return sprintf( __( 'HexaAddOns needs HexaBuilder %s or newer. Please update HexaBuilder.', 'hexaaddons' ), self::MIN_VERSION );
		}
		return '';
	}
}
