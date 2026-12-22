<?php
/**
 * Uninstall HexaAddOns (Free build). The PRO build uses the Freemius after_uninstall hook instead.
 *
 * @package HexaAddOns
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The PRO version uses the same data: deleting the Free copy next to it removes nothing.
if ( file_exists( WP_PLUGIN_DIR . '/hexaaddons-pro/hexaaddons.php' ) ) {
	return;
}

spl_autoload_register(
	static function ( string $class ): void {
		$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class, 11 ) ) . '.php';
		if ( str_starts_with( $class, 'HexaAddOns\\' ) && is_readable( $file ) ) {
			require $file;
		}
	}
);
\HexaAddOns\Uninstall::run();
