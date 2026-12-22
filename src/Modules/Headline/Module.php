<?php
namespace HexaAddOns\Modules\Headline;

defined( 'ABSPATH' ) || exit;

/** Animated headline (Free): changing words or a drawn highlight. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'headline';
	}

	public function title(): string {
		return __( 'Animated headline', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'A headline with changing words (typing, sliding, flipping and more) or with a word underlined, circled or marked by a drawn line.', 'hexaaddons' );
	}

	public function widgets(): array {
		return array( new Headline_Widget() );
	}
}
