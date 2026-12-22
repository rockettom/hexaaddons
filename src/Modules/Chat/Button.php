<?php
namespace HexaAddOns\Modules\Chat;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** The floating button and its list of contacts. */
final class Button {

	/** Icon paths, 24 x 24. WhatsApp, Messenger and Telegram: Simple Icons (CC0). */
	private const ICONS = array(
		'whatsapp'  => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z',
		'messenger' => 'M12 0C5.24 0 0 4.952 0 11.64c0 3.499 1.434 6.521 3.769 8.61a.96.96 0 0 1 .323.683l.065 2.135a.96.96 0 0 0 1.347.85l2.381-1.053a.96.96 0 0 1 .641-.046A13 13 0 0 0 12 23.28c6.76 0 12-4.952 12-11.64S18.76 0 12 0m6.806 7.44c.522-.03.971.567.63 1.094l-4.178 6.457a.707.707 0 0 1-.977.208l-3.87-2.504a.44.44 0 0 0-.49.007l-4.363 3.01c-.637.438-1.415-.317-.995-.966l4.179-6.457a.706.706 0 0 1 .977-.21l3.87 2.505c.15.097.344.094.491-.007l4.362-3.008a.7.7 0 0 1 .364-.13',
		'telegram'  => 'M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z',
		'phone'     => 'M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1.02z',
		'email'     => 'M4 5h16a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 20 19H4a1.5 1.5 0 0 1-1.5-1.5v-11A1.5 1.5 0 0 1 4 5zm8 8.2L19 8V7l-7 4.9L5 7v1z',
		'chat'      => 'M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-5 4v-4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm3 6v2h2V9zm4 0v2h2V9zm4 0v2h2V9z',
	);

	/** @return array<string,array{0:string,1:string}> channel => [label, link] of the contacts filled in. */
	public static function channels(): array {
		$o   = Options::get( 'chat' );
		$out = array();

		$number = (string) preg_replace( '/\D/', '', (string) $o['whatsapp'] );
		if ( str_starts_with( $number, '00' ) ) {
			$number = substr( $number, 2 );
		}
		if ( strlen( $number ) >= 7 ) {
			$text = strtr(
				(string) $o['message'],
				array(
					'{page}' => is_singular() ? wp_strip_all_tags( get_the_title( (int) get_queried_object_id() ) ) : (string) get_bloginfo( 'name' ),
					'{url}'  => is_singular() ? (string) get_permalink( (int) get_queried_object_id() ) : home_url( '/' ),
				)
			);
			$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
			$out['whatsapp'] = array( 'WhatsApp', 'https://wa.me/' . $number . ( '' !== $text ? '?text=' . rawurlencode( $text ) : '' ) );
		}
		$name = (string) preg_replace( '#^(https?://)?(www\.|m\.)?(facebook\.com|fb\.com|m\.me|messenger\.com/t)/#i', '', (string) $o['messenger'] );
		$name = (string) preg_replace( '/[^A-Za-z0-9._-].*$/', '', $name );
		if ( '' !== $name ) {
			$out['messenger'] = array( 'Messenger', 'https://m.me/' . $name );
		}
		$name = (string) preg_replace( '#^(https?://)?t\.me/|^@#i', '', (string) $o['telegram'] );
		if ( 1 === preg_match( '/^[A-Za-z0-9_]{4,40}$/', $name ) ) {
			$out['telegram'] = array( 'Telegram', 'https://t.me/' . $name );
		}
		$tel = (string) preg_replace( '/[^0-9+]/', '', (string) $o['phone'] );
		if ( strlen( $tel ) >= 3 ) {
			$out['phone'] = array( (string) $o['phone'], 'tel:' . $tel );
		}
		if ( '' !== (string) $o['email'] ) {
			$out['email'] = array( antispambot( (string) $o['email'] ), 'mailto:' . antispambot( (string) $o['email'] ) );
		}
		return $out;
	}

