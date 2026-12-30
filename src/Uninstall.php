<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * Remove what HexaAddOns stored: settings, saved form settings and saved form messages.
 * Used by uninstall.php (Free) and by the Freemius after_uninstall hook (PRO).
 */
final class Uninstall {

	public static function run(): void {
		delete_option( 'hexa_addons_modules' );
		delete_option( 'hexa_addons_left' );
		delete_option( 'hexa_addons_forms' );
		delete_option( 'hexa_addons_form_recipients' );
		foreach ( array_keys( Modules::all() ) as $slug ) {
			delete_option( 'hexa_addons_set_' . $slug );
		}
		foreach ( Modules::all() as $module ) {
			$module->uninstall();
		}
		Limit::clean( true );
		wp_clear_scheduled_hook( 'hexa_addons_forms_cleanup' );
		do {
			$ids = get_posts( array( 'post_type' => 'hexa_form_entry', 'post_status' => 'any', 'numberposts' => 200, 'fields' => 'ids' ) );
			foreach ( $ids as $id ) {
				wp_delete_post( (int) $id, true );
			}
		} while ( 200 === count( $ids ) );
	}
}
