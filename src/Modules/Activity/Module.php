<?php
namespace HexaAddOns\Modules\Activity;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Activity log (Free): who changed what on the site, and when. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'activity';
	}

	public function title(): string {
		return __( 'Activity log', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Writes down who published, changed or deleted pages and posts, who signed in, which plugins were switched on or updated, which important settings changed and how orders moved. Filters, export to CSV and an e-mail about the most serious events.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'Passwords and keys are never written down. The log keeps the name of a person and, if you wish, a shortened internet address, so mention it in your privacy policy. It is part of the export and the erasing of personal data in WordPress.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'keep'     => array( 'type' => 'number', 'label' => __( 'Keep entries (days)', 'hexaaddons' ), 'default' => '90', 'min' => 7, 'max' => 730 ),
			'ip'       => array(
				'type'    => 'select',
				'label'   => __( 'Internet address', 'hexaaddons' ),
				'default' => 'short',
				'options' => array(
					'short' => __( 'Shortened (the last part is cut off)', 'hexaaddons' ),
					'none'  => __( 'Not written down', 'hexaaddons' ),
					'full'  => __( 'Whole', 'hexaaddons' ),
				),
			),
			'h_what'   => array( 'type' => 'heading', 'label' => __( 'What to write down', 'hexaaddons' ) ),
			'content'  => array( 'type' => 'checkbox', 'label' => __( 'Pages, posts and templates', 'hexaaddons' ), 'default' => true ),
			'users'    => array( 'type' => 'checkbox', 'label' => __( 'People: new accounts, deleted accounts, change of a role', 'hexaaddons' ), 'default' => true ),
			'login'    => array( 'type' => 'checkbox', 'label' => __( 'Logging in and wrong passwords', 'hexaaddons' ), 'default' => true ),
			'plugins'  => array( 'type' => 'checkbox', 'label' => __( 'Plugins and themes', 'hexaaddons' ), 'default' => true ),
			'settings' => array( 'type' => 'checkbox', 'label' => __( 'Important settings', 'hexaaddons' ), 'default' => true ),
			'shop'     => array( 'type' => 'checkbox', 'label' => __( 'Orders of the shop (change of the status)', 'hexaaddons' ), 'default' => true ),
			'h_alert'  => array( 'type' => 'heading', 'label' => __( 'E-mail', 'hexaaddons' ) ),
			'alert'    => array( 'type' => 'checkbox', 'label' => __( 'Tell me at once about', 'hexaaddons' ), 'default' => true, 'help' => __( 'A new administrator, a person who becomes an administrator, a plugin that is installed or switched on. The e-mail goes to the address for notifications of the site.', 'hexaaddons' ) ),
		);
	}

	/** Settings with defaults. */
	public static function set(): array {
		return Options::stored( 'activity' ) + array( 'keep' => '90', 'ip' => 'short', 'content' => true, 'users' => true, 'login' => true, 'plugins' => true, 'settings' => true, 'shop' => true, 'alert' => true );
	}

	public function init(): void {
		Log::init( self::set() );
		if ( is_admin() ) {
			Screen::init();
		}
	}

	public function uninstall(): void {
		Log::drop();
	}
}
