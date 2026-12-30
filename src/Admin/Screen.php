<?php
namespace HexaAddOns\Admin;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Bridge;
use HexaAddOns\License;
use HexaAddOns\Module;
use HexaAddOns\Modules;

/**
 * The HexaAddOns menu and its first screen: the list of modules with on/off switches.
 */
final class Screen {

	public const PAGE = 'hexa-addons';
	public const CAP  = 'manage_options';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'admin_post_hexa_addons_modules', array( self::class, 'save' ) );
		add_action( 'admin_post_hexa_addons_options', array( self::class, 'save_options' ) );
	}

	public static function menu(): void {
		// Right after HexaBuilder (58) and HexaThemes.
		add_menu_page( 'HexaAddOns', 'HexaAddOns', self::CAP, Bridge::PARENT_MENU, array( self::class, 'render' ), 'dashicons-screenoptions', 58.99999 );
		add_submenu_page( Bridge::PARENT_MENU, __( 'HexaAddOns modules', 'hexaaddons' ), __( 'Modules', 'hexaaddons' ), self::CAP, self::PAGE, array( self::class, 'render' ) );
	}

	/** Styles and script of the Modules screen (loaded nowhere else). */
	public static function assets(): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( (string) wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen.
		if ( self::PAGE !== $page ) {
			return;
		}
		wp_enqueue_style( 'hexaaddons-admin', HEXAADDONS_URL . 'assets/admin/admin.css', array(), HEXAADDONS_VERSION );
		wp_enqueue_script( 'hexaaddons-admin', HEXAADDONS_URL . 'assets/admin/admin.js', array(), HEXAADDONS_VERSION, true );
		$module = Modules::get( sanitize_key( wp_unslash( $_GET['module'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which settings are shown.
		if ( $module && in_array( 'image', array_column( $module->options(), 'type' ), true ) ) {
			wp_enqueue_media();
		}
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
		if ( ! empty( $_POST['left_shown'] ) ) {
			$left = isset( $_POST['left'] ) && is_array( $_POST['left'] ) ? array_map( 'sanitize_key', array_keys( wp_unslash( $_POST['left'] ) ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only the keys are used, cleaned here.
			update_option( App_Menu::LEFT, array_values( array_intersect( array_keys( Modules::all() ), $left ) ), true );
		}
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
		if ( ! empty( $_POST['left_shown'] ) ) {
			App_Menu::pin( $slug, ! empty( $_POST['left'] ) );
		}
		wp_safe_redirect( self::url( array( 'module' => $slug, 'hexa_saved' => 1 ) ) );
		exit;
	}

	private static function render_options( Module $module ): void {
		$locked = ! self::can_edit( $module );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( $module->title() ); ?> <?php echo App_Menu::shared() ? \HexaBuilder\Admin\Help_Page::button( App_Menu::help_url( $module->slug() ), $module->title() ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></h1>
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
			<p style="max-width:820px"><?php echo esc_html( $module->description() ); ?></p>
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
					<?php if ( App_Menu::shared() ) : ?>
						<h2><?php esc_html_e( 'Menu', 'hexaaddons' ); ?></h2>
						<p><input type="hidden" name="left_shown" value="1"><label><input type="checkbox" name="left" value="1" <?php checked( in_array( $module->slug(), App_Menu::pinned(), true ) ); ?>> <?php esc_html_e( 'Show in the left menu, below HexaAddOns', 'hexaaddons' ); ?></label></p>
					<?php endif; ?>
					<?php submit_button(); ?>
				</fieldset>
			</form>
			<?php
			/**
			 * Below the settings form of a module (e.g. a log).
			 *
			 * @param string $slug Module.
			 */
			do_action( 'hexa_addons_options_bottom', $module->slug() );
			?>
		</div>
		<?php
	}

	/** Card of one module: icon, name, first sentence of the description (the rest behind "More"), settings and switch. */
	private static function render_card( string $slug, Module $module, string $group ): void {
		$on      = Modules::switched_on( $slug );
		$problem = $module->problem();
		$pro     = 'pro' === $module->tier();
		$parts   = (array) preg_split( '/(?<=\.)(?<!\bnp\.|e\.g\.|\btj\.|\bitp\.)\s+(?=\p{Lu})/u', trim( $module->description() ), 2 );
		$id      = 'hxa-m-' . $slug;
		$menu    = App_Menu::shared();
		?>
		<div class="hxa-adm__card<?php echo $on ? '' : ' is-off'; ?>" data-tier="<?php echo $pro ? 'pro' : 'free'; ?>" data-basic="<?php echo in_array( $slug, Modules::BASIC, true ) ? '1' : ''; ?>" data-search="<?php echo esc_attr( $module->title() . ' ' . $module->description() . ' ' . $group . ' ' . $slug ); ?>">
			<?php echo Catalog::module_svg( $slug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bundled SVG. ?>
			<div class="hxa-adm__text">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $module->title() ); ?></label><?php echo $pro ? '<span class="hxa-adm__pro">PRO</span>' : '<span class="hxa-adm__pro hxa-adm__pro--free">Free</span>'; ?>
				<p><?php echo esc_html( (string) $parts[0] ); ?></p>
				<?php if ( ! empty( $parts[1] ) && ! $menu ) : ?>
					<details><summary><?php esc_html_e( 'More', 'hexaaddons' ); ?></summary><p><?php echo esc_html( (string) $parts[1] ); ?></p></details>
				<?php endif; ?>
				<?php if ( '' !== $problem ) : ?>
					<p class="hxa-adm__problem"><?php echo esc_html( $problem ); ?></p>
				<?php elseif ( $pro && $on && ! License::active() ) : ?>
					<p class="hxa-adm__problem"><?php esc_html_e( 'Read-only without a licence', 'hexaaddons' ); ?></p>
				<?php endif; ?>
				<?php if ( $module->options() ) : ?>
					<a href="<?php echo esc_url( self::url( array( 'module' => $slug ) ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: module name */ __( 'Settings: %s', 'hexaaddons' ), $module->title() ) ); ?>"><?php esc_html_e( 'Settings', 'hexaaddons' ); ?></a>
				<?php endif; ?>
				<?php if ( $menu ) : ?>
					<label class="hxa-adm__left"><input type="checkbox" name="left[<?php echo esc_attr( $slug ); ?>]" value="1" <?php checked( in_array( $slug, App_Menu::pinned(), true ) ); ?>> <?php esc_html_e( 'Show in the left menu', 'hexaaddons' ); ?></label>
				<?php endif; ?>
			</div>
			<?php echo $menu ? \HexaBuilder\Admin\Help_Page::button( App_Menu::help_url( $slug ), $module->title() ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
			<input type="checkbox" class="hxa-adm__switch" id="<?php echo esc_attr( $id ); ?>" name="modules[<?php echo esc_attr( $slug ); ?>]" value="1" <?php checked( $on ); ?>>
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
		$about = Modules::get( sanitize_key( wp_unslash( $_GET['help'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which description to show.
		if ( null !== $about && App_Menu::shared() ) {
			App_Menu::help( $about );
			return;
		}
		$filters = array(
			''   => __( 'All', 'hexaaddons' ),
			'on' => __( 'Switched on', 'hexaaddons' ),
		);
		if ( count( array_unique( array_map( static fn( Module $m ): string => $m->tier(), Modules::all() ) ) ) > 1 ) {
			$filters += array(
				'free' => __( 'Free', 'hexaaddons' ),
				'pro'  => 'PRO',
			);
		}
		?>
		<div class="wrap hxa-adm">
			<h1><?php esc_html_e( 'Modules', 'hexaaddons' ); ?></h1>
			<?php if ( isset( $_GET['hexa_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Modules saved.', 'hexaaddons' ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Switch on only the modules you use. A switched-off module loads nothing; pages that already use its widgets keep their saved content.', 'hexaaddons' ); ?></p>
			<?php if ( License::is_pro_build() && ! License::active() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'No active HexaAddOns licence: PRO widgets stay on your pages but cannot be added or changed in the editor.', 'hexaaddons' ); ?></p></div>
			<?php endif; ?>

			<div class="hxa-adm__bar" hidden>
				<div class="hxa-adm__tabs" role="group" aria-label="<?php esc_attr_e( 'Show', 'hexaaddons' ); ?>">
					<?php foreach ( $filters as $key => $label ) : ?>
						<button type="button" data-filter="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo '' === $key ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?> <small></small></button>
					<?php endforeach; ?>
				</div>
				<input type="search" placeholder="<?php esc_attr_e( 'Search modules', 'hexaaddons' ); ?>" aria-label="<?php esc_attr_e( 'Search modules', 'hexaaddons' ); ?>">
				<button type="button" class="button" data-hxa-basic><?php esc_html_e( 'Only the basic set', 'hexaaddons' ); ?></button>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hexa_addons_modules">
				<?php wp_nonce_field( 'hexa_addons_modules' ); ?>
				<?php echo App_Menu::shared() ? '<input type="hidden" name="left_shown" value="1">' : ''; ?>
				<?php foreach ( array( 'free' => 'Free', 'pro' => 'PRO' ) as $tier => $name ) : ?>
					<?php
					foreach ( Catalog::groups() as $group ) :
						$modules = array_filter( $group['modules'], static fn( Module $m ): bool => $tier === $m->tier() );
						if ( ! $modules ) {
							continue;
						}
						?>
						<section class="hxa-adm__group">
							<h2><span class="hxa-adm__pro<?php echo 'free' === $tier ? ' hxa-adm__pro--free' : ''; ?>"><?php echo esc_html( $name ); ?></span> <?php echo esc_html( $group['label'] ); ?> <small><?php echo count( $modules ); ?></small></h2>
							<div class="hxa-adm__grid">
								<?php
								foreach ( $modules as $slug => $module ) {
									self::render_card( $slug, $module, $group['label'] );
								}
								?>
							</div>
						</section>
					<?php endforeach; ?>
				<?php endforeach; ?>
				<p class="hxa-adm__none" role="status" hidden><?php esc_html_e( 'No modules found.', 'hexaaddons' ); ?></p>
				<div class="hxa-adm__save"><?php submit_button( __( 'Save modules', 'hexaaddons' ) ); ?></div>
			</form>
		</div>
		<?php
	}
}
