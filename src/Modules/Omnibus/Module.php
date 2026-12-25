<?php
namespace HexaAddOns\Modules\Omnibus;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Lowest price of the 30 days before a reduction (Free, WooCommerce): the EU Omnibus directive. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'omnibus';
	}

	public function title(): string {
		return __( 'Lowest price from 30 days (Omnibus)', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'For WooCommerce: remembers how prices change and shows the lowest price from the 30 days before the reduction next to every product on sale, as the EU Omnibus directive requires.', 'hexaaddons' );
	}

	public function problem(): string {
		if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' ) ) {
			return '';
		}
		// Asked on plugins_loaded too, before translations may be loaded.
		return did_action( 'init' ) ? __( 'Needs the WooCommerce plugin (active).', 'hexaaddons' ) : 'Needs the WooCommerce plugin (active).';
	}

	public function options_help(): string {
		return __( 'Prices are remembered from the moment this module is switched on, so in the first 30 days check the amounts yourself. For products that were already on sale, type the amount in the product: Product data > General, or in the variation. The module is a tool; you are responsible for the information shown in the shop.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'enabled' => array( 'type' => 'checkbox', 'label' => __( 'Lowest price', 'hexaaddons' ), 'help' => __( 'Show it next to products on sale', 'hexaaddons' ) ),
			'text'    => array( 'type' => 'text', 'label' => __( 'Text', 'hexaaddons' ), 'fallback' => __( 'Lowest price from 30 days before the reduction: {price}', 'hexaaddons' ), 'help' => __( '{price} is replaced with the amount.', 'hexaaddons' ), 'translatable' => true ),
			'where'   => array(
				'type'    => 'select',
				'label'   => __( 'Where', 'hexaaddons' ),
				'default' => 'all',
				'options' => array(
					'all'     => __( 'Everywhere the reduced price is shown (recommended)', 'hexaaddons' ),
					'product' => __( 'Only on the page of the product', 'hexaaddons' ),
				),
			),
		);
	}

	public function options_saved( array $old, array $new ): void {
		\HexaAddOns\Page_Cache::purge();
	}

	public function init(): void {
		History::init();
		if ( ! empty( Options::stored( 'omnibus' )['enabled'] ) ) {
			Display::init();
		}
		if ( is_admin() ) {
			Editor::init();
		}
	}

	public function deactivate(): void {
		History::unschedule();
	}

	public function uninstall(): void {
		delete_post_meta_by_key( History::META );
		delete_post_meta_by_key( History::MANUAL );
	}
}
