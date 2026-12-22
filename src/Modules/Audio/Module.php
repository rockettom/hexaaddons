<?php
namespace HexaAddOns\Modules\Audio;

defined( 'ABSPATH' ) || exit;

/** Audio and podcast player (Free). */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'audio';
	}

	public function title(): string {
		return __( 'Audio and podcast player', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Plays a recording, a list of tracks or the episodes of a podcast (RSS address). Speed, skipping by 15 and 30 seconds, download, and it remembers where the listener stopped.', 'hexaaddons' );
	}

	public function widgets(): array {
		return array( new Audio_Widget() );
	}

	public function init(): void {
		add_action( Feed::CRON, array( Feed::class, 'refresh' ) );
	}

	public function deactivate(): void {
		wp_unschedule_hook( Feed::CRON );
	}

	public function uninstall(): void {
		wp_unschedule_hook( Feed::CRON );
		delete_option( Feed::OPTION );
	}
}
