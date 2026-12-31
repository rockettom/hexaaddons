<?php
namespace HexaAddOns\Modules\Captcha;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Captcha (Free): Cloudflare Turnstile, hCaptcha or reCAPTCHA in the forms of the site, in logging in, signing up, comments and the checkout. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'captcha';
	}

	public function title(): string {
		return __( 'Captcha', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Stops robots in contact forms, logging in, signing up, forgotten passwords, comments and the checkout of the shop, with Cloudflare Turnstile, hCaptcha or reCAPTCHA (the checkbox version). The service you choose receives the address and browser data of the visitor, so mention it in your privacy policy.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'Make a free account at the service, add this site, and paste the site key and the secret key here. Nothing is checked until both keys are saved. If you ever lock yourself out, add this line to wp-config.php: define( \'HEXA_ADDONS_CAPTCHA_OFF\', true );', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'provider' => array(
				'type'    => 'select',
				'label'   => __( 'Service', 'hexaaddons' ),
				'default' => '',
				'options' => array(
					''          => __( 'None (switched off)', 'hexaaddons' ),
					'turnstile' => 'Cloudflare Turnstile',
					'hcaptcha'  => 'hCaptcha',
					'recaptcha' => 'reCAPTCHA (v2, checkbox)',
				),
			),
			'site'     => array( 'type' => 'text', 'label' => __( 'Site key', 'hexaaddons' ), 'default' => '' ),
			'secret'   => array( 'type' => 'secret', 'label' => __( 'Secret key', 'hexaaddons' ) ),
			'h_where'  => array( 'type' => 'heading', 'label' => __( 'Where to ask', 'hexaaddons' ) ),
			'forms'    => array( 'type' => 'checkbox', 'label' => __( 'Contact forms', 'hexaaddons' ), 'default' => true, 'help' => __( 'The forms made with the HexaAddOns form widget', 'hexaaddons' ) ),
			'login'    => array( 'type' => 'checkbox', 'label' => __( 'Logging in', 'hexaaddons' ), 'default' => true, 'help' => __( 'The login screen of WordPress and the login form of WooCommerce', 'hexaaddons' ) ),
			'register' => array( 'type' => 'checkbox', 'label' => __( 'Signing up', 'hexaaddons' ), 'default' => true ),
			'lost'     => array( 'type' => 'checkbox', 'label' => __( 'Forgotten password', 'hexaaddons' ), 'default' => true ),
			'comments' => array( 'type' => 'checkbox', 'label' => __( 'Comments', 'hexaaddons' ), 'default' => true, 'help' => __( 'Only for people who are not logged in', 'hexaaddons' ) ),
			'checkout' => array( 'type' => 'checkbox', 'label' => __( 'Checkout of the shop', 'hexaaddons' ), 'default' => false, 'help' => __( 'The classic checkout form of WooCommerce. A checkout with blocks is not covered.', 'hexaaddons' ) ),
			'h_other'  => array( 'type' => 'heading', 'label' => __( 'Other', 'hexaaddons' ) ),
			'load'     => array(
				'type'    => 'select',
				'label'   => __( 'Load the service', 'hexaaddons' ),
				'default' => 'view',
				'options' => array(
					'view' => __( 'When the form comes into view (less loading for people who only read)', 'hexaaddons' ),
					'now'  => __( 'With the page', 'hexaaddons' ),
				),
			),
			'down'     => array( 'type' => 'checkbox', 'label' => __( 'If the service does not answer', 'hexaaddons' ), 'default' => true, 'help' => __( 'Let people in when the service is out of order, instead of blocking everybody', 'hexaaddons' ) ),
		);
	}

	/** Settings with defaults; empty when nothing should be checked. */
	public static function set(): array {
		$set = Options::stored( 'captcha' );
		if ( ( defined( 'HEXA_ADDONS_CAPTCHA_OFF' ) && HEXA_ADDONS_CAPTCHA_OFF ) || ! isset( Provider::ALL[ (string) ( $set['provider'] ?? '' ) ] ) || '' === (string) ( $set['site'] ?? '' ) || '' === (string) ( $set['secret'] ?? '' ) ) {
			return array();
		}
		return $set + array( 'forms' => true, 'login' => true, 'register' => true, 'lost' => true, 'comments' => true, 'checkout' => false, 'load' => 'view', 'down' => true );
	}

	public function init(): void {
		$set = self::set();
		if ( $set ) {
			Guard::init( $set );
		}
	}
}
