<?php
namespace HexaAddOns\Admin;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Module;
use HexaAddOns\Modules;

/**
 * Where the screens of the modules are: tabs shared by related modules (e.g. Forms: messages, integrations, newsletter)
 * and the HexaAddOns column in the HexaApp menu of HexaBuilder (1.18 and newer). A module that is switched on has its
 * place there; the menu on the left gets only the modules somebody has chosen ("Show in the left menu").
 */
final class App_Menu {

	/** Modules shown in the menu on the left. */
	public const LEFT = 'hexa_addons_left';

	public static function init(): void {
		add_action( 'all_admin_notices', array( self::class, 'tabs' ), 1 );
		add_filter( 'hexa_app_menu', array( self::class, 'menu' ) );
		add_filter( 'hexa_app_menu_current', array( self::class, 'current' ), 10, 2 );
		add_filter( 'hexa_app_menu_foot', array( self::class, 'foot' ) );
		add_filter( 'hexa_widget_help', array( self::class, 'widget_help' ), 10, 2 );
		add_action( 'hexa_site_everywhere', array( Options::class, 'follow_site' ) );
	}

	/** HexaBuilder has the HexaApp menu and pages with descriptions. */
	public static function shared(): bool {
		return class_exists( '\HexaBuilder\Admin\App_Menu' ) && class_exists( '\HexaBuilder\Admin\Help_Page' );
	}

	// ---- Screens of a module ----

	/**
	 * Lists and settings of a module, as far as the current user may open them.
	 *
	 * @return array<string,array{label:string,url:string,new:int}> Key (post type, page, "tax:<taxonomy>" or "set:<module>") => screen.
	 */
	private static function places( string $slug, bool $many ): array {
		$module = Modules::get( $slug );
		if ( ! $module || ! Modules::enabled( $slug ) ) {
			return array();
		}
		$out = array();
		foreach ( Catalog::LISTS[ $slug ] ?? array() as $type ) {
			if ( str_starts_with( $type, 'hexa-addons-' ) ) { // A screen of its own, not a list of a content type.
				if ( current_user_can( Screen::CAP ) ) {
					$out[ $type ] = array( 'label' => Catalog::page_label( $type ), 'url' => admin_url( 'admin.php?page=' . $type ), 'new' => 0 );
				}
				continue;
			}
			$object = get_post_type_object( $type );
			if ( $object && current_user_can( $object->cap->edit_posts ) ) {
				$new          = in_array( $type, Catalog::WAITING, true ) ? (int) ( wp_count_posts( $type )->pending ?? 0 ) : 0;
				$out[ $type ] = array( 'label' => (string) $object->labels->name, 'url' => admin_url( 'edit.php?post_type=' . $type ), 'new' => $new );
				foreach ( get_object_taxonomies( $type, 'objects' ) as $tax ) {
					if ( str_starts_with( $tax->name, 'hexa_' ) && $tax->show_ui && current_user_can( $tax->cap->manage_terms ) ) {
						$out[ 'tax:' . $tax->name ] = array( 'label' => (string) $tax->labels->name, 'url' => admin_url( 'edit-tags.php?taxonomy=' . $tax->name . '&post_type=' . $type ), 'new' => 0 );
					}
				}
			}
		}
		if ( $module->options() && current_user_can( Screen::CAP ) ) {
			/* translators: %s: module name */
			$label                 = ! $many ? __( 'Settings', 'hexaaddons' ) : ( $out ? sprintf( __( '%s: settings', 'hexaaddons' ), $module->title() ) : $module->title() );
			$out[ 'set:' . $slug ] = array( 'label' => $label, 'url' => Screen::url( array( 'module' => $slug ) ), 'new' => 0 );
		}
		return $out;
	}

	/**
	 * One item of the menu: the screens of a module or of a group of related modules.
	 *
	 * @return array{label:string,slugs:string[],places:array<string,array{label:string,url:string,new:int}>}
	 */
	private static function item( string $slug ): array {
		$hub   = Catalog::hub( $slug );
		$slugs = $hub ? $hub['modules'] : array( $slug );
		$out   = array( 'label' => $hub ? $hub['label'] : ( Modules::get( $slug ) ? Modules::get( $slug )->title() : '' ), 'slugs' => $slugs, 'places' => array() );
		foreach ( $slugs as $one ) {
			$out['places'] += self::places( $one, count( $slugs ) > 1 );
		}
		return $out;
	}

