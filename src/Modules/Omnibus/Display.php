<?php
namespace HexaAddOns\Modules\Omnibus;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Adds the lowest price below the price of products on sale, wherever WooCommerce prints that price. */
final class Display {

	public static function init(): void {
		add_filter( 'woocommerce_get_price_html', array( self::class, 'price_html' ), 90, 2 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'style' ) );
	}

	public static function style(): void {
		wp_register_style( 'hxa-omnibus', false, array(), HEXAADDONS_VERSION ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- one inline rule, no file.
		wp_enqueue_style( 'hxa-omnibus' );
		wp_add_inline_style( 'hxa-omnibus', '.hxa-omnibus{display:block;margin-top:.35em;font-size:max(.75rem,.6em);font-weight:400;line-height:1.4;opacity:.85}.hxa-omnibus .amount{font-size:inherit;font-weight:600}' );
	}

	/** @param mixed $product */
	public static function price_html( $html, $product ): string {
		$html = (string) $html;
		if ( '' === $html || ! $product instanceof \WC_Product || ( is_admin() && ! wp_doing_ajax() ) || ! $product->is_on_sale() || ! self::here( $product ) ) {
			return $html;
		}
		$low = $product->is_type( 'variable' ) ? self::of_variations( $product ) : self::to_show( $product );
		return null === $low ? $html : $html . ' ' . self::line( $low );
	}

	/** Is this one of the places chosen in the settings? */
	private static function here( \WC_Product $product ): bool {
		if ( 'product' !== Options::get( 'omnibus' )['where'] || isset( $_GET['wc-ajax'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce asks for a chosen variation.
			return true;
		}
		$id = $product->get_parent_id() ?: $product->get_id();
		return is_singular( 'product' ) && get_queried_object_id() === $id;
	}

	private static function to_show( \WC_Product $product ): ?float {
		$low = History::lowest( $product );
		return null === $low ? null : (float) wc_get_price_to_display( $product, array( 'price' => $low ) );
	}

	/**
	 * A variable product: only when all its variations cost the same, because then WooCommerce shows no price
	 * after a variation is chosen. In other cases every variation carries its own line.
	 */
	private static function of_variations( \WC_Product $product ): ?float {
		if ( ! $product instanceof \WC_Product_Variable || $product->get_variation_price( 'min' ) !== $product->get_variation_price( 'max' ) ) {
			return null;
		}
		$lows = array();
		foreach ( $product->get_visible_children() as $id ) {
			$variation = wc_get_product( $id );
			if ( $variation && $variation->is_on_sale() ) {
				$lows[] = self::to_show( $variation );
			}
		}
		return ! $lows || in_array( null, $lows, true ) ? null : min( $lows );
	}

	private static function line( float $price ): string {
		$text = (string) Options::get( 'omnibus' )['text'];
		$text = str_contains( $text, '{price}' ) ? $text : $text . ' {price}';
		return '<small class="hxa-omnibus">' . str_replace( '{price}', wc_price( $price ), esc_html( $text ) ) . '</small>';
	}
}