	private static function visible(): bool {
		$skip = array_filter( array_map( 'absint', preg_split( '/[\s,;]+/', (string) Options::get( 'chat' )['skip'] ) ?: array() ) );
		return ! ( is_singular() && in_array( (int) get_queried_object_id(), $skip, true ) );
	}

	public static function enqueue(): void {
		if ( ! self::visible() || ! self::channels() ) {
			return;
		}
		wp_enqueue_style( 'hxa-chat', HEXAADDONS_URL . 'assets/chat/chat.css', array(), HEXAADDONS_VERSION );
		wp_enqueue_script( 'hxa-chat', HEXAADDONS_URL . 'assets/chat/chat.js', array(), HEXAADDONS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	private static function icon( string $key ): string {
		return '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="' . self::ICONS[ $key ] . '"/></svg>';
	}

	private static function link( string $key, array $channel, string $class, string $inner ): string {
		$web = str_starts_with( $channel[1], 'https://' );
		return '<a class="' . $class . '" href="' . esc_url( $channel[1], array( 'https', 'tel', 'mailto' ) ) . '"' . ( $web ? ' target="_blank" rel="noopener nofollow"' : '' ) . '>' . $inner . '</a>';
	}

	public static function html(): void {
		$channels = self::channels();
		if ( ! $channels || ! self::visible() ) {
			return;
		}
		$o     = Options::get( 'chat' );
		$label = (string) $o['label'];
		$one   = 1 === count( $channels );
		$class = 'hxa-chat hxa-chat--' . $o['position'] . ( 'all' !== $o['devices'] ? ' hxa-chat--only-' . $o['devices'] : '' );
		$attrs = '';
		$hour  = '/^([01]?\d|2[0-3]):[0-5]\d$/';
		if ( 'all' !== $o['days'] && 1 === preg_match( $hour, (string) $o['from'] ) && 1 === preg_match( $hour, (string) $o['to'] ) ) {
			// Checked in the browser, so cached pages stay right. Hidden until then.
			$last  = array( 'weekdays' => 5, 'saturday' => 6, 'daily' => 7 )[ $o['days'] ] ?? 7;
			$attrs = ' hidden data-days="' . $last . '" data-from="' . esc_attr( (string) $o['from'] ) . '" data-to="' . esc_attr( (string) $o['to'] ) . '" data-tz="' . esc_attr( wp_timezone_string() ) . '"';
		}
		$text = '' !== $label ? '<span class="hxa-chat__label">' . esc_html( $label ) . '</span>' : '';

		$html = '<div class="' . esc_attr( $class ) . '" style="' . esc_attr( '--hxa-chat:' . $o['color'] . ';--hxa-chat-bottom:' . (int) $o['offset'] . 'px' ) . '"' . $attrs . ' data-hxa-chat>';
		if ( $one ) {
			$key   = (string) array_key_first( $channels );
			$name  = '' !== $text ? $text : '<span class="hxa-chat__sr">' . esc_html( $channels[ $key ][0] ) . '</span>';
			$html .= self::link( $key, $channels[ $key ], 'hxa-chat__btn', self::icon( $key ) . $name );
		} else {
			$html .= '<div class="hxa-chat__panel" id="hxa-chat-panel" hidden><p class="hxa-chat__title">' . esc_html( (string) $o['title'] ) . '</p><ul>';
			foreach ( $channels as $key => $channel ) {
				$html .= '<li>' . self::link( $key, $channel, 'hxa-chat__item hxa-chat__item--' . $key, self::icon( $key ) . '<span>' . esc_html( $channel[0] ) . '</span>' ) . '</li>';
			}
			$html .= '</ul></div>';
			$name  = '' !== $text ? $text : '<span class="hxa-chat__sr">' . esc_html__( 'Contact', 'hexaaddons' ) . '</span>';
			$html .= '<button type="button" class="hxa-chat__btn" aria-expanded="false" aria-controls="hxa-chat-panel">' . self::icon( 'chat' ) . $name . '</button>';
		}
		echo $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
	}
}
