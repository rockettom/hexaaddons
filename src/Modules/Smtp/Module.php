<?php
namespace HexaAddOns\Modules\Smtp;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** E-mail through SMTP (Free): all messages of the site go through a real mailbox; test message and a log. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'smtp';
	}

	public function title(): string {
		return __( 'E-mail through SMTP', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Messages from forms, shop and WordPress are sent through your own mailbox, so they do not end up in spam. With a test message and a log of what was sent and what failed.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'The details are in the help of your mailbox or hosting, usually under "SMTP" or "outgoing mail". Gmail needs an app password. Save the settings, then send a test message.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'enabled'    => array( 'type' => 'checkbox', 'label' => 'SMTP', 'help' => __( 'Send all messages of this site through the server below', 'hexaaddons' ) ),
			'host'       => array( 'type' => 'text', 'label' => __( 'Server', 'hexaaddons' ), 'placeholder' => 'smtp.example.com' ),
			'secure'     => array(
				'type'    => 'select',
				'label'   => __( 'Encryption', 'hexaaddons' ),
				'default' => 'tls',
				'options' => array(
					'tls'  => __( 'STARTTLS (usually port 587)', 'hexaaddons' ),
					'ssl'  => __( 'SSL/TLS (usually port 465)', 'hexaaddons' ),
					'none' => __( 'None (not recommended)', 'hexaaddons' ),
				),
			),
			'port'       => array( 'type' => 'number', 'label' => __( 'Port', 'hexaaddons' ), 'default' => '587', 'min' => 1, 'max' => 65535 ),
			'user'       => array( 'type' => 'text', 'label' => __( 'User name', 'hexaaddons' ), 'placeholder' => 'office@example.com', 'help' => __( 'Usually the full e-mail address. Empty: the server needs no login.', 'hexaaddons' ) ),
			'pass'       => array( 'type' => 'secret', 'exact' => true, 'label' => __( 'Password', 'hexaaddons' ), 'help' => __( 'It is kept in the database of this site. To keep it out of the database, leave this empty and add HEXAADDONS_SMTP_PASS to wp-config.php.', 'hexaaddons' ) ),
			'h_from'     => array( 'type' => 'heading', 'label' => __( 'Sender', 'hexaaddons' ) ),
			'from'       => array( 'type' => 'email', 'label' => __( 'Sender address', 'hexaaddons' ), 'help' => __( 'Most servers accept only the address of the mailbox itself. Empty: the user name, if it is an address.', 'hexaaddons' ) ),
			'from_name'  => array( 'type' => 'text', 'label' => __( 'Sender name', 'hexaaddons' ), 'help' => __( 'Empty: the name of the site.', 'hexaaddons' ) ),
			'force'      => array( 'type' => 'checkbox', 'label' => __( 'Other plugins', 'hexaaddons' ), 'help' => __( 'Use this sender also when another plugin sets its own', 'hexaaddons' ), 'default' => true ),
			'h_log'      => array( 'type' => 'heading', 'label' => __( 'Log', 'hexaaddons' ), 'help' => __( 'Date, recipient, subject and result of the last 200 messages. The text of the messages is not saved.', 'hexaaddons' ) ),
			'log'        => array( 'type' => 'checkbox', 'label' => __( 'Log', 'hexaaddons' ), 'help' => __( 'Keep a log of sent messages (works also without SMTP)', 'hexaaddons' ) ),
			'days'       => array( 'type' => 'number', 'label' => __( 'Delete after (days)', 'hexaaddons' ), 'default' => '30', 'min' => 1, 'max' => 365 ),
		);
	}

	public function options_saved( array $old, array $new ): void {
		if ( empty( $new['log'] ) ) {
			Log::clear();
		}
	}

	public function init(): void {
		$o = Options::stored( 'smtp' );
		if ( ! empty( $o['enabled'] ) && '' !== (string) ( $o['host'] ?? '' ) ) {
			Mailer::init();
		}
		if ( ! empty( $o['log'] ) ) {
			Log::init();
		}
		if ( is_admin() ) {
			Panel::init();
		}
	}

	public function uninstall(): void {
		Log::clear();
	}
}
