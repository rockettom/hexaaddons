<?php
namespace HexaAddOns\Modules\Gsignin;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Sign in with Google (Free): a button in the login forms; a person with a Google account does not need another password. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'gsignin';
	}

	public function title(): string {
		return __( 'Sign in with Google', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Adds the button "Sign in with Google" to the login and sign-up forms, also of WooCommerce. A person whose e-mail address Google has confirmed gets in without another password. Accounts of editors and administrators are not opened this way unless you allow it.', 'hexaaddons' );
	}

	public function options_help(): string {
		/* translators: %s: address to paste in the Google console */
		return sprintf( __( 'In the Google Cloud console make an "OAuth client ID" of the type "Web application" and paste this address as an authorised redirect address: %s. Then copy the client ID and the secret here.', 'hexaaddons' ), Flow::callback_url() );
	}

	public function options(): array {
		return array(
			'id'     => array( 'type' => 'text', 'label' => __( 'Client ID', 'hexaaddons' ), 'default' => '', 'placeholder' => '1234567890-abcdef' ),
			'secret' => array( 'type' => 'secret', 'label' => __( 'Client secret', 'hexaaddons' ) ),
			'create' => array( 'type' => 'checkbox', 'label' => __( 'New people', 'hexaaddons' ), 'default' => true, 'help' => __( 'Make an account for a person who has none yet (the role below). When it is off, only people who already have an account can use the button.', 'hexaaddons' ) ),
			'role'   => array( 'type' => 'select', 'label' => __( 'Role of a new account', 'hexaaddons' ), 'default' => 'default', 'options' => array( 'default' => __( 'The default role of the site', 'hexaaddons' ), 'subscriber' => __( 'Subscriber', 'hexaaddons' ), 'customer' => __( 'Customer (WooCommerce)', 'hexaaddons' ) ) ),
			'staff'  => array( 'type' => 'checkbox', 'label' => __( 'Staff', 'hexaaddons' ), 'default' => false, 'help' => __( 'Also let people who can edit the site (authors, editors, administrators, shop managers) sign in with Google', 'hexaaddons' ) ),
			'label'  => array( 'type' => 'text', 'label' => __( 'Text of the button', 'hexaaddons' ), 'default' => '', 'fallback' => __( 'Sign in with Google', 'hexaaddons' ), 'translatable' => true ),
		);
	}

	/** Settings, or an empty array when the button must not be shown. */
	public static function set(): array {
		$set = Options::stored( 'gsignin' );
		if ( ( defined( 'HEXA_ADDONS_GSIGNIN_OFF' ) && HEXA_ADDONS_GSIGNIN_OFF ) || '' === (string) ( $set['id'] ?? '' ) || '' === (string) ( $set['secret'] ?? '' ) ) {
			return array();
		}
		return $set + array( 'create' => true, 'role' => 'default', 'staff' => false, 'label' => '' );
	}

	public function init(): void {
		Flow::init();
	}

	public function uninstall(): void {
		delete_metadata( 'user', 0, Flow::META, '', true );
	}
}
