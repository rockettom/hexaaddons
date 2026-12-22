<?php
namespace HexaAddOns\Modules\Pricelist;

defined( 'ABSPATH' ) || exit;

/** Price list and restaurant menu (Free). */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'pricelist';
	}

	public function title(): string {
		return __( 'Price list and restaurant menu', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Services or dishes with prices, descriptions, pictures and labels such as "vegan" or "new", in sections and columns.', 'hexaaddons' );
	}

	public function widgets(): array {
		return array( new Price_List() );
	}
}
