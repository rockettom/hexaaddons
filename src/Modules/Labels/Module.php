<?php
namespace HexaAddOns\Modules\Labels;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Own labels on the pictures of products: "New", "-20%", "Last pieces" (Free, WooCommerce). */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'labels';
	}

	public function title(): string {
		return __( 'Product labels', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'For WooCommerce: your own labels on product pictures, for example "New", "Last pieces", "Bestseller" or the size of the reduction in per cent. They appear by themselves when a product meets the condition.', 'hexaaddons' );
	}

	public function problem(): string {
		if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' ) ) {
			return '';
		}
		// Asked on plugins_loaded too, before translations may be loaded.
		return did_action( 'init' ) ? __( 'Needs the WooCommerce plugin (active).', 'hexaaddons' ) : 'Needs the WooCommerce plugin (active).';
	}

	public function options_help(): string {
		return __( 'Labels are shown in the order of this list. One product can also have a label of its own: Product data > General > Label on the picture. Sold out products show only "Out of stock".', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'rules'   => array(
				'type'  => 'rows',
				'label' => __( 'Labels', 'hexaaddons' ),
				'max'   => 20,
				'main'  => 'text',
				'add'   => __( 'Add a label', 'hexaaddons' ),
				'help'  => __( 'In the text {percent} is the size of the reduction and {left} the number of pieces in stock. When the module "Lowest price from 30 days" shows its line, the reduction is counted from that lowest price, as EU law requires.', 'hexaaddons' ),
				'cols'  => array(
					'text'  => array( 'type' => 'text', 'label' => __( 'Text', 'hexaaddons' ), 'placeholder' => __( 'New', 'hexaaddons' ) ),
					'when'  => array( 'type' => 'select', 'label' => __( 'When', 'hexaaddons' ), 'default' => 'new', 'options' => self::kinds() ),
					'value' => array( 'type' => 'text', 'label' => __( 'Number, or addresses (slugs) of categories or tags', 'hexaaddons' ), 'placeholder' => '14' ),
					'color' => array( 'type' => 'color', 'label' => __( 'Colour', 'hexaaddons' ), 'default' => '#1d4ed8' ),
				),
			),
			'h_look'  => array( 'type' => 'heading', 'label' => __( 'Look', 'hexaaddons' ) ),
			'side'    => array( 'type' => 'select', 'label' => __( 'Place on the picture', 'hexaaddons' ), 'default' => 'left', 'options' => array( 'left' => __( 'Top left', 'hexaaddons' ), 'right' => __( 'Top right', 'hexaaddons' ) ) ),
			'shape'   => array( 'type' => 'select', 'label' => __( 'Shape', 'hexaaddons' ), 'default' => 'round', 'options' => array( 'round' => __( 'Rounded', 'hexaaddons' ), 'square' => __( 'Square', 'hexaaddons' ) ) ),
			'max'     => array( 'type' => 'number', 'label' => __( 'At most on one product', 'hexaaddons' ), 'default' => '2', 'min' => 1, 'max' => 6 ),
			'no_sale' => array( 'type' => 'checkbox', 'label' => __( 'The usual "Sale!"', 'hexaaddons' ), 'default' => true, 'help' => __( 'Hide it when a label with the condition "On sale" is shown', 'hexaaddons' ) ),
		);
	}

	/** @return array<string,string> */
	public static function kinds(): array {
		return array(
			'new'  => __( 'New: added in the last (days)', 'hexaaddons' ),
			'sale' => __( 'On sale', 'hexaaddons' ),
			'low'  => __( 'Last pieces: in stock at most (pieces)', 'hexaaddons' ),
			'best' => __( 'Bestseller: sold at least (pieces)', 'hexaaddons' ),
			'star' => __( 'Featured product', 'hexaaddons' ),
			'cat'  => __( 'From a category', 'hexaaddons' ),
			'tag'  => __( 'With a tag', 'hexaaddons' ),
			'back' => __( 'Available on backorder', 'hexaaddons' ),
		);
	}

	public function options_saved( array $old, array $new ): void {
		foreach ( (array) ( $new['rules'] ?? array() ) as $rule ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of WPML (Polylang supports it too).
			do_action( 'wpml_register_single_string', 'HexaAddOns', 'labels_' . md5( (string) $rule['text'] ), (string) $rule['text'] );
		}
		\HexaAddOns\Page_Cache::purge();
	}

	public function init(): void {
		Show::init();
	}

	public function uninstall(): void {
		delete_post_meta_by_key( Labels::META );
	}
}
