<?php
namespace HexaAddOns\Modules\Login;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** State of the protection above the settings of the module. */
final class Panel {

	private const ACTION = 'hexa_addons_login_unlock';

	public static function init(): void {
		add_action( 'hexa_addons_options_top', array( self::class, 'top' ) );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'unlock' ) );
		add_action( 'admin_init', array( self::class, 'privacy' ) );
	}

	private static function note( string $kind, string $html ): void {
		echo '<div class="notice notice-' . esc_attr( $kind ) . ' inline"><p>' . wp_kses( $html, array( 'a' => array( 'href' => true ), 'code' => array(), 'strong' => array() ) ) . '</p></div>';
	}

	/** @param mixed $slug */
	public static function top( $slug ): void {
		if ( 'login' !== $slug ) {
			return;
		}
		$wrong = get_transient( Address::NOTE );
		if ( is_string( $wrong ) && '' !== $wrong ) {
			delete_transient( Address::NOTE );
			self::note( 'error', esc_html( $wrong ) );
		}
		if ( Module::off() ) {
			self::note( 'warning', esc_html__( 'The protection is off, because HEXA_ADDONS_LOGIN_OFF is set in wp-config.php. Remove that line to switch it on again.', 'hexaaddons' ) );
			return;
		}
		$set = Module::set();
		if ( ! $set ) {
			self::note( 'info', esc_html__( 'The protection is not working yet. Check the settings and save them to switch it on.', 'hexaaddons' ) );
			return;
		}
		if ( '' !== Address::slug() ) {
			self::note( 'success', esc_html__( 'You log in here (save this address):', 'hexaaddons' ) . ' <a href="' . esc_url( Address::url() ) . '">' . esc_html( Address::url() ) . '</a>' );
		}
		if ( ! empty( $set['limit'] ) && isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && '' === (string) ( Options::stored( 'forms' )['proxy'] ?? '' ) ) {
			self::note( 'warning', esc_html__( 'This site is behind Cloudflare, so all visitors look like one address and one stranger could block everybody. Choose Cloudflare in Forms > Settings > Visitors reach the site.', 'hexaaddons' ) );
		}
		if ( ! empty( $set['two'] ) && ! Codes::on( get_current_user_id() ) ) {
			self::note( 'info', esc_html__( 'Your own account does not use codes from an app yet.', 'hexaaddons' ) . ' <a href="' . esc_url( admin_url( 'profile.php#hxa-two' ) ) . '">' . esc_html__( 'Set it up in your profile', 'hexaaddons' ) . '</a>' );
		}
		$list = Attempts::recent();
		echo '<h2>' . esc_html__( 'Blocked addresses', 'hexaaddons' ) . '</h2>';
		if ( ! $list ) {
			echo '<p>' . esc_html__( 'Nobody was blocked in the last 30 days.', 'hexaaddons' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>' . esc_html__( 'Date', 'hexaaddons' ) . '</th><th>' . esc_html__( 'Address', 'hexaaddons' ) . '</th><th>' . esc_html__( 'User name tried', 'hexaaddons' ) . '</th><th>' . esc_html__( 'Status', 'hexaaddons' ) . '</th></tr></thead><tbody>';
		foreach ( array_slice( $list, 0, 20 ) as $l ) {
			$on = $l['until'] > time();
			/* translators: %s: time */
			echo '<tr><td>' . esc_html( (string) wp_date( 'Y-m-d H:i', $l['time'] ) ) . '</td><td>' . esc_html( $l['ip'] ) . '</td><td>' . esc_html( $l['name'] ) . '</td><td>' . esc_html( $on ? sprintf( __( 'Blocked until %s', 'hexaaddons' ), wp_date( 'Y-m-d H:i', $l['until'] ) ) : __( 'Finished', 'hexaaddons' ) );
			if ( $on ) {
				echo ' <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . '&ip=' . rawurlencode( $l['ip'] ) ), self::ACTION ) ) . '">' . esc_html__( 'Unblock', 'hexaaddons' ) . '</a>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function unlock(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		Attempts::unlock( isset( $_GET['ip'] ) && is_string( $_GET['ip'] ) ? sanitize_text_field( wp_unslash( $_GET['ip'] ) ) : '' );
		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}

	public static function privacy(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) && ! empty( Module::set()['limit'] ) ) {
			wp_add_privacy_policy_content( 'HexaAddOns: ' . __( 'Login protection', 'hexaaddons' ), '<p>' . esc_html__( 'To stop guessing of passwords we count failed attempts to log in. When there are too many, we save the IP address and the user name that was tried for 30 days.', 'hexaaddons' ) . '</p>' );
		}
	}
}
