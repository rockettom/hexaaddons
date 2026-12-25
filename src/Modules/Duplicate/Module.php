<?php
namespace HexaAddOns\Modules\Duplicate;

defined( 'ABSPATH' ) || exit;

/** Duplicate (Free): a copy of a page, post or template with one click, as a draft. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'duplicate';
	}

	public function title(): string {
		return __( 'Duplicate pages and templates', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'A "Duplicate" link in the lists of pages, posts and templates: makes a copy with the whole HexaBuilder layout, picture, categories and settings. The copy is a draft, so visitors do not see it until you publish it.', 'hexaaddons' );
	}

	public function init(): void {
		Copier::init();
	}
}
