<?php
namespace HexaAddOns\Admin;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Bridge;
use HexaAddOns\License;
use HexaAddOns\Module;
use HexaAddOns\Modules;

/**
 * HexaBuilder > HexaAddOns: the list of modules with on/off switches.
 */
final class Screen {

	public const PAGE = 'hexa-addons';
	public const CAP  = 'manage_options';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 20 );
		add_action( 'admin_post_hexa_addons_modules', array( self::class, 'save' ) );
		add_action( 'admin_post_hexa_addons_options', array( self::class, 'save_options' ) );
	}

	public static function menu(): void {
		add_submenu_page( Bridge::PARENT_MENU, __( 'HexaAddOns', 'hexaaddons' ), __( 'HexaAddOns', 'hexaaddons' ), self::CAP, self::PAGE, array( self::class, 'render' ) );
	}

	public static function url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	public static function save(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		check_admin_referer( 'hexa_addons_modules' );
		$raw    = isset( $_POST['modules'] ) && is_array( $_POST['modules'] ) ? wp_unslash( $_POST['modules'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- keys checked against known modules, values cast to bool.
		$states = array();
		foreach ( array_keys( Modules::all() ) as $slug ) {
			$states[ $slug ] = ! empty( $raw[ $slug ] );
		}
		Modules::save( $states );
		wp_safe_redirect( self::url( array( 'hexa_saved' => 1 ) ) );
		exit;
	}

	/** PRO modules can be set up only with an active licence; what is already set keeps working. */
	private static function can_edit( Module $module ): bool {
		return 'free' === $module->tier() || License::active();
	}

	public static function save_options(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		$slug = sanitize_key( wp_unslash( $_POST['module'] ?? '' ) );
		check_admin_referer( 'hexa_addons_options_' . $slug );
		$module = Modules::get( $slug );
		if ( null === $module || ! $module->options() ) {
			wp_die( esc_html__( 'Unknown module.', 'hexaaddons' ), 404 );
		}
		if ( ! self::can_edit( $module ) ) {
			wp_die( esc_html__( 'An active HexaAddOns licence is needed to change these settings.', 'hexaaddons' ), 403 );
		}
		$input = isset( $_POST['hxa'] ) && is_array( $_POST['hxa'] ) ? wp_unslash( $_POST['hxa'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field in Options::sanitize().
		Options::save( $module, $input );
		wp_safe_redirect( self::url( array( 'module' => $slug, 'hexa_saved' => 1 ) ) );
		exit;
	}

	private static function render_options( Module $module ): void {
		$locked = ! self::can_edit( $module );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( $module->title() ); ?></h1>
			<p><a href="<?php echo esc_url( self::url() ); ?>">&larr; <?php esc_html_e( 'All modules', 'hexaaddons' ); ?></a></p>
			<?php if ( isset( $_GET['hexa_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'hexaaddons' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! Modules::enabled( $module->slug() ) ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'This module is switched off, so these settings do nothing now.', 'hexaaddons' ); ?></p></div>
			<?php endif; ?>
			<?php if ( $locked ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'An active HexaAddOns licence is needed to change these settings. What is already set keeps working.', 'hexaaddons' ); ?></p></div>
			<?php endif; ?>
			<?php if ( '' !== $module->options_help() ) : ?>
				<p style="max-width:820px"><?php echo esc_html( $module->options_help() ); ?></p>
			<?php endif; ?>
			<?php
			/**
			 * Above the settings form of a module (e.g. a connection status).
			 *
			 * @param string $slug Module.
			 */
			do_action( 'hexa_addons_options_top', $module->slug() );
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:980px">
				<input type="hidden" name="action" value="hexa_addons_options">
				<input type="hidden" name="module" value="<?php echo esc_attr( $module->slug() ); ?>">
				<?php wp_nonce_field( 'hexa_addons_options_' . $module->slug() ); ?>
				<fieldset<?php echo $locked ? ' disabled' : ''; ?>>
					<?php Options::render( $module ); ?>
					<?php submit_button(); ?>
				</fieldset>
			</form>
		</div>
		<?php
	}

	public static function render(): void {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$chosen = Modules::get( sanitize_key( wp_unslash( $_GET['module'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which settings to show.
		if ( null !== $chosen && $chosen->options() ) {
			self::render_options( $chosen );
			return;
		}
		$pro_build = License::is_pro_build();
		$licensed  = License::active();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'HexaAddOns', 'hexaaddons' ); ?></h1>
			<?php if ( isset( $_GET['hexa_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Modules saved.', 'hexaaddons' ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Switch on only the modules you use. A switched-off module loads nothing; pages that already use its widgets keep their saved content.', 'hexaaddons' ); ?></p>
			<?php if ( $pro_build && ! $licensed ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'No active HexaAddOns licence: PRO widgets stay on your pages but cannot be added or changed in the editor.', 'hexaaddons' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hexa_addons_modules">
				<?php wp_nonce_field( 'hexa_addons_modules' ); ?>
				<table class="widefat striped" style="max-width:820px">
					<thead><tr>
						<th style="width:60px"><?php esc_html_e( 'On', 'hexaaddons' ); ?></th>
						<th><?php esc_html_e( 'Module', 'hexaaddons' ); ?></th>
						<th style="width:90px"><?php esc_html_e( 'Edition', 'hexaaddons' ); ?></th>
						<th><?php esc_html_e( 'Status', 'hexaaddons' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( Modules::all() as $slug => $module ) : ?>
						<?php $problem = $module->problem(); ?>
						<tr>
							<td><input type="checkbox" id="hxa-m-<?php echo esc_attr( $slug ); ?>" name="modules[<?php echo esc_attr( $slug ); ?>]" value="1" <?php checked( Modules::switched_on( $slug ) ); ?>></td>
							<td><label for="hxa-m-<?php echo esc_attr( $slug ); ?>"><strong><?php echo esc_html( $module->title() ); ?></strong></label><br><span class="description"><?php echo esc_html( $module->description() ); ?></span>
							<?php if ( $module->options() ) : ?>
								<br><a href="<?php echo esc_url( self::url( array( 'module' => $slug ) ) ); ?>"><?php esc_html_e( 'Settings', 'hexaaddons' ); ?></a>
							<?php endif; ?>
							</td>
							<td><?php echo 'pro' === $module->tier() ? 'PRO' : esc_html__( 'Free', 'hexaaddons' ); ?></td>
							<td>
							<?php
							if ( '' !== $problem ) {
								echo '<span style="color:#b32d2e">' . esc_html( $problem ) . '</span>';
							} elseif ( ! Modules::switched_on( $slug ) ) {
								esc_html_e( 'Switched off', 'hexaaddons' );
							} elseif ( 'pro' === $module->tier() && ! $licensed ) {
								esc_html_e( 'Active - read-only without a licence', 'hexaaddons' );
							} else {
								esc_html_e( 'Active', 'hexaaddons' );
							}
							?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php submit_button( __( 'Save modules', 'hexaaddons' ) ); ?>
			</form>
		</div>
		<?php
	}
}
