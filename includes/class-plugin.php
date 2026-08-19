<?php
declare(strict_types=1);

namespace ICXCNIKA\ShippingMeter;

final class Plugin {

	public static function declare_compatibility(): void {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', FILE, true );
	}

	public static function boot(): void {
		add_action( 'init', array( self::class, 'load_textdomain' ) );

		( new Updater() )->register();
		Registry::register();

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( self::class, 'missing_notice' ) );
			return;
		}

		Blocks::register();

		if ( is_admin() ) {
			( new Settings() )->register();
		} else {
			Display::register();
		}
	}

	public static function load_textdomain(): void {
		load_plugin_textdomain( 'free-shipping-meter', false, dirname( plugin_basename( FILE ) ) . '/languages' );
	}

	public static function missing_notice(): void {
		wp_admin_notice(
			esc_html__( 'Free Shipping Meter needs WooCommerce to be active.', 'free-shipping-meter' ),
			array( 'type' => 'warning' )
		);
	}

	public static function version(): string {
		static $version = null;
		if ( null === $version ) {
			$data    = get_file_data( FILE, array( 'Version' => 'Version' ) );
			$version = '' !== $data['Version'] ? $data['Version'] : '0.0.0';
		}
		return $version;
	}

	public static function url( string $path ): string {
		return plugins_url( $path, FILE );
	}

	public static function defaults(): array {
		return array(
			'enabled'          => 'yes',
			'where_cart'       => 'yes',
			'where_checkout'   => 'yes',
			'where_product'    => 'no',
			'where_mini_cart'  => 'yes',
			'where_banner'     => 'no',
			'show_bar'         => 'yes',
			'fallback_amount'  => '',
			'message_progress' => '',
			'message_reached'  => '',
		);
	}

	public static function settings(): array {
		$stored = array();

		foreach ( self::defaults() as $key => $fallback ) {
			$stored[ $key ] = get_option( OPTION . '_' . $key, $fallback );
		}

		return (array) apply_filters( 'icxcnika_fsm_settings', $stored );
	}

	public static function enabled(): bool {
		return 'yes' === self::settings()['enabled'];
	}

	public static function activate(): void {
		Registry::schedule();
		Registry::send( 'activate' );
	}

	public static function deactivate(): void {
		Registry::unschedule();
		Registry::send( 'deactivate' );
	}
}
