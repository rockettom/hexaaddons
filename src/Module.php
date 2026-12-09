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

	/** Hooks of an enabled module (front end and admin). Runs on plugins_loaded. */
	public function init(): void {}

	/** Activation of HexaAddOns (create tables/options, schedule events). Runs for every module. */
	public function activate(): void {}

	/** Deactivation of HexaAddOns (unschedule events). Runs for every module. */
	public function deactivate(): void {}
}