	/** Key of the open screen, as in places(); empty on other screens. */
	private static function here(): string {
		global $pagenow, $typenow;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only marks a tab.
		$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$module = isset( $_GET['module'] ) ? sanitize_key( wp_unslash( $_GET['module'] ) ) : '';
		// phpcs:enable
		if ( Screen::PAGE === $page ) {
			return '' !== $module ? 'set:' . $module : '';
		}
		if ( 'edit-tags.php' === $pagenow || 'term.php' === $pagenow ) {
			return 'tax:' . (string) $GLOBALS['taxnow'];
		}
		return '' !== $page ? $page : ( in_array( $pagenow, array( 'edit.php', 'post.php', 'post-new.php' ), true ) ? (string) $typenow : '' );
	}

	/** Module a screen belongs to. */
	private static function owner( string $here ): string {
		if ( str_starts_with( $here, 'set:' ) ) {
			return substr( $here, 4 );
		}
		if ( str_starts_with( $here, 'tax:' ) ) {
			$here = (string) ( $GLOBALS['typenow'] ?? '' );
		}
		foreach ( '' !== $here ? Catalog::LISTS : array() as $slug => $types ) {
			if ( in_array( $here, $types, true ) ) {
				return $slug;
			}
		}
		return '';
	}

	/** Tabs above the lists and settings of related modules. */
	public static function tabs(): void {
		global $pagenow;
		$here  = self::here();
		$owner = self::owner( $here );
		if ( '' === $owner || ! in_array( $pagenow, array( 'edit.php', 'edit-tags.php', 'admin.php' ), true ) ) {
			return;
		}
		$item = self::item( $owner );
		$hub  = null !== Catalog::hub( $owner );
		if ( ! isset( $item['places'][ $here ] ) || ( count( $item['places'] ) < 2 && ! $hub ) ) {
			return;
		}
		// The name of the item in the menu, so that the screen has the same name as the way to it.
		if ( $hub ) {
			echo '<p style="margin:16px 20px 0 0;font-size:13px;font-weight:600;opacity:.75">' . esc_html__( 'HexaAddOns', 'hexaaddons' ) . ' &rsaquo; ' . esc_html( $item['label'] ) . '</p>';
		}
		if ( count( $item['places'] ) < 2 ) {
			return;
		}
		echo '<nav class="nav-tab-wrapper" style="margin:8px 20px 0 0" aria-label="' . esc_attr( $item['label'] ) . '">';
		foreach ( $item['places'] as $key => $place ) {
			echo '<a class="nav-tab' . ( $key === $here ? ' nav-tab-active" aria-current="page' : '' ) . '" href="' . esc_url( $place['url'] ) . '">' . esc_html( $place['label'] ) . ( $place['new'] ? ' (' . (int) $place['new'] . ')' : '' ) . '</a>';
		}
		echo '</nav>';
	}

	// ---- The HexaApp menu ----

	/** @return string[] */
	public static function pinned(): array {
		$left = get_option( self::LEFT, array() );
		return is_array( $left ) ? array_map( 'strval', $left ) : array();
	}

	public static function pin( string $slug, bool $on ): void {
		$left = array_diff( self::pinned(), array( $slug ) );
		if ( $on ) {
			$left[] = $slug;
		}
		update_option( self::LEFT, array_values( $left ), true );
	}

	/** Address of the page with a description of a module. */
	public static function help_url( string $slug ): string {
		return Screen::url( array( 'help' => $slug ) );
	}

