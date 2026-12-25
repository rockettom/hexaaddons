<?php
namespace HexaAddOns\Modules\Svg;

defined( 'ABSPATH' ) || exit;

/** Safe SVG (Free): SVG files in the media library, cleaned of everything that could run or load something. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'svg';
	}

	public function title(): string {
		return __( 'Safe SVG files', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Logos and icons as SVG in the media library: sharp at every size. Scripts, links to other sites and other unsafe parts are removed from the file before it is saved.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'who' => array(
				'type'    => 'select',
				'label'   => __( 'Who may upload SVG', 'hexaaddons' ),
				'default' => 'admin',
				'options' => array(
					'admin' => __( 'Administrators', 'hexaaddons' ),
					'all'   => __( 'Everybody who may upload files', 'hexaaddons' ),
				),
				'help'    => __( 'Files uploaded before this module was switched on are not cleaned. Upload them again.', 'hexaaddons' ),
			),
		);
	}

	public function init(): void {
		Files::init();
	}
}
