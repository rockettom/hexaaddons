<?php
namespace HexaAddOns\Modules\Pdf;

defined( 'ABSPATH' ) || exit;

/** PDF files shown on the page (Free), with PDF.js included in the plugin. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'pdf';
	}

	public function title(): string {
		return __( 'PDF on the page', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Shows a PDF file (catalogue, menu, price list) on the page, also on phones: pages, zoom, full screen, download. Uses no outside service.', 'hexaaddons' );
	}

	public function widgets(): array {
		return array( new Pdf_Widget() );
	}
}
