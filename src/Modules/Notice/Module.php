<?php
namespace HexaAddOns\Modules\Notice;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Announcement bar (Free): a strip with a short message above or below the whole site. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'notice';
	}

	public function title(): string {
		return __( 'Announcement bar', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'A strip at the top or bottom of the whole site with a sale, a delivery notice or other news: several messages, a button, a countdown, start and end date.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'enabled'  => array( 'type' => 'checkbox', 'label' => __( 'Bar', 'hexaaddons' ), 'help' => __( 'Show the bar on the site', 'hexaaddons' ) ),
			'text'     => array( 'type' => 'textarea', 'label' => __( 'Messages (one per line, up to 6)', 'hexaaddons' ), 'help' => __( 'Two or more messages change every few seconds.', 'hexaaddons' ), 'translatable' => true ),
			'button'   => array( 'type' => 'text', 'label' => __( 'Button text', 'hexaaddons' ), 'help' => __( 'Empty: the whole message is a link, if a link is given.', 'hexaaddons' ), 'translatable' => true ),
			'link'     => array( 'type' => 'url', 'label' => __( 'Link', 'hexaaddons' ), 'translatable' => true ),
			'h_time'   => array( 'type' => 'heading', 'label' => __( 'When', 'hexaaddons' ), 'help' => __( 'In the time zone of the site (Settings > General). Works also when pages are cached.', 'hexaaddons' ) ),
			'from'     => array( 'type' => 'datetime', 'label' => __( 'Show from', 'hexaaddons' ) ),
			'to'       => array( 'type' => 'datetime', 'label' => __( 'Show until', 'hexaaddons' ) ),
			'count'    => array( 'type' => 'checkbox', 'label' => __( 'Countdown', 'hexaaddons' ), 'help' => __( 'Count down to the end date', 'hexaaddons' ) ),
			'h_close'  => array( 'type' => 'heading', 'label' => __( 'Closing', 'hexaaddons' ) ),
			'close'    => array( 'type' => 'checkbox', 'label' => __( 'Close button', 'hexaaddons' ), 'default' => true, 'help' => __( 'Visitors can close the bar', 'hexaaddons' ) ),
			'days'     => array( 'type' => 'number', 'label' => __( 'Closed bar comes back after (days)', 'hexaaddons' ), 'default' => '7', 'min' => 0, 'max' => 365, 'help' => __( '0 = on the next visit. A bar with a new text is shown again at once.', 'hexaaddons' ) ),
			'h_look'   => array( 'type' => 'heading', 'label' => __( 'Appearance', 'hexaaddons' ) ),
			'position' => array(
				'type'    => 'select',
				'label'   => __( 'Position', 'hexaaddons' ),
				'default' => 'top',
				'options' => array(
					'top'    => __( 'At the top of the page', 'hexaaddons' ),
					'sticky' => __( 'At the top, stays while scrolling', 'hexaaddons' ),
					'bottom' => __( 'Always at the bottom of the screen', 'hexaaddons' ),
				),
			),
			'bg'       => array( 'type' => 'color', 'shared' => 'secondary', 'label' => __( 'Background', 'hexaaddons' ), 'default' => '#111827' ),
			'color'    => array( 'type' => 'color', 'shared' => 'on_secondary', 'label' => __( 'Text colour', 'hexaaddons' ), 'default' => '#ffffff' ),
			'btn_bg'   => array( 'type' => 'color', 'label' => __( 'Button colour', 'hexaaddons' ), 'default' => '#ffffff' ),
			'btn_text' => array( 'type' => 'color', 'label' => __( 'Button text colour', 'hexaaddons' ), 'default' => '#111827' ),
			'h_where'  => array( 'type' => 'heading', 'label' => __( 'Where', 'hexaaddons' ) ),
			'where'    => array( 'type' => 'select', 'label' => __( 'Pages', 'hexaaddons' ), 'default' => 'all', 'options' => array( 'all' => __( 'Whole site', 'hexaaddons' ), 'home' => __( 'Home page only', 'hexaaddons' ), 'only' => __( 'Only the pages below', 'hexaaddons' ), 'skip' => __( 'All except the pages below', 'hexaaddons' ) ) ),
			'pages'    => array( 'type' => 'text', 'label' => __( 'Pages (IDs)', 'hexaaddons' ), 'placeholder' => '12, 34' ),
			'devices'  => array( 'type' => 'select', 'label' => __( 'Devices', 'hexaaddons' ), 'default' => 'all', 'options' => array( 'all' => __( 'All', 'hexaaddons' ), 'mobile' => __( 'Phones only', 'hexaaddons' ), 'desktop' => __( 'Computers and tablets only', 'hexaaddons' ) ) ),
		);
	}

	public function options_saved( array $old, array $new ): void {
		\HexaAddOns\Page_Cache::purge();
	}

	public function init(): void {
		if ( ! is_admin() && ! empty( Options::stored( 'notice' )['enabled'] ) ) {
			Bar::init();
		}
	}
}
