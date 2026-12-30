<?php
namespace HexaAddOns\Modules\Maintenance;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Coming soon / maintenance mode (Free). Off until chosen in its settings. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'maintenance';
	}

	public function title(): string {
		return __( 'Coming soon and maintenance mode', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Visitors see one page - your own, built with HexaBuilder, or a simple ready-made one - while you work on the site.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'People who can edit the site see it as usual after logging in. Everybody else sees the chosen page at every address.', 'hexaaddons' );
	}

	public function options(): array {
		$token = (string) ( Options::stored( 'maintenance' )['token'] ?? '' );
		return array(
			'mode'    => array(
				'type'    => 'select',
				'label'   => __( 'Mode', 'hexaaddons' ),
				'default' => 'off',
				'options' => array(
					'off'         => __( 'Off - the site is open', 'hexaaddons' ),
					'soon'        => __( 'Coming soon - the site is not ready yet', 'hexaaddons' ),
					'maintenance' => __( 'Maintenance - a short break (search engines are told to come back later)', 'hexaaddons' ),
				),
			),
			'until'   => array( 'type' => 'datetime', 'label' => __( 'Open the site automatically on', 'hexaaddons' ), 'help' => __( 'Optional, in the time zone of the site. The ready-made page shows this date.', 'hexaaddons' ) ),
			'page'    => array( 'type' => 'page', 'label' => __( 'Page to show', 'hexaaddons' ), 'none' => __( '- ready-made page with the texts below -', 'hexaaddons' ), 'help' => __( 'A published page. The "Canvas" template of HexaBuilder hides the header and footer of the theme.', 'hexaaddons' ) ),
			'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'hexaaddons' ), 'fallback' => __( 'We will be right back', 'hexaaddons' ), 'translatable' => true ),
			'text'    => array( 'type' => 'textarea', 'label' => __( 'Text', 'hexaaddons' ), 'fallback' => __( 'We are working on the site. Please come back soon.', 'hexaaddons' ), 'translatable' => true ),
			'color'   => array( 'type' => 'color', 'shared' => 'secondary', 'label' => __( 'Background', 'hexaaddons' ), 'default' => '#0f172a' ),
			'token'   => array(
				'type'  => 'text',
				'label' => __( 'Preview link password', 'hexaaddons' ),
				'help'  => 1 === preg_match( Gate::TOKEN, $token )
					/* translators: %s: address */
					? sprintf( __( 'Send this link to people who should see the site without logging in: %s', 'hexaaddons' ), add_query_arg( Gate::PARAM, $token, home_url( '/' ) ) )
					: __( 'Optional: at least 8 letters or digits. After saving you get a link that shows the site without logging in.', 'hexaaddons' ),
			),
		);
	}

	public function options_saved( array $old, array $new ): void {
		\HexaAddOns\Page_Cache::purge();
	}

	public function init(): void {
		Gate::init();
	}
}
