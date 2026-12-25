<?php
namespace HexaAddOns\Modules\Forms;

defined( 'ABSPATH' ) || exit;

/**
 * Forms (Free): contact form widget, spam protection without outside services, list of messages.
 */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'forms';
	}

	public function title(): string {
		return __( 'Forms', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Contact form widget: your own fields, e-mail to you, spam protection without outside services, messages saved in the admin.', 'hexaaddons' );
	}

	public function widgets(): array {
		return array( new Contact_Form() );
	}

	public function options(): array {
		return array(
			'proxy' => array(
				'type'    => 'select',
				'label'   => __( 'Visitors reach the site', 'hexaaddons' ),
				'options' => \HexaAddOns\Visitor::choices(),
				'default' => '',
				'help'    => __( 'Forms accept 5 messages in 10 minutes from one address. Behind Cloudflare or another proxy all visitors can look like one address: choose it here. Leave "Directly" when you are not sure.', 'hexaaddons' ),
			),
		);
	}

	public function init(): void {
		Submit::init();
		Recipients::init();
		Entries::init();
	}

	public function activate(): void {
		Entries::schedule();
	}

	public function deactivate(): void {
		Entries::unschedule();
	}
}
