<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * A module: a group of widgets and features that can be switched on and off as a whole.
 * Its widgets use the pack "hxa-<slug>", so HexaBuilder asks HexaAddOns whether they may be edited.
 */
abstract class Module {

	/** Short id, lowercase letters and digits (e.g. "forms"). */
	abstract public function slug(): string;

	abstract public function title(): string;

	abstract public function description(): string;

	/** "free" or "pro". */
	public function tier(): string {
		return 'free';
	}

	/** Pack slug used by this module's widgets. */
	final public function pack(): string {
		return 'hxa-' . $this->slug();
	}

	/** Why the module cannot run on this site (missing plugin, ...); empty when it can. */
	public function problem(): string {
		return '';
	}

	/**
	 * Widget instances (HexaBuilder\Widgets\Widget_Base) the module adds to the editor.
	 *
	 * @return array<int,object>
	 */
	public function widgets(): array {
		return array();
	}

	/**
	 * Settings of the module, shown under HexaBuilder > HexaAddOns > Settings (see Admin\Options for the field types).
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function options(): array {
		return array();
	}

	/** Short help shown above the settings (plain text). */
	public function options_help(): string {
		return '';
	}

	/**
	 * After the settings were saved.
	 *
	 * @param array<string,mixed> $old Previous settings.
	 * @param array<string,mixed> $new Saved settings.
	 */
	public function options_saved( array $old, array $new ): void {}

	/** Hooks of an enabled module (front end and admin). Runs on plugins_loaded. */
	public function init(): void {}

	/** Activation of HexaAddOns (create tables/options, schedule events). Runs for every module. */
	public function activate(): void {}

	/** HexaAddOns is being deleted: remove what the module stored. Runs for every module. */
	public function uninstall(): void {}

	/** Deactivation of HexaAddOns (unschedule events). Runs for every module. */
	public function deactivate(): void {}
}
