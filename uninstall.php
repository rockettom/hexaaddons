<?php
/**
 * Uninstall HexaAddOns (Free build). The PRO build uses the Freemius after_uninstall hook instead.
 *
 * @package HexaAddOns
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/src/Uninstall.php';
\HexaAddOns\Uninstall::run();
