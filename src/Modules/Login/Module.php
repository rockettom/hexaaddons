<?php
namespace HexaAddOns\Modules\Login;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Login protection (Free): a limit of attempts, an own login address and codes from an app on the phone. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'login';
	}

	public function title(): string {
		return __( 'Login protection', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Stops guessing of passwords, hides the login screen under your own address and adds a second step: a code from an app on the phone.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'Nothing is protected until these settings are saved for the first time. If you ever lock yourself out, add this line to wp-config.php and log in at the usual address: define( \'HEXA_ADDONS_LOGIN_OFF\', true );', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'h_limit' => array( 'type' => 'heading', 'label' => __( 'Limit of attempts', 'hexaaddons' ), 'help' => __( 'Counts wrong passwords from one internet address, also in the login form of WooCommerce and other plugins. After four blocks in a day the next one lasts 24 hours.', 'hexaaddons' ) ),
			'limit'   => array( 'type' => 'checkbox', 'label' => __( 'Limit', 'hexaaddons' ), 'default' => true, 'help' => __( 'Block an address after too many wrong passwords', 'hexaaddons' ) ),
			'tries'   => array( 'type' => 'number', 'label' => __( 'Wrong passwords allowed', 'hexaaddons' ), 'default' => '5', 'min' => 3, 'max' => 50 ),
			'minutes' => array( 'type' => 'number', 'label' => __( 'Block for (minutes)', 'hexaaddons' ), 'default' => '15', 'min' => 1, 'max' => 1440 ),
			'allow'   => array( 'type' => 'textarea', 'label' => __( 'Addresses never blocked', 'hexaaddons' ), 'default' => '', 'placeholder' => '203.0.113.7', 'help' => __( 'IP addresses, one per line, e.g. of your office.', 'hexaaddons' ) ),
			'h_url'   => array( 'type' => 'heading', 'label' => __( 'Own login address', 'hexaaddons' ), 'help' => __( 'The usual wp-login.php and wp-admin stop answering people who are not logged in. This cuts down automatic attempts; it does not replace a good password. The address stays visible in e-mails about a new password.', 'hexaaddons' ) ),
			'url'     => array( 'type' => 'text', 'label' => __( 'Login address', 'hexaaddons' ), 'default' => '', 'placeholder' => __( 'e.g. my-entrance', 'hexaaddons' ), 'help' => __( 'The part after the address of the site. Empty: the usual wp-login.php. The new address is also sent to you by e-mail.', 'hexaaddons' ) ),
			'h_two'   => array( 'type' => 'heading', 'label' => __( 'Code from an app', 'hexaaddons' ), 'help' => __( 'Every person sets it up in Users > Profile, with Google Authenticator, Microsoft Authenticator, 1Password or another app that shows such codes.', 'hexaaddons' ) ),
			'two'     => array( 'type' => 'checkbox', 'label' => __( 'Two-step login', 'hexaaddons' ), 'default' => true, 'help' => __( 'Let people protect their accounts with a code', 'hexaaddons' ) ),
			'must'    => array( 'type' => 'select', 'label' => __( 'Required for', 'hexaaddons' ), 'default' => 'no', 'options' => array( 'no' => __( 'nobody, everyone decides', 'hexaaddons' ), 'admin' => __( 'administrators', 'hexaaddons' ), 'staff' => __( 'administrators, editors and shop managers', 'hexaaddons' ) ), 'help' => __( 'After logging in they see only their profile until they set it up.', 'hexaaddons' ) ),
			'h_other' => array( 'type' => 'heading', 'label' => __( 'Other', 'hexaaddons' ) ),
			'vague'   => array( 'type' => 'checkbox', 'label' => __( 'Messages', 'hexaaddons' ), 'default' => true, 'help' => __( 'Do not say whether the user name or the password was wrong', 'hexaaddons' ) ),
			'xmlrpc'  => array( 'type' => 'checkbox', 'label' => 'XML-RPC', 'default' => false, 'help' => __( 'Switch off logging in through XML-RPC, an old way used by few programs (Jetpack and the WordPress phone app may need it)', 'hexaaddons' ) ),
		);
	}

	/** Settings with defaults, safe before "init". Empty until the owner has saved them, so an update changes nothing. */
	public static function set(): array {
		$set = Options::stored( 'login' );
		return ! $set || self::off() ? array() : $set + array( 'limit' => true, 'tries' => '5', 'minutes' => '15', 'allow' => '', 'url' => '', 'two' => true, 'must' => 'no', 'vague' => true, 'xmlrpc' => false );
	}

	/** The way back for somebody who is locked out. */
	public static function off(): bool {
		return defined( 'HEXA_ADDONS_LOGIN_OFF' ) && HEXA_ADDONS_LOGIN_OFF;
	}

	public function options_saved( array $old, array $new ): void {
		Address::saved( (string) $old['url'], (string) $new['url'] );
	}

	public function init(): void {
		$set = self::set();
		if ( is_admin() ) {
			Panel::init();
		}
		if ( ! $set ) {
			return;
		}
		Attempts::init( $set );
		Address::init();
		if ( ! empty( $set['two'] ) ) {
			Codes::init();
		}
		if ( ! empty( $set['xmlrpc'] ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
		}
	}

	public function uninstall(): void {
		delete_option( Attempts::LIST );
		delete_metadata( 'user', 0, Codes::META, '', true );
		delete_metadata( 'user', 0, Codes::NEXT, '', true );
	}
}
