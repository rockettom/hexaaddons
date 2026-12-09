<?php
/**
 * Uninstall HexaAddOns: settings, saved form settings and saved form messages.
 * (The PRO build uses the Freemius after_uninstall hook, which calls the same cleanup.)
 *
 * @package HexaAddOns
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'hexa_addons_modules' );
delete_option( 'hexa_addons_forms' );
wp_clear_scheduled_hook( 'hexa_addons_forms_cleanup' );
do {
	$hexaaddons_ids = get_posts( array( 'post_type' => 'hexa_form_entry', 'post_status' => 'any', 'numberposts' => 200, 'fields' => 'ids' ) );
	foreach ( $hexaaddons_ids as $hexaaddons_id ) {
		wp_delete_post( (int) $hexaaddons_id, true );
	}
} while ( count( $hexaaddons_ids ) === 200 );
