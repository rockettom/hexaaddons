<?php
namespace HexaAddOns\Modules\Access;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Accessibility check (Free): points out obstacles for people with disabilities, and prepares an accessibility statement. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'access';
	}

	public function title(): string {
		return __( 'Accessibility check', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Shows what makes a page hard to use for people with disabilities: weak contrast, pictures without a description, wrong order of headings, links and fields without a name. Works in the HexaBuilder editor and on the site. It also prepares an accessibility statement to fill in.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'In the HexaBuilder editor choose "Check accessibility" in the "More" menu. On the site use the same item in the bar at the top; it also checks the menu and the footer. The check finds common mistakes. It does not find all of them and is not a proof that the site meets the law or the WCAG standard.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'bar'       => array( 'type' => 'checkbox', 'label' => __( 'Check on the site', 'hexaaddons' ), 'default' => true, 'help' => __( 'Show "Check accessibility" in the bar at the top of the site, for people who can edit pages', 'hexaaddons' ) ),
			'head'      => array( 'type' => 'heading', 'label' => __( 'Accessibility statement', 'hexaaddons' ), 'help' => __( 'Fill in the fields, save, then use the button above to create the page as a draft. Read it, correct it and publish it yourself. Public institutions usually have to use the official form of their country instead.', 'hexaaddons' ) ),
			'name'      => array( 'type' => 'text', 'shared' => 'company', 'label' => __( 'Name of the company or institution', 'hexaaddons' ) ),
			'state'     => array(
				'type'    => 'select',
				'label'   => __( 'State of the site', 'hexaaddons' ),
				'default' => 'part',
				'options' => array(
					'full' => __( 'Meets WCAG 2.2 at level AA', 'hexaaddons' ),
					'part' => __( 'Partly meets WCAG 2.2 at level AA', 'hexaaddons' ),
					'none' => __( 'Does not meet WCAG 2.2 at level AA', 'hexaaddons' ),
				),
				'help'    => __( 'Choose the first one only after a full examination of the site.', 'hexaaddons' ),
			),
			'issues'    => array( 'type' => 'textarea', 'label' => __( 'What is not accessible yet', 'hexaaddons' ), 'rows' => 5, 'help' => __( 'One item per line, for example: the films have no captions.', 'hexaaddons' ) ),
			'help'      => array( 'type' => 'textarea', 'label' => __( 'What helps on the site', 'hexaaddons' ), 'rows' => 4, 'help' => __( 'One item per line, for example: the whole site can be used with the keyboard.', 'hexaaddons' ) ),
			'method'    => array(
				'type'    => 'select',
				'label'   => __( 'How it was assessed', 'hexaaddons' ),
				'default' => 'self',
				'options' => array(
					'self' => __( 'Own assessment', 'hexaaddons' ),
					'out'  => __( 'Examination by another company', 'hexaaddons' ),
				),
			),
			'email'     => array( 'type' => 'email', 'shared' => 'email', 'label' => __( 'E-mail for reports', 'hexaaddons' ) ),
			'phone'     => array( 'type' => 'text', 'shared' => 'phone', 'label' => __( 'Phone', 'hexaaddons' ) ),
			'authority' => array( 'type' => 'textarea', 'label' => __( 'Where a complaint can be made', 'hexaaddons' ), 'rows' => 3, 'help' => __( 'Name and address of the authority that supervises accessibility in your country. Check it on an official website.', 'hexaaddons' ) ),
		);
	}

	public function init(): void {
		add_filter( 'hexa_editor_config', array( Checker::class, 'editor' ), 40 );
		if ( Options::stored( 'access' )['bar'] ?? true ) {
			add_action( 'admin_bar_menu', array( Checker::class, 'bar' ), 90 );
			add_action( 'wp_enqueue_scripts', array( Checker::class, 'site' ) );
		}
		add_action( 'hexa_addons_options_top', array( Statement::class, 'panel' ) );
		add_action( 'admin_post_hexa_addons_statement', array( Statement::class, 'create' ) );
	}

	public function uninstall(): void {
		delete_option( Statement::MADE );
	}
}
