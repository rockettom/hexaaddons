<?php
namespace HexaAddOns\Modules\Chat;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/**
 * Chat button (Free): a floating button with links to WhatsApp, Messenger, Telegram, phone and e-mail.
 * Plain links: no outside script, no cookies. Shown once at least one contact is filled in.
 */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'chat';
	}

	public function title(): string {
		return __( 'WhatsApp and Messenger button', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'A floating contact button on the whole site: WhatsApp, Messenger, Telegram, phone, e-mail. Loads nothing from other companies.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'Fill in the contacts you use. One contact gives a direct button; two or more open a short list.', 'hexaaddons' );
	}

	public function options(): array {
		$days = array(
			'all'      => __( 'Always', 'hexaaddons' ),
			'weekdays' => __( 'Monday to Friday, in the hours below', 'hexaaddons' ),
			'saturday' => __( 'Monday to Saturday, in the hours below', 'hexaaddons' ),
			'daily'    => __( 'Every day, in the hours below', 'hexaaddons' ),
		);
		return array(
			'enabled'   => array( 'type' => 'checkbox', 'label' => __( 'Button', 'hexaaddons' ), 'help' => __( 'Show the button on the site', 'hexaaddons' ) ),
			'h_contact' => array( 'type' => 'heading', 'label' => __( 'Contacts', 'hexaaddons' ) ),
			'whatsapp'  => array( 'type' => 'text', 'label' => __( 'WhatsApp number', 'hexaaddons' ), 'placeholder' => '+48 600 000 000', 'help' => __( 'With the country code.', 'hexaaddons' ) ),
			'message'   => array( 'type' => 'text', 'label' => __( 'First WhatsApp message', 'hexaaddons' ), 'help' => __( 'Typed in for the visitor. {page} is replaced with the title of the page and {url} with its address.', 'hexaaddons' ), 'translatable' => true ),
			'messenger' => array( 'type' => 'text', 'label' => __( 'Messenger', 'hexaaddons' ), 'placeholder' => 'hexaapp', 'help' => __( 'Name of your Facebook page from its address (facebook.com/NAME) or its number.', 'hexaaddons' ) ),
			'telegram'  => array( 'type' => 'text', 'label' => __( 'Telegram user name', 'hexaaddons' ) ),
			'site'      => array( 'type' => 'checkbox', 'label' => __( 'From the site', 'hexaaddons' ), 'help' => __( 'Show the phone number and the e-mail address from "Texts and contact"', 'hexaaddons' ) ),
			'phone'     => array( 'type' => 'text', 'shared' => 'phone', 'shared_if' => 'site', 'label' => __( 'Phone number', 'hexaaddons' ) ),
			'email'     => array( 'type' => 'email', 'shared' => 'email', 'shared_if' => 'site', 'label' => __( 'E-mail', 'hexaaddons' ) ),
			'h_look'    => array( 'type' => 'heading', 'label' => __( 'Appearance', 'hexaaddons' ) ),
			'label'     => array( 'type' => 'text', 'label' => __( 'Text next to the button', 'hexaaddons' ), 'help' => __( 'Empty: icon only.', 'hexaaddons' ), 'translatable' => true ),
			'title'     => array( 'type' => 'text', 'label' => __( 'Title of the list', 'hexaaddons' ), 'fallback' => __( 'How can we help?', 'hexaaddons' ), 'translatable' => true ),
			'position'  => array( 'type' => 'select', 'label' => __( 'Position', 'hexaaddons' ), 'default' => 'right', 'options' => array( 'right' => __( 'Bottom right', 'hexaaddons' ), 'left' => __( 'Bottom left', 'hexaaddons' ) ) ),
			'offset'    => array( 'type' => 'number', 'label' => __( 'Distance from the bottom (px)', 'hexaaddons' ), 'default' => '20', 'min' => 0, 'max' => 300 ),
			'color'     => array( 'type' => 'color', 'shared' => 'primary_white', 'label' => __( 'Button colour', 'hexaaddons' ), 'default' => '#128c4b' ),
			'h_where'   => array( 'type' => 'heading', 'label' => __( 'Where and when', 'hexaaddons' ) ),
			'devices'   => array( 'type' => 'select', 'label' => __( 'Devices', 'hexaaddons' ), 'default' => 'all', 'options' => array( 'all' => __( 'All', 'hexaaddons' ), 'mobile' => __( 'Phones only', 'hexaaddons' ), 'desktop' => __( 'Computers and tablets only', 'hexaaddons' ) ) ),
			'skip'      => array( 'type' => 'text', 'label' => __( 'Do not show on pages (IDs)', 'hexaaddons' ), 'placeholder' => '12, 34' ),
			'days'      => array( 'type' => 'select', 'label' => __( 'When', 'hexaaddons' ), 'default' => 'all', 'options' => $days, 'help' => __( 'In the time zone of the site (Settings > General).', 'hexaaddons' ) ),
			'from'      => array( 'type' => 'text', 'label' => __( 'From (hour)', 'hexaaddons' ), 'default' => '09:00', 'placeholder' => '09:00' ),
			'to'        => array( 'type' => 'text', 'label' => __( 'To (hour)', 'hexaaddons' ), 'default' => '17:00', 'placeholder' => '17:00' ),
		);
	}

	public function options_saved( array $old, array $new ): void {
		\HexaAddOns\Page_Cache::purge();
	}

	public function init(): void {
		if ( ! is_admin() && ! empty( Options::stored( 'chat' )['enabled'] ) ) {
			add_action( 'wp_enqueue_scripts', array( Button::class, 'enqueue' ) );
			add_action( 'wp_footer', array( Button::class, 'html' ) );
		}
	}
}
