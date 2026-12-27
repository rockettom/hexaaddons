<?php
namespace HexaAddOns\Modules\Euinfo;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Product information required in the EU (Free, WooCommerce): safety details (GPSR), the legal guarantee notice and the durability label. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'euinfo';
	}

	public function title(): string {
		return __( 'Product information required in the EU', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'For WooCommerce: the producer, the responsible person and warnings next to every product (GPSR), the EU notice about the legal guarantee and the label of a producer\'s durability guarantee (GARAN).', 'hexaaddons' );
	}

	public function problem(): string {
		if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' ) ) {
			return '';
		}
		// Asked on plugins_loaded too, before translations may be loaded.
		return did_action( 'init' ) ? __( 'Needs the WooCommerce plugin (active).', 'hexaaddons' ) : 'Needs the WooCommerce plugin (active).';
	}

	public function options_help(): string {
		return __( 'The details of a single product are in Product data > EU information. The notice and the label have an official pattern that must not be changed, so download the files in your language from the website of the European Commission and choose them here. The module is a tool, not legal advice; you are responsible for the information shown in the shop.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'gpsr'     => array( 'type' => 'heading', 'label' => __( 'Product safety (GPSR)', 'hexaaddons' ), 'help' => __( 'An online offer has to show who made the product, with a postal and an electronic address, and the warnings. When the producer is outside the European Union, also the responsible person in the Union.', 'hexaaddons' ) ),
			'where'    => array(
				'type'    => 'select',
				'label'   => __( 'Show in the product', 'hexaaddons' ),
				'default' => 'off',
				'options' => array(
					'off'  => __( 'Do not show', 'hexaaddons' ),
					'tab'  => __( 'As a tab next to the description', 'hexaaddons' ),
					'form' => __( 'Below the "Add to cart" button', 'hexaaddons' ),
					'own'  => __( 'Only where I place the "Product safety" widget', 'hexaaddons' ),
				),
			),
			'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'hexaaddons' ), 'fallback' => __( 'Product safety', 'hexaaddons' ), 'translatable' => true ),
			'makers'   => array(
				'type'  => 'rows',
				'label' => __( 'Producers', 'hexaaddons' ),
				'add'   => __( 'Add a producer', 'hexaaddons' ),
				'max'   => 200,
				'main'  => 'name',
				'help'  => __( 'A product gets the producer whose name is the same as its brand in WooCommerce. You can also choose the producer in the product.', 'hexaaddons' ),
				'cols'  => array(
					'id'      => array( 'type' => 'auto' ),
					'name'    => array( 'type' => 'text', 'label' => __( 'Name or trade mark', 'hexaaddons' ) ),
					'contact' => array( 'type' => 'text', 'label' => __( 'E-mail or website', 'hexaaddons' ) ),
					'address' => array( 'type' => 'textarea', 'label' => __( 'Postal address', 'hexaaddons' ), 'rows' => 2 ),
					'person'  => array( 'type' => 'textarea', 'label' => __( 'Responsible person in the EU: name, postal address, e-mail (only for a producer from outside the Union)', 'hexaaddons' ), 'rows' => 2 ),
				),
			),
			'rest'     => array( 'type' => 'select', 'label' => __( 'Products without a producer', 'hexaaddons' ), 'default' => '', 'options' => self::choices( __( 'Show no producer', 'hexaaddons' ) ), 'help' => __( 'After adding producers save the settings, then choose the one used for all other products.', 'hexaaddons' ) ),
			'legal'    => array( 'type' => 'heading', 'label' => __( 'EU notice about the legal guarantee', 'hexaaddons' ), 'help' => __( 'The official picture about the seller\'s liability for faulty goods. In most of the Union it is required from 27 September 2026; check the date in your country.', 'hexaaddons' ) ),
			'notice'   => array( 'type' => 'image', 'label' => __( 'Official notice (in colour)', 'hexaaddons' ) ),
			'look'     => array(
				'type'    => 'select',
				'label'   => __( 'Look', 'hexaaddons' ),
				'default' => 'open',
				'options' => array(
					'open' => __( 'A text that opens the whole notice', 'hexaaddons' ),
					'full' => __( 'The whole notice at once', 'hexaaddons' ),
				),
			),
			'text'     => array( 'type' => 'text', 'label' => __( 'Text that opens the notice', 'hexaaddons' ), 'fallback' => __( 'Your legal guarantee', 'hexaaddons' ), 'translatable' => true ),
			'product'  => array( 'type' => 'checkbox', 'label' => __( 'In the product', 'hexaaddons' ), 'default' => true, 'help' => __( 'Below the "Add to cart" button', 'hexaaddons' ) ),
			'checkout' => array( 'type' => 'checkbox', 'label' => __( 'At the checkout', 'hexaaddons' ), 'default' => true, 'help' => __( 'Before the order button; in the block checkout above the form', 'hexaaddons' ) ),
			'garan'    => array( 'type' => 'heading', 'label' => __( 'Durability guarantee label (GARAN)', 'hexaaddons' ), 'help' => __( 'Only for products whose producer gives a free guarantee of durability for the whole product for more than two years. The producer supplies the label; choose it in the product. It is shown below the "Add to cart" button and at the checkout.', 'hexaaddons' ) ),
		);
	}

	/** @return array<string,string> */
	public static function choices( string $first ): array {
		$out = array( '' => $first );
		foreach ( (array) ( Options::stored( 'euinfo' )['makers'] ?? array() ) as $m ) {
			$out[ (string) $m['id'] ] = (string) $m['name'];
		}
		return $out;
	}

	public function options_saved( array $old, array $new ): void {
		\HexaAddOns\Page_Cache::purge();
	}

	public function widgets(): array {
		return array( new Safety_Widget() );
	}

	public function init(): void {
		Display::init();
		if ( is_admin() ) {
			Editor::init();
		}
	}

	public function uninstall(): void {
		delete_post_meta_by_key( Info::META );
	}
}
