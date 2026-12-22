<?php
namespace HexaAddOns\Modules\Transfer;

defined( 'ABSPATH' ) || exit;

/** Copy sections between sites (Free): a button in the HexaBuilder editor, images included. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'transfer';
	}

	public function title(): string {
		return __( 'Copy sections between pages and sites', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'A "Copy to another site" button in the editor: copy a section or any other element, paste it on another page or another WordPress site. Images are copied too.', 'hexaaddons' );
	}

	public function init(): void {
		add_action( 'rest_api_init', array( Transfer::class, 'routes' ) );
		add_filter( 'hexa_editor_config', array( Transfer::class, 'editor' ), 30 );
	}
}
