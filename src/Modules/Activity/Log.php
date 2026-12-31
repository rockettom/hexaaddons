<?php
namespace HexaAddOns\Modules\Activity;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Site;
use HexaAddOns\Visitor;

/** The table of the log and the events written to it. */
final class Log {

	public const DB     = 'hexa_addons_activity_db';
	public const CRON   = 'hexa_addons_activity_purge';
	private const WATCH = array( 'siteurl', 'home', 'blogname', 'admin_email', 'users_can_register', 'default_role', 'permalink_structure', 'blog_public', 'WPLANG' );

	/** @var array<string,mixed> */
	private static array $set = array();

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'hexa_activity';
	}

	/** @param array<string,mixed> $set Settings. */
	public static function init( array $set ): void {
		self::$set = $set;
		add_action( 'init', array( self::class, 'ready' ) );
		add_action( self::CRON, array( self::class, 'purge' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'eraser' ) );
		if ( ! empty( $set['content'] ) ) {
			add_action( 'transition_post_status', array( self::class, 'status' ), 10, 3 );
			add_action( 'post_updated', array( self::class, 'updated' ), 10, 3 );
			add_action( 'before_delete_post', array( self::class, 'deleted' ), 10, 2 );
		}
		if ( ! empty( $set['users'] ) ) {
			add_action( 'user_register', array( self::class, 'user_new' ) );
			add_action( 'delete_user', array( self::class, 'user_gone' ) );
			add_action( 'set_user_role', array( self::class, 'user_role' ), 10, 3 );
		}
		if ( ! empty( $set['login'] ) ) {
			add_action( 'wp_login', array( self::class, 'login' ), 10, 2 );
			add_action( 'wp_login_failed', array( self::class, 'failed' ) );
		}
		if ( ! empty( $set['plugins'] ) ) {
			add_action( 'activated_plugin', array( self::class, 'plugin_on' ) );
			add_action( 'deactivated_plugin', array( self::class, 'plugin_off' ) );
			add_action( 'deleted_plugin', array( self::class, 'plugin_gone' ) );
			add_action( 'upgrader_process_complete', array( self::class, 'upgraded' ), 10, 2 );
			add_action( 'switch_theme', array( self::class, 'theme' ) );
		}
		if ( ! empty( $set['settings'] ) ) {
			add_action( 'updated_option', array( self::class, 'option' ), 10, 3 );
		}
		if ( ! empty( $set['shop'] ) ) {
			add_action( 'woocommerce_order_status_changed', array( self::class, 'order' ), 10, 3 );
		}
	}

	/** Makes the table when it is missing and plans the clearing. */
	public static function ready(): void {
		if ( '1' !== (string) get_option( self::DB ) ) {
			global $wpdb;
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta(
				'CREATE TABLE ' . self::table() . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				at datetime NOT NULL,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				ip varchar(45) NOT NULL DEFAULT '',
				kind varchar(16) NOT NULL DEFAULT '',
				action varchar(32) NOT NULL DEFAULT '',
				object varchar(40) NOT NULL DEFAULT '',
				object_id bigint(20) unsigned NOT NULL DEFAULT 0,
				title varchar(190) NOT NULL DEFAULT '',
				detail text NOT NULL,
				PRIMARY KEY  (id),
				KEY at (at),
				KEY kind (kind),
				KEY user_id (user_id)
			) " . $wpdb->get_charset_collate() . ';'
			);
			update_option( self::DB, '1', false );
		}
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	public static function drop(): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- on uninstall; the name has the prefix of this site.
		delete_option( self::DB );
		wp_clear_scheduled_hook( self::CRON );
	}

	public static function purge(): void {
		global $wpdb;
		$days = max( 7, min( 730, (int) ( self::$set['keep'] ?? 90 ) ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- the name has the prefix of this site.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE at < %s', self::table(), gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
	}

	private static function address(): string {
		$how = (string) ( self::$set['ip'] ?? 'short' );
		if ( 'none' === $how || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return '';
		}
		$ip = Visitor::ip();
		if ( 'short' === $how && false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$ip = (string) preg_replace( '/\.\d+$/', '.0', $ip );
		}
		return substr( $ip, 0, 45 );
	}

	/**
	 * Writes one entry.
	 *
	 * @param string $kind   content, user, login, plugin, setting or shop.
	 * @param string $action What happened.
	 */
	public static function add( string $kind, string $action, string $title, string $object = '', int $object_id = 0, string $detail = '', ?int $user = null ): void {
		global $wpdb;
		if ( '1' !== (string) get_option( self::DB ) ) {
			return;
		}
		$user = $user ?? get_current_user_id();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the log is its own table.
		$wpdb->insert(
			self::table(),
			array(
				'at'        => gmdate( 'Y-m-d H:i:s' ),
				'user_id'   => max( 0, $user ),
				'ip'        => self::address(),
				'kind'      => substr( $kind, 0, 16 ),
				'action'    => substr( $action, 0, 32 ),
				'object'    => substr( $object, 0, 40 ),
				'object_id' => max( 0, $object_id ),
				'title'     => mb_substr( wp_strip_all_tags( $title ), 0, 190 ),
				'detail'    => mb_substr( wp_strip_all_tags( $detail ), 0, 1000 ),
			)
		);
		if ( ! empty( self::$set['alert'] ) && self::serious( $kind, $action, $detail ) ) {
			self::alert( $kind, $action, $title, $detail );
		}
	}

	private static function serious( string $kind, string $action, string $detail ): bool {
		return ( 'user' === $kind && in_array( $action, array( 'created', 'role' ), true ) && str_contains( $detail, 'administrator' ) )
			|| ( 'plugin' === $kind && in_array( $action, array( 'installed', 'activated' ), true ) );
	}

	private static function alert( string $kind, string $action, string $title, string $detail ): void {
		$who = wp_get_current_user();
		/* translators: %s: name of the site */
		$subject = sprintf( __( '[%s] Important change on the site', 'hexaaddons' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$body    = sprintf(
			/* translators: 1: person, 2: what happened, 3: what it was done to, 4: details */
			__( "%1\$s: %2\$s\n%3\$s\n%4\$s", 'hexaaddons' ),
			$who->ID ? $who->user_login : __( 'The system', 'hexaaddons' ),
			$kind . ' ' . $action,
			$title,
			$detail
		);
		wp_mail( Site::notify(), $subject, $body );
	}

	private static function post_ok( \WP_Post $post ): bool {
		return ! in_array( $post->post_type, array( 'revision', 'nav_menu_item', 'customize_changeset', 'oembed_cache', 'wp_global_styles', 'attachment', 'scheduled-action', 'shop_order_placehold' ), true ) && ! str_starts_with( $post->post_type, 'hexa_form' );
	}

	/** @param string $new @param string $old @param \WP_Post $post */
	public static function status( $new, $old, $post ): void {
		if ( ! $post instanceof \WP_Post || $new === $old || ! self::post_ok( $post ) || in_array( $new, array( 'auto-draft', 'inherit' ), true ) || ( 'auto-draft' === $old && 'draft' === $new ) ) {
			return;
		}
		$action = 'publish' === $new ? 'published' : ( 'trash' === $new ? 'trashed' : ( 'trash' === $old ? 'restored' : ( 'publish' === $old ? 'unpublished' : ( 'future' === $new ? 'scheduled' : 'saved' ) ) ) );
		self::add( 'content', $action, $post->post_title, $post->post_type, (int) $post->ID, $old . ' > ' . $new );
	}

	/** @param int $id @param \WP_Post $after @param \WP_Post $before */
	public static function updated( $id, $after, $before ): void {
		if ( ! $after instanceof \WP_Post || ! $before instanceof \WP_Post || ! self::post_ok( $after ) || $after->post_status !== $before->post_status || 'auto-draft' === $after->post_status ) {
			return;
		}
		if ( $after->post_content === $before->post_content && $after->post_title === $before->post_title ) {
			return;
		}
		$key = 'hxa_act_' . (int) $id . '_' . get_current_user_id();
		if ( false !== get_transient( $key ) ) {
			return; // One entry for a series of saves.
		}
		set_transient( $key, 1, MINUTE_IN_SECONDS );
		self::add( 'content', 'updated', $after->post_title, $after->post_type, (int) $id );
	}

	/** @param int $id @param \WP_Post $post */
	public static function deleted( $id, $post = null ): void {
		$post = $post instanceof \WP_Post ? $post : get_post( (int) $id );
		if ( $post instanceof \WP_Post && self::post_ok( $post ) && 'auto-draft' !== $post->post_status ) {
			self::add( 'content', 'deleted', $post->post_title, $post->post_type, (int) $id );
		}
	}

	public static function user_new( $id ): void {
		$u = get_userdata( (int) $id );
		if ( $u ) {
			self::add( 'user', 'created', $u->user_login, 'user', (int) $id, implode( ', ', $u->roles ) );
		}
	}

	public static function user_gone( $id ): void {
		$u = get_userdata( (int) $id );
		if ( $u ) {
			self::add( 'user', 'deleted', $u->user_login, 'user', (int) $id );
		}
	}

	/** @param int $id @param string $role @param string[] $old */
	public static function user_role( $id, $role, $old ): void {
		$old = (array) $old;
		$u   = get_userdata( (int) $id );
		if ( ! $u || ! $old || array( $role ) === $old ) { // A new account has its role written with "created".
			return;
		}
		self::add( 'user', 'role', $u->user_login, 'user', (int) $id, implode( ', ', $old ) . ' > ' . $role );
	}

	public static function login( $login, $user ): void {
		self::add( 'login', 'login', (string) $login, 'user', $user instanceof \WP_User ? (int) $user->ID : 0, '', $user instanceof \WP_User ? (int) $user->ID : 0 );
	}

	public static function failed( $login ): void {
		$key = 'hxa_act_fail_' . md5( Visitor::ip() );
		if ( false !== get_transient( $key ) ) {
			return;
		}
		set_transient( $key, 1, MINUTE_IN_SECONDS );
		self::add( 'login', 'failed', mb_substr( (string) $login, 0, 60 ), 'user', 0, '', 0 );
	}

	private static function plugin_name( string $file ): string {
		$path = WP_PLUGIN_DIR . '/' . $file;
		if ( is_readable( $path ) ) {
			$data = get_file_data( $path, array( 'Name' => 'Plugin Name' ) );
			if ( '' !== (string) $data['Name'] ) {
				return (string) $data['Name'];
			}
		}
		return $file;
	}

	public static function plugin_on( $file ): void {
		self::add( 'plugin', 'activated', self::plugin_name( (string) $file ), 'plugin', 0, (string) $file );
	}

	public static function plugin_off( $file ): void {
		self::add( 'plugin', 'deactivated', self::plugin_name( (string) $file ), 'plugin', 0, (string) $file );
	}

	public static function plugin_gone( $file ): void {
		self::add( 'plugin', 'deleted', (string) $file, 'plugin' );
	}

	/** @param mixed $upgrader @param array<string,mixed> $extra */
	public static function upgraded( $upgrader, $extra ): void {
		$type   = (string) ( $extra['type'] ?? '' );
		$action = (string) ( $extra['action'] ?? '' );
		if ( ! in_array( $type, array( 'plugin', 'theme', 'core' ), true ) || ! in_array( $action, array( 'install', 'update' ), true ) ) {
			return;
		}
		$what = 'core' === $type ? array( get_bloginfo( 'version' ) ) : (array) ( $extra[ $type . 's' ] ?? array() );
		if ( ! $what && 'install' === $action && is_object( $upgrader ) && method_exists( $upgrader, 'plugin_info' ) && 'plugin' === $type ) {
			$what = array( (string) $upgrader->plugin_info() );
		}
		foreach ( $what ? $what : array( '' ) as $one ) {
			self::add( $type, 'install' === $action ? 'installed' : 'updated', 'plugin' === $type ? self::plugin_name( (string) $one ) : (string) $one, $type );
		}
	}

	public static function theme( $name ): void {
		self::add( 'plugin', 'theme', (string) $name, 'theme' );
	}

	/** @param mixed $old @param mixed $new */
	public static function option( $name, $old, $new ): void {
		$name = (string) $name;
		if ( in_array( $name, self::WATCH, true ) ) {
			$say = static fn( $v ): string => is_scalar( $v ) ? mb_substr( (string) $v, 0, 120 ) : '';
			self::add( 'setting', 'changed', $name, 'option', 0, $say( $old ) . ' > ' . $say( $new ) );
		} elseif ( str_starts_with( $name, 'hexa_addons_' ) && ! str_contains( $name, '_db' ) ) {
			$slug = substr( $name, 12 );
			if ( \HexaAddOns\Modules::get( $slug ) && $old !== $new ) {
				self::add( 'setting', 'saved', \HexaAddOns\Modules::get( $slug )->title(), 'module' ); // The values may hold keys: they are never written down.
			}
		}
	}

	public static function order( $id, $from, $to ): void {
		/* translators: %d: number of the order */
		self::add( 'shop', 'order', sprintf( __( 'Order %d', 'hexaaddons' ), (int) $id ), 'order', (int) $id, $from . ' > ' . $to );
	}

	// ---- Personal data of WordPress ----

	/** @param array<string,mixed> $list */
	public static function exporter( $list ): array {
		$list = (array) $list;
		$list['hexa-activity'] = array( 'exporter_friendly_name' => __( 'Activity log', 'hexaaddons' ), 'callback' => array( self::class, 'export' ) );
		return $list;
	}

	/** @return array{data:array<int,array<string,mixed>>,done:bool} */
	public static function export( string $email ): array {
		global $wpdb;
		$user = get_user_by( 'email', $email );
		$data = array();
		if ( $user ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- the name has the prefix of this site.
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE user_id = %d ORDER BY id DESC LIMIT 500', self::table(), $user->ID ), ARRAY_A ) as $r ) {
				$data[] = array(
					'group_id'    => 'hexa-activity',
					'group_label' => __( 'Activity log', 'hexaaddons' ),
					'item_id'     => 'hexa-activity-' . $r['id'],
					'data'        => array(
						array( 'name' => __( 'Time (UTC)', 'hexaaddons' ), 'value' => $r['at'] ),
						array( 'name' => __( 'What', 'hexaaddons' ), 'value' => $r['kind'] . ' ' . $r['action'] ),
						array( 'name' => __( 'Name', 'hexaaddons' ), 'value' => $r['title'] ),
						array( 'name' => __( 'Internet address', 'hexaaddons' ), 'value' => $r['ip'] ),
					),
				);
			}
		}
		return array( 'data' => $data, 'done' => true );
	}

	/** @param array<string,mixed> $list */
	public static function eraser( $list ): array {
		$list = (array) $list;
		$list['hexa-activity'] = array( 'eraser_friendly_name' => __( 'Activity log', 'hexaaddons' ), 'callback' => array( self::class, 'erase' ) );
		return $list;
	}

	/** @return array{items_removed:bool,items_retained:bool,messages:array<int,string>,done:bool} */
	public static function erase( string $email ): array {
		global $wpdb;
		$user = get_user_by( 'email', $email );
		$n    = 0;
		if ( $user ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the log is its own table.
			$n = (int) $wpdb->update( self::table(), array( 'user_id' => 0, 'ip' => '' ), array( 'user_id' => (int) $user->ID ) );
		}
		return array( 'items_removed' => $n > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
	}
}
