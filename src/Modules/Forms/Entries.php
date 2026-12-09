<?php
namespace HexaAddOns\Modules\Forms;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Bridge;

/**
 * Saved messages: a private post type listed under HexaBuilder > Form messages, CSV export,
 * automatic deletion after a set time, personal data export and erasure (Tools > Privacy).
 */
final class Entries {

	public const TYPE   = 'hexa_form_entry';
	public const CRON   = 'hexa_addons_forms_cleanup';
	public const KEEP   = 180; // days, filter hexa_addons_forms_retention_days (0 = keep)
	private const CAP   = 'manage_options';

	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_action( self::CRON, array( self::class, 'cleanup' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'erasers' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			self::schedule();
		}
		if ( is_admin() ) {
			add_action( 'admin_menu', array( self::class, 'menu' ), 21 );
			add_filter( 'parent_file', array( self::class, 'parent_file' ) );
			add_filter( 'manage_' . self::TYPE . '_posts_columns', array( self::class, 'columns' ) );
			add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
			add_action( 'add_meta_boxes_' . self::TYPE, array( self::class, 'meta_box' ) );
			add_filter( 'post_row_actions', array( self::class, 'row_actions' ), 10, 2 );
			add_action( 'admin_post_hexa_addons_forms_csv', array( self::class, 'csv' ) );
			add_filter( 'views_edit-' . self::TYPE, array( self::class, 'views' ) );
			add_action( 'admin_init', array( self::class, 'privacy_text' ) );
		}
	}

