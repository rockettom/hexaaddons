<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * Licence of HexaAddOns PRO (Freemius, PRO build only). The Free build never has one.
 * HexaBuilder's own licence is not involved: the add-on decides about its own packs.
 */
final class License {

	public static function active(): bool {
		// Test sites only (wp-config.php), like HEXA_TEST_LICENSE in HexaBuilder; ignored on production sites.
		if ( defined( 'HEXAADDONS_TEST_LICENSE' ) && HEXAADDONS_TEST_LICENSE && 'production' !== wp_get_environment_type() ) {
			return true;
		}
		if ( ! function_exists( 'hexaaddons_fs' ) ) {
			return false;
		}
		$fs = hexaaddons_fs();
		return is_object( $fs ) && method_exists( $fs, 'can_use_premium_code' ) && $fs->can_use_premium_code();
	}

	/** Whether this is the PRO build (it contains the PRO modules), licensed or not. */
	public static function is_pro_build(): bool {
		return function_exists( 'hexaaddons_fs' );
	}
}
