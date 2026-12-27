<?php
namespace HexaAddOns\Modules\Labels;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Where labels are printed: templates and blocks of WooCommerce, product widgets of HexaAddOns PRO, and the field in the product. */
final class Show {

	/** A template of WooCommerce is being printed, not a block. */
	private static bool $template = false;

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'style' ) );
		// Templates of WooCommerce (classic themes).
		add_filter( 'wc_get_template_part', array( self::class, 'template' ), 10, 3 );
		add_action( 'woocommerce_before_shop_loop_item_title', array( self::class, 'printed' ), 9 );
		add_action( 'woocommerce_before_single_product_summary', array( self::class, 'printed' ), 9 );
		add_filter( 'woocommerce_sale_flash', array( self::class, 'flash' ), 20, 3 );
		// Blocks of WooCommerce.
		add_filter( 'render_block_woocommerce/product-image', array( self::class, 'block' ), 20, 3 );
		add_filter( 'render_block_woocommerce/product-image-gallery', array( self::class, 'block' ), 20, 3 );
		add_filter( 'render_block_woocommerce/product-gallery', array( self::class, 'block' ), 20, 3 );
		add_filter( 'render_block_woocommerce/product-sale-badge', array( self::class, 'sale_block' ), 20, 3 );
		// Widgets of HexaAddOns PRO.
		add_filter( 'hexa_addons_product_badge', array( self::class, 'widget' ), 10, 3 );
		if ( is_admin() ) {
			add_action( 'woocommerce_product_options_general_product_data', array( self::class, 'field' ) );
			add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save' ) );
		}
	}

	public static function style(): void {
		wp_register_style( 'hxa-labels', false, array(), HEXAADDONS_VERSION ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- a few inline rules, no file.
		wp_enqueue_style( 'hxa-labels' );
		wp_add_inline_style(
			'hxa-labels',
			'.hxa-labels{position:absolute;z-index:3;top:10px;left:10px;display:flex;flex-direction:column;align-items:flex-start;gap:6px;max-width:calc(100% - 20px);pointer-events:none}'
			. '.hxa-labels--right{left:auto;right:10px;align-items:flex-end}'
			. '.hxa-label{padding:4px 10px;border-radius:999px;background:var(--hxa-label,#1f2937);color:var(--hxa-label-text,#fff);font-size:13px;font-weight:600;line-height:1.4;letter-spacing:0;text-transform:none;white-space:normal;text-align:center}'
			. '.hxa-labels--square .hxa-label{border-radius:3px}'
			. '.hxa-labels .hxa-shop__badge,.hxa-labels .hxa-pf__badge{position:static}'
			. '.hxa-labels--line{position:static;flex-flow:row wrap;max-width:none}'
			. '.woocommerce ul.products li.product,.woocommerce div.product,.wc-block-components-product-image,.wp-block-woocommerce-product-image-gallery,.wp-block-woocommerce-product-gallery{position:relative}'
		);
	}

	/** Black or white text, whichever is easier to read on the colour. */
	public static function ink( string $color ): string {
		$light = 0.0;
		foreach ( array( 1 => 0.2126, 3 => 0.7152, 5 => 0.0722 ) as $at => $weight ) {
			$c      = hexdec( substr( $color, $at, 2 ) ) / 255;
			$light += $weight * ( $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4 );
		}
		return $light > 0.179 ? '#111' : '#fff';
	}

	/** @param string $first Escaped badge printed before the labels. */
	public static function html( \WC_Product $product, string $first = '', bool $line = false ): string {
		$out = '';
		foreach ( Labels::of( $product ) as $label ) {
			$color = 7 === strlen( $label['color'] ) ? $label['color'] : '#1f2937';
			$out  .= '<span class="hxa-label" style="--hxa-label:' . esc_attr( $color ) . ';--hxa-label-text:' . self::ink( $color ) . '">' . esc_html( $label['text'] ) . '</span>';
		}
		$set = Options::get( 'labels' );
		return '' === $out ? '' : '<span class="hxa-labels' . ( 'right' === $set['side'] ? ' hxa-labels--right' : '' ) . ( 'square' === $set['shape'] ? ' hxa-labels--square' : '' ) . ( $line ? ' hxa-labels--line' : '' ) . '">' . $first . $out . '</span>';
	}

	/** Is "Sale!" replaced by a label of ours? */
	private static function replaces( \WC_Product $product ): bool {
		return ! empty( Options::get( 'labels' )['no_sale'] ) && in_array( 'sale', array_column( Labels::of( $product ), 'when' ), true );
	}

	/** Blocks run the hooks of the templates too, outside the pictures, so in a block theme only real templates count. @param mixed $file @param mixed $slug @param mixed $name @return mixed */
	public static function template( $file, $slug = '', $name = '' ) {
		self::$template = 'content' === $slug && in_array( $name, array( 'product', 'single-product' ), true );
		return $file;
	}

	public static function printed(): void {
		global $product;
		$here           = self::$template || ! wp_is_block_theme();
		self::$template = false;
		if ( $here && $product instanceof \WC_Product ) {
			echo self::html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in html().
		}
	}

	/** @param mixed $html @param mixed $post @param mixed $product */
	public static function flash( $html, $post = null, $product = null ): string {
		return $product instanceof \WC_Product && self::replaces( $product ) ? '' : (string) $html;
	}

	/** @param mixed $block Instance of the block. */
	private static function product( $block ): ?\WC_Product {
		$id      = $block instanceof \WP_Block ? absint( $block->context['postId'] ?? 0 ) : 0;
		$product = wc_get_product( $id ?: get_the_ID() );
		return $product instanceof \WC_Product ? $product : null;
	}

	/** @param mixed $html @param mixed $parsed @param mixed $block */
	public static function block( $html, $parsed, $block = null ): string {
		$html    = (string) $html;
		$product = self::product( $block );
		$end     = strrpos( $html, '</div>' );
		if ( ! $product || false === $end || str_contains( $html, 'hxa-labels' ) ) {
			return $html;
		}
		if ( self::replaces( $product ) ) {
			$html = (string) preg_replace( '~<div[^>]*class="[^"]*wc-block-components-product-sale-badge[ "][^>]*>.*?</div>~s', '', $html );
			$end  = (int) strrpos( $html, '</div>' );
		}
		return substr( $html, 0, $end ) . self::html( $product ) . substr( $html, $end );
	}

	/** @param mixed $html @param mixed $parsed @param mixed $block */
	public static function sale_block( $html, $parsed, $block = null ): string {
		$product = self::product( $block );
		return $product && self::replaces( $product ) ? '' : (string) $html;
	}

	/** @param mixed $badge "Sale!" or "Out of stock" of the widget. @param mixed $product @param mixed $line Not on a picture. */
	public static function widget( $badge, $product, $line = false ): string {
		$badge = (string) $badge;
		if ( ! $product instanceof \WC_Product ) {
			return $badge;
		}
		$html = self::html( $product, self::replaces( $product ) ? '' : $badge, (bool) $line );
		return '' !== $html ? $html : $badge;
	}

	public static function field(): void {
		woocommerce_wp_text_input(
			array(
				'id'          => Labels::META,
				'label'       => __( 'Label on the picture', 'hexaaddons' ),
				'desc_tip'    => true,
				'description' => __( 'A text of this product only, e.g. "Handmade". Labels with conditions are set in HexaAddOns > Modules > Product labels.', 'hexaaddons' ),
			)
		);
	}

	/** @param mixed $product */
	public static function save( $product ): void {
		if ( $product instanceof \WC_Product && isset( $_POST[ Labels::META ] ) && is_string( $_POST[ Labels::META ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the nonce before this hook.
			$product->update_meta_data( Labels::META, mb_substr( sanitize_text_field( wp_unslash( $_POST[ Labels::META ] ) ), 0, 40 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
	}
}
