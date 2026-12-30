<?php
namespace HexaAddOns\Modules\Cookies;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/**
 * Cookie banner (Free): consent by category, Google Consent Mode v2, optional Google tag that waits for consent.
 * Does nothing until it is switched on in its settings.
 */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'cookies';
	}

	public function title(): string {
		return __( 'Cookie banner', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Asks visitors for consent by category (preferences, statistics, marketing), tells Google about it with Consent Mode v2 and lets visitors change their mind later.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'Visitors can open the settings again with the small button or with any link to #hexa-cookies (e.g. in the footer). The banner is a tool: whether your site meets the law also depends on your privacy policy and on the scripts you use.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'enabled'       => array( 'type' => 'checkbox', 'label' => __( 'Banner', 'hexaaddons' ), 'help' => __( 'Show the cookie banner on the site', 'hexaaddons' ) ),
			'h_text'        => array( 'type' => 'heading', 'label' => __( 'Texts', 'hexaaddons' ), 'help' => __( 'Leave a field empty to use the text shown in grey.', 'hexaaddons' ) ),
			'title'         => array( 'type' => 'text', 'label' => __( 'Title', 'hexaaddons' ), 'fallback' => __( 'We respect your privacy', 'hexaaddons' ), 'translatable' => true ),
			'text'          => array( 'type' => 'textarea', 'label' => __( 'Text', 'hexaaddons' ), 'fallback' => __( 'We use cookies that the site needs to work and, with your consent, cookies for statistics and marketing. You can change your choice at any time.', 'hexaaddons' ), 'translatable' => true ),
			'accept'        => array( 'type' => 'text', 'label' => __( '"Accept all" button', 'hexaaddons' ), 'fallback' => __( 'Accept all', 'hexaaddons' ), 'translatable' => true ),
			'reject'        => array( 'type' => 'text', 'label' => __( '"Reject" button', 'hexaaddons' ), 'fallback' => __( 'Only necessary', 'hexaaddons' ), 'translatable' => true ),
			'settings'      => array( 'type' => 'text', 'label' => __( '"Settings" button', 'hexaaddons' ), 'fallback' => __( 'Settings', 'hexaaddons' ), 'translatable' => true ),
			'save'          => array( 'type' => 'text', 'label' => __( '"Save my choice" button', 'hexaaddons' ), 'fallback' => __( 'Save my choice', 'hexaaddons' ), 'translatable' => true ),
			'policy'        => array( 'type' => 'page', 'label' => __( 'Privacy policy page', 'hexaaddons' ), 'none' => __( '- the one from Settings > Privacy -', 'hexaaddons' ) ),
			'h_cats'        => array( 'type' => 'heading', 'label' => __( 'Categories', 'hexaaddons' ), 'help' => __( 'Offer only the categories your site really uses.', 'hexaaddons' ) ),
			'cat_p'         => array( 'type' => 'checkbox', 'label' => __( 'Preferences', 'hexaaddons' ), 'help' => __( 'Remember choices such as language or region', 'hexaaddons' ), 'default' => false ),
			'cat_a'         => array( 'type' => 'checkbox', 'label' => __( 'Statistics', 'hexaaddons' ), 'help' => __( 'Google Analytics, Clarity, Hotjar...', 'hexaaddons' ), 'default' => true ),
			'cat_m'         => array( 'type' => 'checkbox', 'label' => __( 'Marketing', 'hexaaddons' ), 'help' => __( 'Google Ads, Meta Pixel, embedded videos...', 'hexaaddons' ), 'default' => true ),
			'h_google'      => array( 'type' => 'heading', 'label' => __( 'Google', 'hexaaddons' ) ),
			'consent_mode'  => array( 'type' => 'checkbox', 'label' => __( 'Consent Mode v2', 'hexaaddons' ), 'help' => __( 'Tell Google tags what the visitor agreed to (everything is denied until they choose)', 'hexaaddons' ), 'default' => true ),
			'google_id'     => array( 'type' => 'text', 'label' => __( 'Google tag ID (optional)', 'hexaaddons' ), 'placeholder' => 'G-XXXXXXXXXX / GTM-XXXXXXX / AW-XXXXXXXXX', 'help' => __( 'Fill it in only if no other plugin adds this tag to your site.', 'hexaaddons' ) ),
			'google_load'   => array(
				'type'    => 'select',
				'label'   => __( 'Load the Google tag', 'hexaaddons' ),
				'default' => 'after',
				'options' => array(
					'after'  => __( 'Only after consent to statistics or marketing (recommended)', 'hexaaddons' ),
					'always' => __( 'Always; without consent it works without cookies (advanced Consent Mode)', 'hexaaddons' ),
				),
			),
			'h_look'        => array( 'type' => 'heading', 'label' => __( 'Appearance', 'hexaaddons' ) ),
			'layout'        => array(
				'type'    => 'select',
				'label'   => __( 'Position', 'hexaaddons' ),
				'default' => 'left',
				'options' => array(
					'left'   => __( 'Box at the bottom left', 'hexaaddons' ),
					'right'  => __( 'Box at the bottom right', 'hexaaddons' ),
					'bar'    => __( 'Bar at the bottom', 'hexaaddons' ),
					'center' => __( 'Window in the middle, page dimmed', 'hexaaddons' ),
				),
			),
			'color_bg'      => array( 'type' => 'color', 'label' => __( 'Background', 'hexaaddons' ), 'default' => '#ffffff' ),
			'color_text'    => array( 'type' => 'color', 'label' => __( 'Text colour', 'hexaaddons' ), 'default' => '#1f2937' ),
			'color_btn'     => array( 'type' => 'color', 'shared' => 'primary', 'label' => __( 'Buttons', 'hexaaddons' ), 'default' => '#1d4ed8' ),
			'color_btntext' => array( 'type' => 'color', 'shared' => 'on_primary', 'label' => __( 'Button text', 'hexaaddons' ), 'default' => '#ffffff' ),
			'reopen'        => array(
				'type'    => 'select',
				'label'   => __( 'Button to change the choice', 'hexaaddons' ),
				'default' => 'left',
				'options' => array(
					'left'  => __( 'Small button at the bottom left', 'hexaaddons' ),
					'right' => __( 'Small button at the bottom right', 'hexaaddons' ),
					'none'  => __( 'None (I add a link to #hexa-cookies myself)', 'hexaaddons' ),
				),
			),
			'h_time'        => array( 'type' => 'heading', 'label' => __( 'Validity', 'hexaaddons' ) ),
			'days'          => array( 'type' => 'number', 'label' => __( 'Ask again after (days)', 'hexaaddons' ), 'default' => '180', 'min' => 1, 'max' => 390 ),
			'revision'      => array( 'type' => 'number', 'label' => __( 'Version of the consent', 'hexaaddons' ), 'default' => '1', 'min' => 1, 'max' => 9999, 'help' => __( 'Raise it by 1 to ask everybody again, e.g. after you add a new tool.', 'hexaaddons' ) ),
		);
	}

	public function options_saved( array $old, array $new ): void {
		\HexaAddOns\Page_Cache::purge();
	}

	public function init(): void {
		if ( ! empty( Options::stored( 'cookies' )['enabled'] ) ) {
			Banner::init();
		}
	}
}
