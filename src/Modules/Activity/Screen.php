<?php
namespace HexaAddOns\Modules\Activity;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Bridge;

/** The screen with the log: filters, pages, export to CSV, clearing. */
final class Screen {

	public const PAGE = 'hexa-addons-activity';
	private const CAP = 'manage_options';
	private const PER = 50;

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 31 );
		add_action( 'admin_post_hexa_addons_activity_csv', array( self::class, 'csv' ) );
		add_action( 'admin_post_hexa_addons_activity_clear', array( self::class, 'clear' ) );
	}

	public static function menu(): void {
		add_submenu_page( Bridge::PARENT_MENU, __( 'Activity log', 'hexaaddons' ), __( 'Activity log', 'hexaaddons' ), self::CAP, self::PAGE, array( self::class, 'show' ) );
	}

	/** @return string[] Kinds of entries and their names. */
	private static function kinds(): array {
		return array(
			'content' => __( 'Pages and posts', 'hexaaddons' ),
			'user'    => __( 'People', 'hexaaddons' ),
			'login'   => __( 'Logging in', 'hexaaddons' ),
			'plugin'  => __( 'Plugins and themes', 'hexaaddons' ),
			'theme'   => __( 'Themes', 'hexaaddons' ),
			'core'    => __( 'WordPress', 'hexaaddons' ),
			'setting' => __( 'Settings', 'hexaaddons' ),
			'shop'    => __( 'Shop', 'hexaaddons' ),
		);
	}

	/** @return array{0:string,1:array<int,mixed>} Condition of the query and its values, from the address. */
	private static function filter(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only filters what is shown.
		$kind = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( (string) $_GET['kind'] ) ) : '';
		$text = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
		$user = isset( $_GET['who'] ) ? absint( $_GET['who'] ) : 0;
		// phpcs:enable
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( isset( self::kinds()[ $kind ] ) ) {
			$where[] = 'kind = %s';
			$args[]  = $kind;
		}
		if ( $user ) {
			$where[] = 'user_id = %d';
			$args[]  = $user;
		}
		if ( '' !== $text ) {
			$like    = '%' . $wpdb->esc_like( $text ) . '%';
			$where[] = '( title LIKE %s OR detail LIKE %s OR action LIKE %s )';
			array_push( $args, $like, $like, $like );
		}
		return array( implode( ' AND ', $where ), $args );
	}

	/** @return array<int,array<string,mixed>> */
	private static function rows( int $limit, int $offset ): array {
		global $wpdb;
		[ $where, $args ] = self::filter();
		$args[]           = $limit;
		$args[]           = $offset;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the name has the prefix of this site; $where holds only placeholders.
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE ' . $where . ' ORDER BY id DESC LIMIT %d OFFSET %d', array_merge( array( Log::table() ), $args ) ), ARRAY_A );
	}

	private static function total(): int {
		global $wpdb;
		[ $where, $args ] = self::filter();
		$sql              = 'SELECT COUNT(*) FROM %i WHERE ' . $where;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- see rows().
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, array_merge( array( Log::table() ), $args ) ) );
	}

	private static function person( int $id ): string {
		if ( ! $id ) {
			return '';
		}
		$u = get_userdata( $id );
		return $u ? $u->user_login : '#' . $id;
	}

	public static function show(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the number of the page.
		$page  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
		$total = self::total();
		$rows  = self::rows( self::PER, ( $page - 1 ) * self::PER );
		$kind  = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( (string) $_GET['kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$text  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="wrap"><h1>' . esc_html__( 'Activity log', 'hexaaddons' ) . '</h1>';
		echo '<form method="get" style="margin:12px 0"><input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '"><select name="kind"><option value="">' . esc_html__( 'All kinds', 'hexaaddons' ) . '</option>';
		foreach ( self::kinds() as $k => $name ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $kind, $k, false ) . '>' . esc_html( $name ) . '</option>';
		}
		echo '</select> <input type="search" name="s" value="' . esc_attr( $text ) . '" placeholder="' . esc_attr__( 'Search', 'hexaaddons' ) . '"> <button class="button">' . esc_html__( 'Filter', 'hexaaddons' ) . '</button> ';
		$csv = wp_nonce_url( add_query_arg( array_merge( $_GET, array( 'action' => 'hexa_addons_activity_csv' ) ), admin_url( 'admin-post.php' ) ), 'hexa_addons_activity_csv' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<a class="button" href="' . esc_url( $csv ) . '">' . esc_html__( 'Export to CSV', 'hexaaddons' ) . '</a></form>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Time', 'hexaaddons' ) . '</th><th>' . esc_html__( 'Person', 'hexaaddons' ) . '</th><th>' . esc_html__( 'What', 'hexaaddons' ) . '</th><th>' . esc_html__( 'Name', 'hexaaddons' ) . '</th><th>' . esc_html__( 'Details', 'hexaaddons' ) . '</th><th>' . esc_html__( 'Address', 'hexaaddons' ) . '</th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="6">' . esc_html__( 'Nothing written down yet.', 'hexaaddons' ) . '</td></tr>';
		}
		foreach ( $rows as $r ) {
			$when = (string) get_date_from_gmt( (string) $r['at'], (string) get_option( 'date_format' ) . ' ' . (string) get_option( 'time_format' ) );
			echo '<tr><td>' . esc_html( $when ) . '</td><td>' . esc_html( self::person( (int) $r['user_id'] ) ) . '</td><td>' . esc_html( ( self::kinds()[ $r['kind'] ] ?? $r['kind'] ) . ': ' . $r['action'] ) . '</td><td>' . esc_html( (string) $r['title'] ) . '</td><td>' . esc_html( (string) $r['detail'] ) . '</td><td>' . esc_html( (string) $r['ip'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
		$pages = (int) ceil( $total / self::PER );
		if ( $pages > 1 ) {
			echo '<p class="tablenav-pages">' . wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $page, 'total' => $pages ) ) ) . '</p>';
		}
		/* translators: %s: number of entries */
		echo '<p>' . esc_html( sprintf( _n( '%s entry', '%s entries', $total, 'hexaaddons' ), number_format_i18n( $total ) ) ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(this.dataset.ask)" data-ask="' . esc_attr__( 'Delete the whole log?', 'hexaaddons' ) . '"><input type="hidden" name="action" value="hexa_addons_activity_clear">';
		wp_nonce_field( 'hexa_addons_activity_clear' );
		echo '<button class="button">' . esc_html__( 'Clear the log', 'hexaaddons' ) . '</button></form></div>';
	}

	public static function csv(): void {
		check_admin_referer( 'hexa_addons_activity_csv' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="activity-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- the answer itself.
		fputcsv( $out, array( 'time_utc', 'person', 'kind', 'action', 'title', 'detail', 'address' ), ',', '"', '\\' );
		foreach ( self::rows( 5000, 0 ) as $r ) {
			// A cell that starts with = + - or @ could be run as a formula by a spreadsheet.
			$safe = static fn( string $v ): string => 1 === preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v;
			fputcsv( $out, array( $r['at'], $safe( self::person( (int) $r['user_id'] ) ), $r['kind'], $r['action'], $safe( (string) $r['title'] ), $safe( (string) $r['detail'] ), $r['ip'] ), ',', '"', '\\' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- see above.
		exit;
	}

	public static function clear(): void {
		check_admin_referer( 'hexa_addons_activity_clear' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', Log::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- the name has the prefix of this site.
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}
}
