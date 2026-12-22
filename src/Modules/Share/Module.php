<?php
namespace HexaAddOns\Modules\Share;

defined( 'ABSPATH' ) || exit;

/** Share buttons (Free): plain links, no outside scripts. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'share';
	}

	public function title(): string {
		return __( 'Share buttons', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Buttons to share the page on Facebook, X, LinkedIn, WhatsApp and others, by e-mail or by copying the link. Plain links: nothing is loaded from other companies.', 'hexaaddons' );
	}

	public function widgets(): array {
		return array( new Share_Buttons() );
	}
}
