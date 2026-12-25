<?php
namespace HexaAddOns\Modules\Smtp;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;
use HexaAddOns\Admin\Screen;

/** Settings screen: warnings, the test message and the log. */
final class Panel {

	public static function init(): void {
		add_action( 'hexa_addons_options_top', array( self::class, 'top' ) );
		add_action( 'hexa_addons_options_bottom', array( self::class, 'bottom' ) );
		add_action( 'admin_post_hexa_addons_smtp_test', array( self::class, 'test' ) );
		add_action( 'admin_post_hexa_addons_smtp_clear', array( self::class, 'clear' ) );
	}

	private static function result_key(): string {
		return 'hxa_smtp_test_' . get_current_user_id();
	}

	/** Another plugin that sends the mail: two of them would fight over the settings. */
	private static function rival(): string {
		$known = array( 'WPMS_PLUGIN_VER' => 'WP Mail SMTP', 'FLUENTMAIL' => 'FluentSMTP', 'POST_SMTP_VER' => 'Post SMTP', 'EASY_WP_SMTP_PLUGIN_VERSION' => 'Easy WP SMTP' );
		foreach ( $known as $constant => $name ) {
			if ( defined( $constant ) ) {
				return $name;
			}
		}
		return '';
	}

	public static function top( $slug ): void {
		if ( 'smtp' !== $slug ) {
			return;
		}
		$o     = Options::raw( 'smtp' );
		$rival = self::rival();
		if ( '' !== $rival ) {
			/* translators: %s: plugin name */
			self::note( 'warning', sprintf( __( 'The %s plugin also sends the e-mails of this site. Use only one of them.', 'hexaaddons' ), $rival ) );
		}
		if ( ! empty( $o['enabled'] ) && '' === (string) $o['host'] ) {
			self::note( 'warning', __( 'Enter the server: until then WordPress sends messages in the usual way.', 'hexaaddons' ) );
		}
		if ( ! empty( $o['enabled'] ) && '' !== (string) $o['user'] && '' === Mailer::password() ) {
			self::note( 'warning', __( 'The password is missing.', 'hexaaddons' ) );
		}
		$result = get_transient( self::result_key() );
		if ( is_array( $result ) ) {
			delete_transient( self::result_key() );
			self::note( $result['ok'] ? 'success' : 'error', (string) $result['text'] );
		}
		?>
		<h2><?php esc_html_e( 'Test message', 'hexaaddons' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="hexa_addons_smtp_test">
			<?php wp_nonce_field( 'hexa_addons_smtp_test' ); ?>
			<label for="hxa-smtp-to"><?php esc_html_e( 'Send to', 'hexaaddons' ); ?></label>
			<input type="email" class="regular-text" id="hxa-smtp-to" name="to" required value="<?php echo esc_attr( (string) wp_get_current_user()->user_email ); ?>">
			<button class="button"><?php esc_html_e( 'Send a test message', 'hexaaddons' ); ?></button>
			<p class="description"><?php esc_html_e( 'Uses the saved settings.', 'hexaaddons' ); ?></p>
		</form>
		<?php
	}

	private static function note( string $type, string $text ): void {
		echo '<div class="notice notice-' . esc_attr( $type ) . ' inline"><p>' . esc_html( $text ) . '</p></div>';
	}

	private static function check( string $action ): void {
		if ( ! current_user_can( Screen::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		check_admin_referer( $action );
	}

	public static function test(): void {
		self::check( 'hexa_addons_smtp_test' );
		$to = sanitize_email( wp_unslash( $_POST['to'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		set_transient( self::result_key(), self::send_test( $to ), 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( Screen::url( array( 'module' => 'smtp' ) ) );
		exit;
	}

	/** @return array{ok:bool,text:string} */
	public static function send_test( string $to ): array {
		if ( ! is_email( $to ) ) {
			return array( 'ok' => false, 'text' => __( 'Enter a valid e-mail address.', 'hexaaddons' ) );
		}
		$error = '';
		$catch = static function ( $e ) use ( &$error ): void {
			$error = $e instanceof \WP_Error ? $e->get_error_message() : '';
		};
		add_action( 'wp_mail_failed', $catch );
		$site = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: site name */
		$ok = wp_mail( $to, sprintf( __( 'Test message from %s', 'hexaaddons' ), $site ), __( 'If you are reading this, your site can send e-mails.', 'hexaaddons' ) . "\n\n" . home_url( '/' ) );
		remove_action( 'wp_mail_failed', $catch );
		if ( $ok ) {
			/* translators: %s: e-mail address */
			return array( 'ok' => true, 'text' => sprintf( __( 'The message to %s was handed over. Check the mailbox, also the spam folder.', 'hexaaddons' ), $to ) );
		}
		$error = wp_strip_all_tags( $error );
		/* translators: %s: error message */
		return array( 'ok' => false, 'text' => sprintf( __( 'The message was not sent. %s', 'hexaaddons' ), $error ) . ' ' . self::hint( $error ) );
	}

	/** What to check, in plain words. */
	private static function hint( string $error ): string {
		if ( false !== stripos( $error, 'authenticate' ) ) {
			return __( 'Check the user name and the password.', 'hexaaddons' );
		}
		if ( false !== stripos( $error, 'connect' ) ) {
			return __( 'Check the server, the port and the encryption. Some hostings block outgoing connections to other mail servers.', 'hexaaddons' );
		}
		return '';
	}

	public static function clear(): void {
		self::check( 'hexa_addons_smtp_clear' );
		Log::clear();
		wp_safe_redirect( Screen::url( array( 'module' => 'smtp' ) ) );
		exit;
	}

	public static function bottom( $slug ): void {
		if ( 'smtp' !== $slug || empty( Options::stored( 'smtp' )['log'] ) ) {
			return;
		}
		$rows = Log::all();
		echo '<h2>' . esc_html__( 'Last messages', 'hexaaddons' ) . '</h2>';
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No messages yet.', 'hexaaddons' ) . '</p>';
			return;
		}
		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		?>
		<table class="widefat striped" style="max-width:980px">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Date', 'hexaaddons' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Recipient', 'hexaaddons' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Subject', 'hexaaddons' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Result', 'hexaaddons' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( (string) wp_date( $format, (int) $row['time'] ) ); ?></td>
					<td><?php echo esc_html( $row['to'] ); ?></td>
					<td><?php echo esc_html( $row['subject'] ); ?></td>
					<td><?php echo '' === $row['error'] ? esc_html__( 'Sent', 'hexaaddons' ) : '<strong style="color:#b32d2e">' . esc_html__( 'Failed', 'hexaaddons' ) . '</strong><br>' . esc_html( $row['error'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="hexa_addons_smtp_clear">
			<?php wp_nonce_field( 'hexa_addons_smtp_clear' ); ?>
			<p><button class="button"><?php esc_html_e( 'Clear the log', 'hexaaddons' ); ?></button></p>
		</form>
		<?php
	}
}
