<?php
namespace HexaAddOns\Modules\Omnibus;

defined( 'ABSPATH' ) || exit;

/** Field "Lowest price from 30 days" in the product and in each variation: shows the counted amount, accepts another one. */
final class Editor {

	public static function init(): void {
		add_action( 'woocommerce_product_options_pricing', array( self::class, 'product_field' ) );
		add_action( 'woocommerce_variation_options_pricing', array( self::class, 'variation_field' ), 10, 3 );
		add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save_product' ) );
		add_action( 'woocommerce_admin_process_variation_object', array( self::class, 'save_variation' ), 10, 2 );
	}

	/** @return array<string,mixed> Settings of the field. */
	private static function field( ?\WC_Product $product ): array {
		$low = $product ? History::counted( $product ) : null;
		return array(
			/* translators: %s: currency symbol */
			'label'       => sprintf( __( 'Lowest price from 30 days (%s)', 'hexaaddons' ), get_woocommerce_currency_symbol() ),
			'value'       => $product ? wc_format_localized_price( (string) get_post_meta( $product->get_id(), History::MANUAL, true ) ) : '',
			'placeholder' => null === $low ? __( 'not known', 'hexaaddons' ) : wc_format_localized_price( (string) $low ),
			'data_type'   => 'price',
			'desc_tip'    => true,
			'description' => __( 'Shown when the product is on sale. Empty: the amount in grey, counted from the price history. An amount typed here is removed when the sale ends.', 'hexaaddons' ),
		);
	}

	public static function product_field(): void {
		global $product_object;
		woocommerce_wp_text_input( array( 'id' => History::MANUAL ) + self::field( $product_object instanceof \WC_Product ? $product_object : null ) );
	}

	public static function variation_field( $loop, $data, $variation ): void {
		$loop = (int) $loop;
		woocommerce_wp_text_input(
			array(
				'id'            => History::MANUAL . '_' . $loop,
				'name'          => History::MANUAL . '_v[' . $loop . ']',
				'wrapper_class' => 'form-row form-row-full',
			) + self::field( wc_get_product( $variation ) ?: null )
		);
	}

	/** @param mixed $raw */
	private static function store( \WC_Product $product, $raw ): void {
		$value = wc_format_decimal( sanitize_text_field( (string) $raw ) );
		if ( is_numeric( $value ) && $value > 0 ) {
			$product->update_meta_data( History::MANUAL, $value );
		} else {
			$product->delete_meta_data( History::MANUAL );
		}
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce checks the nonce before these hooks; cleaned in store().
	public static function save_product( $product ): void {
		if ( isset( $_POST[ History::MANUAL ] ) && is_scalar( $_POST[ History::MANUAL ] ) ) {
			self::store( $product, wp_unslash( $_POST[ History::MANUAL ] ) );
		}
	}

	public static function save_variation( $variation, $i ): void {
		$key = History::MANUAL . '_v';
		if ( isset( $_POST[ $key ][ $i ] ) && is_scalar( $_POST[ $key ][ $i ] ) ) {
			self::store( $variation, wp_unslash( $_POST[ $key ][ $i ] ) );
		}
	}
	// phpcs:enable
}
