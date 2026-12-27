<?php
namespace HexaAddOns\Modules\Euinfo;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Where the information appears without a widget: product tab, below "Add to cart", checkout. */
final class Display {

	public static function init(): void {
		$set = Options::stored( 'euinfo' );
		if ( 'tab' === ( $set['where'] ?? '' ) ) {
			add_filter( 'woocommerce_product_tabs', array( self::class, 'tab' ) );
		}
		add_action( 'woocommerce_after_add_to_cart_form', array( self::class, 'form' ) );
		add_action( 'woocommerce_review_order_before_submit', array( self::class, 'checkout' ) );
		add_filter( 'render_block_woocommerce/checkout', array( self::class, 'block_checkout' ) );
	}

	/** The styles are few, so they go with the information; this works in every theme and in templates. */
	private static function wrap( string $html, string $more = '' ): string {
		static $css = false;
		if ( '' === $html ) {
			return '';
		}
		if ( ! $css ) {
			$css = true;
			wp_enqueue_style( 'hxa-euinfo', HEXAADDONS_URL . 'assets/euinfo/euinfo.css', array(), HEXAADDONS_VERSION );
		}
		return '<div class="hxa-eu ' . esc_attr( $more ) . '">' . $html . '</div>';
	}

	public static function tab( $tabs ): array {
		global $product;
		$tabs = (array) $tabs;
		if ( $product instanceof \WC_Product && '' !== Info::safety_html( $product ) ) {
			$tabs['hxa_safety'] = array(
				'title'    => (string) Options::get( 'euinfo' )['title'],
				'priority' => 25,
				'callback' => static function () use ( $product ): void {
					echo '<h2>' . esc_html( (string) Options::get( 'euinfo' )['title'] ) . '</h2>' . self::wrap( Info::safety_html( $product ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Info.
				},
			);
		}
		return $tabs;
	}

	/** Only on the page of the product: a list of products may have the same button many times. */
	public static function form(): void {
		global $product;
		if ( ! $product instanceof \WC_Product || ! is_product() ) {
			return;
		}
		$set  = Options::get( 'euinfo' );
		$html = Info::label_html( $product ) . ( $set['product'] ? Info::notice_html() : '' );
		if ( 'form' === $set['where'] ) {
			$safety = Info::safety_html( $product );
			$html  .= '' !== $safety ? '<details class="hxa-eu__more"><summary>' . esc_html( $set['title'] ) . '</summary>' . $safety . '</details>' : '';
		}
		echo self::wrap( $html, 'hxa-eu--product' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Info.
	}

	private static function before_order(): string {
		$html = '';
		$seen = array();
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
			$product = $item['data'] ?? null;
			if ( $product instanceof \WC_Product && ! isset( $seen[ $item['product_id'] ] ) ) {
				$seen[ $item['product_id'] ] = true;
				$html                       .= Info::label_html( $product, true );
			}
		}
		$html = '' !== $html ? '<div class="hxa-eu__labels">' . $html . '</div>' : '';
		return self::wrap( ( Options::get( 'euinfo' )['checkout'] ? Info::notice_html() : '' ) . $html, 'hxa-eu--checkout' );
	}

	public static function checkout(): void {
		echo self::before_order(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Info.
	}

	public static function block_checkout( $html ): string {
		return is_order_received_page() || is_checkout_pay_page() ? (string) $html : self::before_order() . $html;
	}
}
