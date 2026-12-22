<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/** Ask the common page-cache plugins to drop every cached page (after a setting that changes the whole site). */
final class Page_Cache {

	public static function purge(): void {
		foreach ( array( 'rocket_clean_domain', 'w3tc_flush_all', 'wp_cache_clear_cache', 'sg_cachepress_purge_cache' ) as $fn ) {
			if ( function_exists( $fn ) ) {
				$fn();
			}
		}
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hooks of cache plugins.
		do_action( 'litespeed_purge_all' );
		do_action( 'wpfc_clear_all_cache' );
		do_action( 'breeze_clear_all_cache' );
		do_action( 'cache_enabler_clear_complete_cache' );
		// phpcs:enable
	}
}