	/**
	 * @param mixed $columns Columns of the menu.
	 * @return mixed
	 */
	public static function menu( $columns ) {
		if ( ! is_array( $columns ) ) {
			return $columns;
		}
		$left     = self::pinned();
		$sections = array(
			'' => array(
				'label' => '',
				'items' => array( 'modules' => array( 'label' => __( 'Modules', 'hexaaddons' ), 'url' => Screen::url(), 'cap' => Screen::CAP, 'left' => true, 'words' => __( 'switch on, switch off, add-ons', 'hexaaddons' ) ) ),
			),
		);
		$done     = array();
		foreach ( Catalog::groups() as $group => $data ) {
			$items = array();
			foreach ( $data['modules'] as $slug => $module ) {
				if ( isset( $done[ $slug ] ) || ! Modules::enabled( $slug ) ) {
					continue;
				}
				$item  = self::item( $slug );
				$place = reset( $item['places'] );
				if ( ! $place ) { // Nothing to set: it is only found by the search, unless somebody wants it on the left.
					$items[ $slug ] = array( 'label' => $module->title(), 'url' => self::help_url( $slug ), 'cap' => Screen::CAP, 'icon' => Catalog::module_svg( $slug ), 'words' => $module->description(), 'found' => true, 'left' => in_array( $slug, $left, true ) );
					continue;
				}
				$words = array();
				foreach ( $item['slugs'] as $one ) {
					$done[ $one ] = true;
					$words[]      = Modules::enabled( $one ) ? Modules::get( $one )->title() . ' ' . Modules::get( $one )->description() : '';
				}
				$items[ $slug ] = array(
					'label' => $item['label'],
					'url'   => $place['url'],
					'cap'   => 'read', // places() has checked the rights to every screen.
					'icon'  => Catalog::module_svg( $slug ),
					'badge' => array_sum( array_column( $item['places'], 'new' ) ),
					'words' => implode( ' ', array_merge( $words, array_column( $item['places'], 'label' ) ) ),
					'left'  => array() !== array_intersect( $item['slugs'], $left ),
				);
			}
			if ( $items ) {
				$sections[ $group ] = array( 'label' => $data['label'], 'items' => $items );
			}
		}
		$columns['hexaaddons']['label']    = 'HexaAddOns';
		$columns['hexaaddons']['sections'] = $sections + (array) ( $columns['hexaaddons']['sections'] ?? array() );
		return $columns;
	}

	/**
	 * Item of the left menu for a screen of a module: all tabs belong to one item.
	 *
	 * @param mixed $url  Address so far.
	 * @param mixed $here Open screen.
	 * @return mixed
	 */
	public static function current( $url, $here = '' ) {
		$owner = self::owner( self::here() );
		$item  = '' !== $owner ? self::item( $owner ) : array( 'places' => array() );
		$place = reset( $item['places'] );
		return $place ? $place['url'] : $url;
	}

	/**
	 * @param mixed $foot Links at the bottom of the menu.
	 * @return mixed
	 */
	public static function foot( $foot ) {
		if ( is_array( $foot ) && current_user_can( Screen::CAP ) ) {
			/* translators: 1: modules switched on, 2: all modules */
			array_unshift( $foot, array( __( 'Modules', 'hexaaddons' ), Screen::url(), sprintf( __( '%1$d of %2$d switched on', 'hexaaddons' ), count( Modules::enabled_modules() ), count( Modules::all() ) ) ) );
		}
		return $foot;
	}

	// ---- What is this for ----

	/**
	 * @param mixed $text   Description so far.
	 * @param mixed $widget HexaBuilder widget.
	 */
	public static function widget_help( $text, $widget ): string {
		$module = $widget instanceof \HexaBuilder\Widgets\Widget_Base ? Modules::by_pack( $widget->pack() ) : null;
		return $module ? ( Catalog::widget_text( $widget->id() ) ?: $module->description() ) : (string) $text;
	}

	/** Page of a module: what it is for, its settings, where it is, widgets with examples. */
	public static function help( Module $module ): void {
		$slug    = $module->slug();
		$options = array();
		foreach ( $module->options() as $field ) {
			if ( 'heading' !== $field['type'] && '' !== (string) ( $field['label'] ?? '' ) ) {
				$options[] = (string) $field['label'];
			}
		}
		$links = array();
		foreach ( self::places( $slug, false ) as $place ) {
			$links[ $place['url'] ] = $place['label'];
		}
		$examples = array();
		foreach ( Modules::enabled( $slug ) ? $module->widgets() : array() as $widget ) {
			$examples[ $widget->id() ] = $widget->title();
		}
		$note = $module->widgets() ? __( 'Everything is set in its widgets, in the editor.', 'hexaaddons' ) : __( 'It works as soon as it is switched on.', 'hexaaddons' );
		\HexaBuilder\Admin\Help_Page::show(
			array(
				'title'      => $module->title(),
				'icon'       => Catalog::module_svg( $slug ),
				'pro'        => 'pro' === $module->tier(),
				'text'       => trim( $module->description() . ' ' . $module->options_help() ),
				'options'    => array_values( array_unique( $options ) ),
				'note'       => $note,
				'similar'    => Modules::enabled( $slug ) ? '' : trim( $module->problem() . ' ' . __( 'This module is switched off. Switch it on under Modules.', 'hexaaddons' ) ),
				'similar_label' => Modules::enabled( $slug ) ? '' : __( 'Switched off', 'hexaaddons' ),
				'back'       => Screen::url(),
				'back_label' => __( 'All modules', 'hexaaddons' ),
				'url'        => self::help_url( $slug ),
				'links'      => $links,
				'examples'   => $examples,
			)
		);
	}
}