	public static function register(): void {
		$caps = array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts', 'delete_others_posts', 'read_private_posts', 'delete_private_posts', 'delete_published_posts', 'edit_published_posts', 'edit_private_posts' ), self::CAP );
		$caps['create_posts']  = 'do_not_allow';
		$caps['publish_posts'] = 'do_not_allow';
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Form messages', 'hexaaddons' ),
					'singular_name' => __( 'Form message', 'hexaaddons' ),
					'menu_name'     => __( 'Form messages', 'hexaaddons' ),
					'all_items'     => __( 'Form messages', 'hexaaddons' ),
					'edit_item'     => __( 'Form message', 'hexaaddons' ),
					'search_items'  => __( 'Search messages', 'hexaaddons' ),
					'not_found'     => __( 'No messages yet.', 'hexaaddons' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false, // added below the HexaBuilder items by menu()
				'show_in_rest'    => false,
				'supports'        => array( 'title' ),
				'capabilities'    => $caps,
				'map_meta_cap'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'can_export'      => false,
				'delete_with_user' => false,
			)
		);
	}

	public static function menu(): void {
		add_submenu_page( Bridge::PARENT_MENU, __( 'Form messages', 'hexaaddons' ), __( 'Form messages', 'hexaaddons' ), self::CAP, 'edit.php?post_type=' . self::TYPE );
	}

	/** Keep the HexaBuilder menu open on the messages screens. */
	public static function parent_file( $file ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::TYPE === $screen->post_type ? Bridge::PARENT_MENU : $file;
	}

	/** @param array<int,array{label:string,value:string}> $values */
	public static function add( array $config, array $values, string $email, string $page, bool $mailed ): int {
		$text = '';
		foreach ( $values as $v ) {
			$text .= $v['label'] . ': ' . $v['value'] . "\n";
		}
		$form = '' !== (string) $config['name'] ? (string) $config['name'] : __( 'Contact form', 'hexaaddons' );
		$id   = wp_insert_post(
			array(
				'post_type'    => self::TYPE,
				'post_status'  => 'private',
				'post_title'   => $form . ( '' !== $email ? ' - ' . $email : '' ),
				'post_content' => $text,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, '_hxa_form', $form );
		update_post_meta( $id, '_hxa_fields', $values );
		update_post_meta( $id, '_hxa_email', strtolower( $email ) );
		update_post_meta( $id, '_hxa_page', $page );
		update_post_meta( $id, '_hxa_mailed', $mailed ? 1 : 0 );
		return (int) $id;
	}

	/** @return array<int,array{label:string,value:string}> */
	public static function fields( int $id ): array {
		$f = get_post_meta( $id, '_hxa_fields', true );
		return is_array( $f ) ? $f : array();
	}

	public static function columns( $cols ): array {
		return array(
			'cb'        => $cols['cb'] ?? '',
			'title'     => __( 'Message', 'hexaaddons' ),
			'hxa_form'  => __( 'Form', 'hexaaddons' ),
			'hxa_page'  => __( 'Page', 'hexaaddons' ),
			'hxa_mail'  => __( 'E-mail sent', 'hexaaddons' ),
			'date'      => __( 'Date', 'hexaaddons' ),
		);
	}

	public static function column( $col, $id ): void {
		$id = (int) $id;
		if ( 'hxa_form' === $col ) {
			echo esc_html( (string) get_post_meta( $id, '_hxa_form', true ) );
		} elseif ( 'hxa_page' === $col ) {
			$page = (string) get_post_meta( $id, '_hxa_page', true );
			echo '' !== $page ? '<a href="' . esc_url( $page ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( $page, PHP_URL_PATH ) ?: $page ) . '</a>' : '-';
		} elseif ( 'hxa_mail' === $col ) {
			echo get_post_meta( $id, '_hxa_mailed', true ) ? esc_html__( 'Yes', 'hexaaddons' ) : '<strong style="color:#b32d2e">' . esc_html__( 'No - check the e-mail settings of the site', 'hexaaddons' ) . '</strong>';
		}
	}

	public static function row_actions( $actions, $post ): array {
		if ( $post instanceof \WP_Post && self::TYPE === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'] );
			if ( isset( $actions['edit'] ) ) {
				$actions['edit'] = '<a href="' . esc_url( (string) get_edit_post_link( $post->ID ) ) . '">' . esc_html__( 'Read', 'hexaaddons' ) . '</a>';
			}
		}
		return (array) $actions;
	}

	public static function meta_box(): void {
		remove_meta_box( 'submitdiv', self::TYPE, 'side' );
		add_meta_box( 'hxa-entry', __( 'Message', 'hexaaddons' ), array( self::class, 'render_entry' ), self::TYPE, 'normal', 'high' );
	}

	public static function render_entry( \WP_Post $post ): void {
		echo '<table class="widefat striped"><tbody>';
		foreach ( self::fields( $post->ID ) as $v ) {
			echo '<tr><th style="width:200px">' . esc_html( (string) $v['label'] ) . '</th><td>' . nl2br( esc_html( (string) $v['value'] ) ) . '</td></tr>';
		}
		$page = (string) get_post_meta( $post->ID, '_hxa_page', true );
		echo '<tr><th>' . esc_html__( 'Page', 'hexaaddons' ) . '</th><td>' . ( '' !== $page ? '<a href="' . esc_url( $page ) . '">' . esc_html( $page ) . '</a>' : '-' ) . '</td></tr>';
		echo '<tr><th>' . esc_html__( 'Date', 'hexaaddons' ) . '</th><td>' . esc_html( get_the_date( '', $post ) . ' ' . get_the_time( '', $post ) ) . '</td></tr>';
		echo '</tbody></table>';
		$email = (string) get_post_meta( $post->ID, '_hxa_email', true );
		echo '<p>';
		if ( '' !== $email ) {
			echo '<a class="button button-primary" href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html__( 'Reply by e-mail', 'hexaaddons' ) . '</a> ';
		}
		echo '<a class="button" href="' . esc_url( (string) get_delete_post_link( $post->ID ) ) . '">' . esc_html__( 'Move to Trash', 'hexaaddons' ) . '</a></p>';
	}

	/** Export button and retention note above the list. */
	public static function views( $views ): array {
		$url  = wp_nonce_url( admin_url( 'admin-post.php?action=hexa_addons_forms_csv' ), 'hexa_addons_forms_csv' );
		$days = self::retention_days();
		echo '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Export all to CSV', 'hexaaddons' ) . '</a> ';
		echo '<span class="description">' . esc_html(
			$days > 0
				/* translators: %d: number of days */
				? sprintf( _n( 'Messages are deleted automatically after %d day.', 'Messages are deleted automatically after %d days.', $days, 'hexaaddons' ), $days )
				: __( 'Messages are kept until you delete them.', 'hexaaddons' )
		) . '</span></p>';
		return (array) $views;
	}

	public static function csv(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		check_admin_referer( 'hexa_addons_forms_csv' );
		$ids = get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ) );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename=form-messages-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming the download.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- BOM, so spreadsheets read UTF-8.
		fputcsv( $out, array( __( 'Date', 'hexaaddons' ), __( 'Form', 'hexaaddons' ), __( 'Page', 'hexaaddons' ), __( 'Fields', 'hexaaddons' ) ), ',', '"', '' );
		foreach ( $ids as $id ) {
			$row = array( get_post_time( 'Y-m-d H:i', false, $id ), (string) get_post_meta( $id, '_hxa_form', true ), (string) get_post_meta( $id, '_hxa_page', true ) );
			foreach ( self::fields( (int) $id ) as $v ) {
				$row[] = $v['label'] . ': ' . $v['value'];
			}
			fputcsv( $out, array_map( array( self::class, 'csv_cell' ), $row ), ',', '"', '' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/** Cells that start like a formula are prefixed, so a spreadsheet never runs them. */
	public static function csv_cell( $value ): string {
		$value = (string) $value;
		return 1 === preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value;
	}

	public static function retention_days(): int {
		return max( 0, (int) apply_filters( 'hexa_addons_forms_retention_days', self::KEEP ) );
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::CRON );
	}

	/** Delete messages older than the retention time (a batch per run). */
	public static function cleanup(): int {
		$days = self::retention_days();
		if ( $days <= 0 ) {
			return 0;
		}
		$ids = get_posts(
			array(
				'post_type'   => self::TYPE,
				'post_status' => 'any',
				'numberposts' => 200,
				'fields'      => 'ids',
				'date_query'  => array( array( 'before' => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ), 'column' => 'post_date_gmt' ) ),
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		return count( $ids );
	}

	public static function exporters( $exporters ): array {
		$exporters['hexaaddons-forms'] = array( 'exporter_friendly_name' => __( 'HexaAddOns form messages', 'hexaaddons' ), 'callback' => array( self::class, 'export' ) );
		return (array) $exporters;
	}

	public static function erasers( $erasers ): array {
		$erasers['hexaaddons-forms'] = array( 'eraser_friendly_name' => __( 'HexaAddOns form messages', 'hexaaddons' ), 'callback' => array( self::class, 'erase' ) );
		return (array) $erasers;
	}

	/** @return int[] */
	private static function by_email( string $email, int $page ): array {
		return get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'any', 'numberposts' => 50, 'paged' => max( 1, $page ), 'fields' => 'ids', 'meta_key' => '_hxa_email', 'meta_value' => strtolower( $email ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- privacy request, rare.
	}

	public static function export( $email, $page = 1 ): array {
		$ids  = self::by_email( (string) $email, (int) $page );
		$data = array();
		foreach ( $ids as $id ) {
			$items = array( array( 'name' => __( 'Date', 'hexaaddons' ), 'value' => get_post_time( 'Y-m-d H:i', false, $id ) ) );
			foreach ( self::fields( (int) $id ) as $v ) {
				$items[] = array( 'name' => $v['label'], 'value' => $v['value'] );
			}
			$data[] = array( 'group_id' => 'hexaaddons-forms', 'group_label' => __( 'Form messages', 'hexaaddons' ), 'item_id' => 'hxa-entry-' . $id, 'data' => $items );
		}
		return array( 'data' => $data, 'done' => count( $ids ) < 50 );
	}

	public static function erase( $email, $page = 1 ): array {
		$ids = self::by_email( (string) $email, 1 ); // always page 1: deleted posts leave the result.
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		return array( 'items_removed' => count( $ids ) > 0, 'items_retained' => false, 'messages' => array(), 'done' => count( $ids ) < 50 );
	}

	public static function privacy_text(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				'HexaAddOns',
				'<p>' . esc_html__( 'When you send a message through a contact form on this site, the data you enter is e-mailed to us and may be saved on this site so we can answer you. It is deleted automatically after a set time. IP addresses are not saved.', 'hexaaddons' ) . '</p>'
			);
		}
	}
}
