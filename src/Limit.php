<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * Counts attempts (forms, logging in, payments). Reading a transient and writing it back lets requests sent at the same
 * moment slip through, so the number is raised by the database itself. One row holds the end of the period and the
 * number of attempts: end * STEP + attempts.
 */
final class Limit {

	private const PREFIX = 'hexa_addons_try_';
	private const STEP   = 100000;

	/** Counts one attempt; true when there were more than $max of them in the period. */
	public static function hit( string $what, int $max, int $seconds ): bool {
		global $wpdb;
		$key = self::key( $what );
		$now = time();
		$new = ( $now + $seconds ) * self::STEP + 1;
		if ( 1 === wp_rand( 1, 100 ) ) {
			self::clean();
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- atomic, never cached.
		if ( 1 === (int) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} ( option_name, option_value, autoload ) VALUES ( %s, %s, 'off' )", $key, (string) $new ) ) ) {
			return $max < 1;
		}
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = CASE WHEN CAST( option_value AS SIGNED ) < %d THEN %d ELSE CAST( option_value AS SIGNED ) + 1 END WHERE option_name = %s", $now * self::STEP, $new, $key ) );
		// phpcs:enable
		return self::count( $what ) > $max;
	}

	/** Attempts in the current period. */
	public static function count( string $what ): int {
		global $wpdb;
		$row = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::key( $what ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- see hit().
		return $row >= time() * self::STEP ? $row % self::STEP : 0;
	}

	/** Takes one attempt back: it was counted first and turned out to be fine. */
	public static function back( string $what ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = CAST( option_value AS SIGNED ) - 1 WHERE option_name = %s AND CAST( option_value AS SIGNED ) %% %d > 0", self::key( $what ), self::STEP ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- see hit().
	}

	public static function clear( string $what ): void {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => self::key( $what ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- see hit().
	}

	/** Deletes finished periods, or everything. */
	public static function clean( bool $all = false ): void {
		global $wpdb;
		$end = ( time() + ( $all ? 10 * YEAR_IN_SECONDS : 0 ) ) * self::STEP;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST( option_value AS SIGNED ) < %d", $wpdb->esc_like( self::PREFIX ) . '%', $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- see hit().
	}

	private static function key( string $what ): string {
		return self::PREFIX . substr( wp_hash( $what ), 0, 32 );
	}
}
