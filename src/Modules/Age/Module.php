<?php
namespace HexaAddOns\Modules\Age;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Age question before the whole site or chosen pages and products (Free). */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'age';
	}

	public function title(): string {
		return __( 'Age question', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Asks visitors about their age before they see the whole site or chosen pages, categories and products, for example with alcohol. The answer is remembered in the browser. It does nothing until you choose where to ask.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'The window only asks: it does not check documents, and a visitor can give a wrong answer. Some goods and countries need a real check of age, for example at the delivery of a parcel. Works with cached pages.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'where' => array( 'type' => 'select', 'label' => __( 'Where to ask', 'hexaaddons' ), 'default' => '', 'options' => array( '' => __( 'Nowhere (switched off)', 'hexaaddons' ), 'site' => __( 'Whole site', 'hexaaddons' ), 'some' => __( 'Only what is chosen below', 'hexaaddons' ) ) ),
			'pages' => array( 'type' => 'text', 'label' => __( 'Pages (IDs)', 'hexaaddons' ), 'placeholder' => '12, 34', 'help' => __( 'Pages, posts or products. A product can also be marked in its data: General > Age question.', 'hexaaddons' ) ),
			'cats'  => array( 'type' => 'text', 'label' => __( 'Categories (slugs)', 'hexaaddons' ), 'placeholder' => 'wine, spirits', 'help' => __( 'Categories of posts or products, with the categories below them. The question is asked on their lists and on everything inside.', 'hexaaddons' ) ),
			'h_ask' => array( 'type' => 'heading', 'label' => __( 'Question', 'hexaaddons' ) ),
			'age'   => array( 'type' => 'number', 'label' => __( 'Age', 'hexaaddons' ), 'default' => '18', 'min' => 1, 'max' => 99 ),
			'how'   => array( 'type' => 'select', 'label' => __( 'How to ask', 'hexaaddons' ), 'default' => 'yes', 'options' => array( 'yes' => __( 'Two buttons: yes and no', 'hexaaddons' ), 'date' => __( 'Date of birth', 'hexaaddons' ) ), 'help' => __( 'The date of birth is not sent anywhere and not kept.', 'hexaaddons' ) ),
			'title' => array( 'type' => 'text', 'label' => __( 'Heading', 'hexaaddons' ), 'default' => '', 'fallback' => __( 'Are you at least {age} years old?', 'hexaaddons' ), 'translatable' => true ),
			'text'  => array( 'type' => 'textarea', 'label' => __( 'Text', 'hexaaddons' ), 'default' => '', 'fallback' => __( 'This content is only for adults.', 'hexaaddons' ), 'translatable' => true ),
			'yes'   => array( 'type' => 'text', 'label' => __( 'Button "yes"', 'hexaaddons' ), 'default' => '', 'fallback' => __( 'Yes, let me in', 'hexaaddons' ), 'translatable' => true ),
			'no'    => array( 'type' => 'text', 'label' => __( 'Button "no"', 'hexaaddons' ), 'default' => '', 'fallback' => __( 'No', 'hexaaddons' ), 'translatable' => true ),
			'sorry' => array( 'type' => 'textarea', 'label' => __( 'Text for people who are too young', 'hexaaddons' ), 'default' => '', 'fallback' => __( 'Sorry, you are too young to see this content.', 'hexaaddons' ), 'translatable' => true ),
			'leave' => array( 'type' => 'url', 'label' => __( 'Or send them to this address', 'hexaaddons' ), 'placeholder' => 'https://', 'help' => __( 'Empty: the text above and a link to the home page, if the question is not asked there.', 'hexaaddons' ) ),
			'days'  => array( 'type' => 'number', 'label' => __( 'Remember the answer (days)', 'hexaaddons' ), 'default' => '30', 'min' => 0, 'max' => 365, 'help' => __( '0 = until the browser is closed.', 'hexaaddons' ) ),
			'h_look' => array( 'type' => 'heading', 'label' => __( 'Appearance', 'hexaaddons' ) ),
			'logo'  => array( 'type' => 'image', 'shared' => 'logo', 'label' => __( 'Logo', 'hexaaddons' ) ),
			'back'  => array( 'type' => 'select', 'label' => __( 'Page behind the window', 'hexaaddons' ), 'default' => 'full', 'options' => array( 'full' => __( 'Fully covered', 'hexaaddons' ), 'blur' => __( 'Blurred', 'hexaaddons' ) ) ),
			'bg'    => array( 'type' => 'color', 'shared' => 'secondary_white', 'label' => __( 'Background', 'hexaaddons' ), 'default' => '#111827' ),
			'btn'   => array( 'type' => 'color', 'shared' => 'primary_white', 'label' => __( 'Button colour', 'hexaaddons' ), 'default' => '#1d4ed8' ),
		);
	}

	public function options_saved( array $old, array $new ): void {
		\HexaAddOns\Page_Cache::purge();
	}

	public function init(): void {
		if ( '' !== (string) ( Options::stored( 'age' )['where'] ?? '' ) ) {
			Gate::init();
		}
	}

	public function uninstall(): void {
		delete_post_meta_by_key( Gate::META );
	}
}
