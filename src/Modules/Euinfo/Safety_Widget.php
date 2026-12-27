<?php
namespace HexaAddOns\Modules\Euinfo;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Product safety (hxa/product-safety): the information about the product being viewed, or about a chosen one. */
final class Safety_Widget extends Widget_Base {

	public function id(): string {
		return 'hxa/product-safety';
	}

	public function title(): string {
		return __( 'Product safety and guarantee', 'hexaaddons' );
	}

	public function pack(): string {
		return 'hxa-euinfo';
	}

	public function is_dynamic(): bool {
		return true;
	}

	public function assets(): array {
		return array( 'css' => 'euinfo.css' );
	}

	public function asset_base(): array {
		return array(
			'dir' => HEXAADDONS_DIR . 'assets/euinfo/',
			'url' => HEXAADDONS_URL . 'assets/euinfo/',
		);
	}

	public function asset_version(): string {
		return HEXAADDONS_VERSION;
	}

	public function fields(): array {
		return array(
			'show'    => array(
				'type'    => 'select',
				'label'   => __( 'Show', 'hexaaddons' ),
				'default' => 'safety',
				'options' => array(
					'safety' => __( 'Producer, warnings and documents (GPSR)', 'hexaaddons' ),
					'notice' => __( 'EU notice about the legal guarantee', 'hexaaddons' ),
					'label'  => __( 'Durability guarantee label (GARAN)', 'hexaaddons' ),
				),
			),
			'product' => array( 'type' => 'text', 'label' => __( 'ID of a product (empty: the product being viewed)', 'hexaaddons' ), 'default' => '', 'show_if' => array( 'show' => array( 'safety', 'label' ) ) ),
		);
	}

	private static function product( string $choice ): ?\WC_Product {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}
		$id = absint( $choice );
		$id = $id ?: absint( is_singular( 'product' ) ? get_queried_object_id() : 0 );
		$id = $id ?: absint( apply_filters( 'hexa_render_context_post_id', 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- filter of HexaBuilder: the page in the editor.
		$p  = $id ? wc_get_product( $id ) : null;
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- filter of HexaBuilder: content protection.
		return $p instanceof \WC_Product && ( 'publish' === $p->get_status() || current_user_can( 'edit_post', $id ) ) && ! apply_filters( 'hexa_hidden_post', false, $id ) ? $p : null;
	}

	public function render( array $data, string $class ): string {
		$show = (string) ( $data['show'] ?? 'safety' );
		$p    = 'notice' === $show ? null : self::product( (string) ( $data['product'] ?? '' ) );
		$html = 'notice' === $show ? Info::notice_html() : ( $p ? ( 'label' === $show ? Info::label_html( $p ) : Info::safety_html( $p ) ) : '' );
		if ( '' === $html ) {
			return str_contains( $class, 'hxb-preview' ) ? '<div class="' . esc_attr( $class ) . '"><p>' . esc_html__( 'The information appears here on the page of a product. Fill it in under HexaAddOns > Modules > Product information required in the EU and in the product.', 'hexaaddons' ) . '</p></div>' : '';
		}
		return '<div class="' . esc_attr( $this->classes( 'hxa-eu', $class ) ) . '">' . $html . '</div>';
	}
}
