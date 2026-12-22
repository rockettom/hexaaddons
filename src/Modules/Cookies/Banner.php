<?php
namespace HexaAddOns\Modules\Cookies;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/**
 * The banner on the site. The HTML is the same for everybody (safe with page caches); the browser decides
 * whether to show it from the cookie hxa_consent: "1.<revision>.<preferences><statistics><marketing>.<time>".
 */
final class Banner {

	public const COOKIE = 'hxa_consent';

	public static function init(): void {
		if ( is_admin() ) {
			return;
		}
		add_action( 'wp_head', array( self::class, 'head' ), -9999 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_footer', array( self::class, 'html' ), 5 );
		// WP Consent API (when installed): other plugins ask it for the visitor's choice.
		add_filter( 'wp_get_consent_type', static fn(): string => 'optin' );
		add_filter( 'wp_consent_api_registered_' . plugin_basename( HEXAADDONS_FILE ), '__return_true' );
	}

	/** Categories offered on this site. @return array<string,array{0:string,1:string}> */
	public static function categories(): array {
		$o   = Options::get( 'cookies' );
		$all = array(
			'p' => array( __( 'Preferences', 'hexaaddons' ), __( 'Remember your choices, such as language or region.', 'hexaaddons' ) ),
			'a' => array( __( 'Statistics', 'hexaaddons' ), __( 'Help us understand how the site is used.', 'hexaaddons' ) ),
			'm' => array( __( 'Marketing', 'hexaaddons' ), __( 'Used to show content and ads that match your interests, also by other companies.', 'hexaaddons' ) ),
		);
		return array_filter( $all, static fn( string $k ): bool => ! empty( $o[ 'cat_' . $k ] ), ARRAY_FILTER_USE_KEY );
	}

	/** G-…, GT-…, AW-…, DC-… or GTM-…; anything else is ignored. */
	public static function google_id( string $raw ): string {
		$raw = strtoupper( trim( $raw ) );
		return 1 === preg_match( '/^(G|GT|AW|DC|GTM)-[A-Z0-9-]{4,24}$/', $raw ) ? $raw : '';
	}

	/** First thing in <head>: Google must know the consent before any of its tags runs. */
	public static function head(): void {
		$o  = Options::get( 'cookies' );
		$id = self::google_id( (string) $o['google_id'] );
		if ( empty( $o['consent_mode'] ) && '' === $id ) {
			return;
		}
		$js  = '(function(w,d){';
		$js .= 'var m=d.cookie.match(/(?:^|; )' . self::COOKIE . '=1\.(\d+)\.([01])([01])([01])\./),ok=m&&m[1]==="' . (int) $o['revision'] . '",g=function(v){return ok&&m[v]==="1"?"granted":"denied"};';
		$js .= 'w.dataLayer=w.dataLayer||[];w.gtag=w.gtag||function(){w.dataLayer.push(arguments)};';
		if ( ! empty( $o['consent_mode'] ) ) {
			$js .= 'w.hxaConsentMode=function(p,a,k){return{ad_storage:k,ad_user_data:k,ad_personalization:k,analytics_storage:a,functionality_storage:p,personalization_storage:p,security_storage:"granted"}};';
			$js .= 'var c=w.hxaConsentMode("denied","denied","denied");c.wait_for_update=500;w.gtag("consent","default",c);w.gtag("set","ads_data_redaction",true);';
			$js .= 'if(ok)w.gtag("consent","update",w.hxaConsentMode(g(2),g(3),g(4)));';
		}
		if ( '' !== $id ) {
			$gtm = str_starts_with( $id, 'GTM-' );
			$js .= 'w.hxaGoogle=function(){if(w.hxaGoogle.done)return;w.hxaGoogle.done=1;';
			$js .= $gtm ? 'w.dataLayer.push({"gtm.start":Date.now(),event:"gtm.js"});' : 'w.gtag("js",new Date());w.gtag("config","' . $id . '");';
			$js .= 'var s=d.createElement("script");s.async=true;s.src="https://www.googletagmanager.com/' . ( $gtm ? 'gtm.js' : 'gtag/js' ) . '?id=' . $id . '";d.head.appendChild(s)};';
			$js .= 'always' === $o['google_load'] ? 'w.hxaGoogle();' : 'if(g(3)==="granted"||g(4)==="granted")w.hxaGoogle();';
		}
		$js .= '})(window,document);';
		// The attributes keep optimisation plugins from delaying or moving this script.
		wp_print_inline_script_tag( $js, array( 'id' => 'hxa-consent-mode', 'data-hxa-keep' => '1', 'data-cfasync' => 'false', 'data-no-optimize' => '1', 'data-no-defer' => '1', 'data-no-minify' => '1' ) );
	}

	public static function enqueue(): void {
		wp_enqueue_style( 'hxa-cookies', HEXAADDONS_URL . 'assets/cookies/cookies.css', array(), HEXAADDONS_VERSION );
		wp_enqueue_script( 'hxa-cookies', HEXAADDONS_URL . 'assets/cookies/cookies.js', array(), HEXAADDONS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	public static function html(): void {
		$o      = Options::get( 'cookies' );
		$policy = absint( $o['policy'] );
		$url    = $policy && 'publish' === get_post_status( $policy ) ? (string) get_permalink( $policy ) : get_privacy_policy_url();
		$cats   = self::categories();
		$style  = '--hxa-ck-bg:' . $o['color_bg'] . ';--hxa-ck-text:' . $o['color_text'] . ';--hxa-ck-btn:' . $o['color_btn'] . ';--hxa-ck-btntext:' . $o['color_btntext'];
		?>
<div class="hxa-ck hxa-ck--<?php echo esc_attr( (string) $o['layout'] ); ?>" id="hxa-cookies" data-hxa-keep="1" data-rev="<?php echo esc_attr( (string) (int) $o['revision'] ); ?>" data-days="<?php echo esc_attr( (string) (int) $o['days'] ); ?>" style="<?php echo esc_attr( $style ); ?>" hidden>
	<div class="hxa-ck__box" role="dialog" aria-modal="<?php echo 'center' === $o['layout'] ? 'true' : 'false'; ?>" aria-labelledby="hxa-ck-title" aria-describedby="hxa-ck-text" tabindex="-1">
		<div class="hxa-ck__title" id="hxa-ck-title"><?php echo esc_html( (string) $o['title'] ); ?></div>
		<div class="hxa-ck__text" id="hxa-ck-text"><?php echo nl2br( esc_html( (string) $o['text'] ) ); ?>
			<?php if ( '' !== $url ) : ?>
				<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Privacy policy', 'hexaaddons' ); ?></a>
			<?php endif; ?>
		</div>
		<div class="hxa-ck__cats" id="hxa-ck-cats" hidden>
			<label class="hxa-ck__cat"><input type="checkbox" checked disabled> <span><strong><?php esc_html_e( 'Necessary', 'hexaaddons' ); ?></strong> <?php esc_html_e( 'The site does not work without them, so they are always on.', 'hexaaddons' ); ?></span></label>
			<?php foreach ( $cats as $key => $cat ) : ?>
				<label class="hxa-ck__cat"><input type="checkbox" data-cat="<?php echo esc_attr( $key ); ?>"> <span><strong><?php echo esc_html( $cat[0] ); ?></strong> <?php echo esc_html( $cat[1] ); ?></span></label>
			<?php endforeach; ?>
		</div>
		<div class="hxa-ck__btns">
			<button type="button" class="hxa-ck__btn" data-hxa-ck="all"><?php echo esc_html( (string) $o['accept'] ); ?></button>
			<button type="button" class="hxa-ck__btn" data-hxa-ck="none"><?php echo esc_html( (string) $o['reject'] ); ?></button>
			<?php if ( $cats ) : ?>
				<button type="button" class="hxa-ck__btn hxa-ck__btn--plain" data-hxa-ck="open" aria-expanded="false" aria-controls="hxa-ck-cats"><?php echo esc_html( (string) $o['settings'] ); ?></button>
				<button type="button" class="hxa-ck__btn hxa-ck__btn--plain" data-hxa-ck="save" hidden><?php echo esc_html( (string) $o['save'] ); ?></button>
			<?php endif; ?>
		</div>
	</div>
</div>
		<?php
		if ( 'none' !== $o['reopen'] ) {
			echo '<button type="button" class="hxa-ck-reopen hxa-ck-reopen--' . esc_attr( (string) $o['reopen'] ) . '" style="' . esc_attr( $style ) . '" data-hxa-ck-reopen hidden aria-label="' . esc_attr__( 'Cookie settings', 'hexaaddons' ) . '" title="' . esc_attr__( 'Cookie settings', 'hexaaddons' ) . '"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9 4 4 0 0 1-4.5-4.5A4 4 0 0 1 12 3z"/><path d="M8.5 9.5v.01M8 14.5v.01M12.5 12.5v.01M15 16.5v.01"/></svg></button>';
		}
	}
}
