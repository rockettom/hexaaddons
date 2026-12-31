<?php
namespace HexaAddOns\Modules\Legal;

defined( 'ABSPATH' ) || exit;

/** Drafts of legal texts (Free): privacy policy, cookie policy, terms of a shop and information about returns. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'legal';
	}

	public function title(): string {
		return __( 'Legal texts', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Answer a few questions and get drafts of the privacy policy, the cookie policy, the terms of a shop and the information about returns, as pages in draft. The data of your company are taken from the settings of the site. The texts are a starting point, not legal advice: have them checked before you publish.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'Fill in the fields, save, then use the buttons above to create the pages as drafts. What is missing is marked in the text. Read every page, correct it and publish it yourself. The texts follow the law of the European Union; for another country ask a lawyer there.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'h_who'     => array( 'type' => 'heading', 'label' => __( 'Who you are', 'hexaaddons' ) ),
			'company'   => array( 'type' => 'text', 'shared' => 'company', 'label' => __( 'Name of the company or person', 'hexaaddons' ) ),
			'address'   => array( 'type' => 'textarea', 'shared' => 'address', 'label' => __( 'Address', 'hexaaddons' ), 'rows' => 3 ),
			'tax_id'    => array( 'type' => 'text', 'shared' => 'tax_id', 'label' => __( 'Tax number', 'hexaaddons' ) ),
			'email'     => array( 'type' => 'email', 'shared' => 'email', 'label' => __( 'E-mail', 'hexaaddons' ) ),
			'phone'     => array( 'type' => 'text', 'shared' => 'phone', 'label' => __( 'Phone', 'hexaaddons' ) ),
			'country'   => array(
				'type'    => 'select',
				'label'   => __( 'Law of', 'hexaaddons' ),
				'default' => 'eu',
				'options' => array(
					'eu' => __( 'European Union (general)', 'hexaaddons' ),
					'pl' => __( 'Poland', 'hexaaddons' ),
				),
			),
			'h_data'    => array( 'type' => 'heading', 'label' => __( 'What the site does with data of people', 'hexaaddons' ) ),
			'forms'     => array( 'type' => 'checkbox', 'label' => __( 'Contact forms', 'hexaaddons' ), 'default' => true ),
			'comments'  => array( 'type' => 'checkbox', 'label' => __( 'Comments', 'hexaaddons' ), 'default' => false ),
			'accounts'  => array( 'type' => 'checkbox', 'label' => __( 'Accounts of visitors', 'hexaaddons' ), 'default' => false ),
			'newsletter' => array( 'type' => 'checkbox', 'label' => __( 'Newsletter', 'hexaaddons' ), 'default' => false ),
			'shop'      => array( 'type' => 'checkbox', 'label' => __( 'Shop (orders of goods)', 'hexaaddons' ), 'default' => false ),
			'stats'     => array( 'type' => 'checkbox', 'label' => __( 'Statistics of visits (for example Google Analytics)', 'hexaaddons' ), 'default' => false ),
			'ads'       => array( 'type' => 'checkbox', 'label' => __( 'Advertising and pixels (for example Meta Pixel)', 'hexaaddons' ), 'default' => false ),
			'services'  => array( 'type' => 'textarea', 'label' => __( 'Companies that receive data', 'hexaaddons' ), 'rows' => 4, 'help' => __( 'One per line, with what they do, for example: Hosting company X: hosting of the site.', 'hexaaddons' ) ),
			'keep_forms' => array( 'type' => 'text', 'label' => __( 'How long messages from forms are kept', 'hexaaddons' ), 'default' => '', 'placeholder' => __( 'e.g. 12 months', 'hexaaddons' ) ),
			'h_shop'    => array( 'type' => 'heading', 'label' => __( 'Shop', 'hexaaddons' ) ),
			'pay'       => array( 'type' => 'textarea', 'label' => __( 'Ways to pay', 'hexaaddons' ), 'rows' => 3, 'help' => __( 'One per line, for example: card, BLIK, bank transfer.', 'hexaaddons' ) ),
			'delivery'  => array( 'type' => 'textarea', 'label' => __( 'Ways of delivery and time', 'hexaaddons' ), 'rows' => 3, 'help' => __( 'One per line, for example: courier, 1-2 working days.', 'hexaaddons' ) ),
			'returns'   => array( 'type' => 'select', 'label' => __( 'Who pays for the return of goods', 'hexaaddons' ), 'default' => 'buyer', 'options' => array( 'buyer' => __( 'The buyer', 'hexaaddons' ), 'seller' => __( 'The seller', 'hexaaddons' ) ) ),
		);
	}

	public function init(): void {
		add_action( 'hexa_addons_options_top', array( Panel::class, 'show' ) );
		add_action( 'admin_post_hexa_addons_legal', array( Panel::class, 'create' ) );
	}

	public function uninstall(): void {
		delete_option( Panel::MADE );
	}
}
