<?php
/**
 * Plugin Name:       Free Shipping Meter
 * Plugin URI:        https://github.com/Poseidonas/free-shipping-meter
 * Description:       Tells the customer how much more is needed for free shipping, read from the shipping zone that actually applies and counted the way WooCommerce counts it, on the classic pages and on the blocks alike.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * WC requires at least: 9.0
 * WC tested up to:   11.0
 * Author:            George Vasiliades
 * Author URI:        https://github.com/Poseidonas
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       free-shipping-meter
 * Domain Path:       /languages
 * Update URI:        https://github.com/Poseidonas/free-shipping-meter
 */

declare(strict_types=1);

namespace ICXCNIKA\ShippingMeter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FILE   = __FILE__;
const SLUG   = 'free-shipping-meter';
const OPTION = 'icxcnika_fsm_settings';
const REPO   = 'Poseidonas/free-shipping-meter';

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = __NAMESPACE__ . '\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}
		$name = strtolower( str_replace( '_', '-', substr( $class_name, strlen( $prefix ) ) ) );
		$file = __DIR__ . '/includes/class-' . $name . '.php';
		if ( is_file( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( FILE, array( Plugin::class, 'activate' ) );
register_deactivation_hook( FILE, array( Plugin::class, 'deactivate' ) );

add_action( 'before_woocommerce_init', array( Plugin::class, 'declare_compatibility' ) );
add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
