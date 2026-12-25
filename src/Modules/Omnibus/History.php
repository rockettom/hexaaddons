<?php
namespace HexaAddOns\Modules\Omnibus;

defined( 'ABSPATH' ) || exit;

/**
 * Price history of simple products and variations: one entry for every change of the price in force or of the
 * "on sale" state. Entry: t (time), p (price as typed in the shop), s (1 = on sale).
 *
 * Every change of a sale price counts as a new reduction, so the amount shown is never too high.
 */
final class History {

	public const META    = '_hxa_prices';
	public const MANUAL  = '_hxa_lowest';
	private const CRON   = 'hexa_addons_omnibus_scan';
	private const BATCH  = 200;
	private const WINDOW = 30 * DAY_IN_SECONDS;
	private const TYPO   = 600; // a price corrected within 10 minutes replaces the wrong one

	public static function init(): void {
		add_action( 'woocommerce_after_product_object_save', array( self::class, 'saved' ) );
		// Once a day all products are looked through: a first entry for each, and changes made outside WooCommerce.
		add_action( self::CRON, array( self::class, 'scan' ) );
		add_action(
			'init',
			static function (): void {
				if ( ! wp_next_scheduled( self::CRON ) ) {
					wp_schedule_event( time(), 'daily', self::CRON );
				}
			}
		);
		add_filter( 'woocommerce_duplicate_product_exclude_meta', static fn( $keys ): array => array_merge( (array) $keys, array( self::META, self::MANUAL ) ) );
	}

	public static function unschedule(): void {
		wp_unschedule_hook( self::CRON );
	}

	/** @param mixed $product */
	public static function saved( $product ): void {
		if ( $product instanceof \WC_Product ) {
			self::record( $product );
		}
	}

	/** One batch of products, in the order of their IDs; the next batch follows in a minute. */
	public static function scan( $after = 0 ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- IDs only, by the primary key; WP_Query has no "ID greater than".
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_type IN ( 'product', 'product_variation' ) AND post_status IN ( 'publish', 'private' ) ORDER BY ID LIMIT %d", (int) $after, self::BATCH ) );
		foreach ( $ids as $id ) {
			$product = wc_get_product( (int) $id );
			if ( $product ) {
				self::record( $product );
			}
		}
		if ( self::BATCH === count( $ids ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON, array( (int) end( $ids ) ) );
		}
	}

	/** @return array<int,array{t:int,p:float,s:int}> Oldest first. */
	public static function entries( int $id ): array {
		$list = get_post_meta( $id, self::META, true );
		return is_array( $list ) ? array_values( array_filter( $list, static fn( $e ): bool => isset( $e['t'], $e['p'], $e['s'] ) ) ) : array();
	}

	/** Remember the price in force, if it changed. Products made of others (variable, grouped) have no price of their own. */
	public static function record( \WC_Product $product, ?int $now = null ): void {
		$price = $product->get_price( 'edit' );
		if ( $product->is_type( array( 'variable', 'grouped' ) ) || ! is_numeric( $price ) || $product->get_id() <= 0 ) {
			return;
		}
		$now  = $now ?? time();
		$new  = array( 't' => $now, 'p' => (float) $price, 's' => $product->is_on_sale( 'edit' ) ? 1 : 0 );
		$list = self::entries( $product->get_id() );
		$last = $list ? end( $list ) : null;
		if ( $last && (float) $last['p'] === $new['p'] && (int) $last['s'] === $new['s'] ) {
			return;
		}
		if ( $last && (int) $last['s'] === $new['s'] && $now - (int) $last['t'] < self::TYPO ) {
			array_pop( $list );
			$new['t'] = (int) $last['t'];
		}
		if ( $last && 1 === (int) $last['s'] && 0 === $new['s'] ) {
			delete_post_meta( $product->get_id(), self::MANUAL ); // typed for the sale that has just ended
		}
		$list[] = $new;
		// Older entries are not needed, except the newest of them: that price was in force when the 60 days began.
		$from = $now - 2 * self::WINDOW;
		while ( count( $list ) > 1 && ( (int) $list[1]['t'] <= $from || count( $list ) > 200 ) ) {
			array_shift( $list );
		}
		update_post_meta( $product->get_id(), self::META, $list );
	}

	/** Lowest price in the 30 days before the present reduction; null when it is not known. */
	public static function lowest( \WC_Product $product, ?int $now = null ): ?float {
		$manual = get_post_meta( $product->get_id(), self::MANUAL, true );
		return is_numeric( $manual ) && $manual > 0 ? (float) $manual : self::counted( $product, $now );
	}

	public static function counted( \WC_Product $product, ?int $now = null ): ?float {
		$list  = self::entries( $product->get_id() );
		$start = $now ?? time();
		$last  = $list ? end( $list ) : null;
		if ( $last && 1 === (int) $last['s'] ) {
			$start = (int) $last['t'];
			array_pop( $list );
		}
		$low = null;
		// From the newest back to the first one that began before the 30 days: it was in force on their first day.
		foreach ( array_reverse( $list ) as $entry ) {
			$low = null === $low ? (float) $entry['p'] : min( $low, (float) $entry['p'] );
			if ( (int) $entry['t'] <= $start - self::WINDOW ) {
				break;
			}
		}
		return $low;
	}
}
