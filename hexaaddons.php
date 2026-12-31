<?php
/**
 * Plugin Name:       HexaAddOns
 * Plugin URI:        https://hexaapp.org/
 * Description:       Add-on modules for the HexaBuilder page builder: contact form, cookie banner, WhatsApp and Messenger button, price list, animated headline, announcement bar, PDF viewer, audio player, share buttons, maintenance mode, copying sections between sites; more modules in the PRO version. Switch on only the modules you need.
 * Version:           0.17.0
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Author:            HexaApp
 * Author URI:        https://hexaapp.org
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hexaaddons
 *
 * @package HexaAddOns
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'hexaaddons_deactivate_free_copy' ) ) {
	/** Switch off the wp.org Free copy (hexaaddons/hexaaddons.php) if it is active. */
	function hexaaddons_deactivate_free_copy() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active( 'hexaaddons/hexaaddons.php' ) ) {
			deactivate_plugins( 'hexaaddons/hexaaddons.php' );
		}
	}
}

// Free and PRO copies must never run together (same classes and constants).
// Plugins load in alphabetical order, so "hexaaddons-pro/" runs before "hexaaddons/": whichever copy
// gets here second, the wp.org Free copy is the one switched off.
if ( defined( 'HEXAADDONS_VERSION' ) ) {
	add_action( 'admin_init', 'hexaaddons_deactivate_free_copy' );
	add_action(
		'admin_notices',
		static function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'HexaAddOns Free and HexaAddOns PRO cannot run together. The Free version is switched off while PRO is active - reload this page.', 'hexaaddons' ) . '</p></div>';
			}
		}
	);
	return;
}

define( 'HEXAADDONS_VERSION', '0.17.0' );
define( 'HEXAADDONS_FILE', __FILE__ );
define( 'HEXAADDONS_DIR', plugin_dir_path( __FILE__ ) );
define( 'HEXAADDONS_URL', plugin_dir_url( __FILE__ ) );

if ( version_compare( PHP_VERSION, '8.3', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>HexaAddOns requires PHP 8.3 or newer.</p></div>';
		}
	);
	return;
}

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'HexaAddOns\\';
		if ( 0 !== strncmp( $class, $prefix, strlen( $prefix ) ) ) {
			return;
		}
		$file = HEXAADDONS_DIR . 'src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

// The PRO build (it contains the freemius/ folder) loads its licensing SDK here; the free build has neither.
if ( file_exists( HEXAADDONS_DIR . 'freemius/start.php' ) && file_exists( HEXAADDONS_DIR . 'src/Licensing/bootstrap.php' ) ) {
	require_once HEXAADDONS_DIR . 'src/Licensing/bootstrap.php';
	if ( 'hexaaddons/hexaaddons.php' !== plugin_basename( HEXAADDONS_FILE ) ) {
		add_action( 'admin_init', 'hexaaddons_deactivate_free_copy' );
	}
}

register_activation_hook( __FILE__, array( \HexaAddOns\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \HexaAddOns\Plugin::class, 'deactivate' ) );

// HexaBuilder boots on plugins_loaded (priority 10); wait until it has, so its classes and constants exist.
add_action( 'plugins_loaded', array( \HexaAddOns\Plugin::class, 'boot' ), 20 );

// WooCommerce: HexaAddOns does not read or write orders, and works with the block cart and checkout.
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', HEXAADDONS_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', HEXAADDONS_FILE, true );
		}
	}
);
