<?php
namespace HexaAddOns\Modules\Marquee;

defined( 'ABSPATH' ) || exit;

/** Moving strip of logos and texts (Free). */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'marquee';
	}

	public function title(): string {
		return __( 'Moving strip of logos and texts', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Logos, pictures and short texts moving without end across the page. Stops under the pointer, has a pause button and stands still for visitors who do not want motion.', 'hexaaddons' );
	}

	public function widgets(): array {
		return array( new Marquee_Widget() );
	}
}
