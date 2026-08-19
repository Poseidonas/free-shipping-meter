<?php
declare(strict_types=1);

namespace ICXCNIKA\ShippingMeter;

use Automattic\WooCommerce\StoreApi\StoreApi;
use Automattic\WooCommerce\StoreApi\Schemas\ExtendSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema;

final class Blocks {

	public const NAMESPACE = 'icxcnika_fsm';

	public static function register(): void {
		add_action( 'woocommerce_blocks_loaded', array( self::class, 'extend' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ), 20 );
	}

	public static function extend(): void {
		if ( ! class_exists( StoreApi::class ) || ! class_exists( ExtendSchema::class ) || ! class_exists( CartSchema::class ) ) {
			return;
		}

		$extend = StoreApi::container()->get( ExtendSchema::class );

		if ( ! $extend instanceof ExtendSchema ) {
			return;
		}

		$extend->register_endpoint_data(
			array(
				'endpoint'        => CartSchema::IDENTIFIER,
				'namespace'       => self::NAMESPACE,
				'data_callback'   => array( self::class, 'data' ),
				'schema_callback' => array( self::class, 'schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	public static function data(): array {
		$state = Goal::state();

		return array(
			'active'    => (bool) $state['active'],
			'reached'   => (bool) $state['reached'],
			'threshold' => (float) $state['threshold'],
			'current'   => (float) $state['current'],
			'remaining' => (float) $state['remaining'],
			'message'   => (string) $state['message'],
			'show_bar'  => 'yes' === Plugin::settings()['show_bar'],
		);
	}

	public static function schema(): array {
		return array(
			'active'    => array(
				'description' => __( 'Whether a free shipping goal applies to this cart.', 'free-shipping-meter' ),
				'type'        => 'boolean',
				'readonly'    => true,
			),
			'reached'   => array(
				'description' => __( 'Whether the goal has been reached.', 'free-shipping-meter' ),
				'type'        => 'boolean',
				'readonly'    => true,
			),
			'threshold' => array(
				'description' => __( 'The amount needed for free shipping.', 'free-shipping-meter' ),
				'type'        => 'number',
				'readonly'    => true,
			),
			'current'   => array(
				'description' => __( 'The amount counted so far.', 'free-shipping-meter' ),
				'type'        => 'number',
				'readonly'    => true,
			),
			'remaining' => array(
				'description' => __( 'How much is still missing.', 'free-shipping-meter' ),
				'type'        => 'number',
				'readonly'    => true,
			),
			'message'   => array(
				'description' => __( 'The sentence shown to the customer.', 'free-shipping-meter' ),
				'type'        => 'string',
				'readonly'    => true,
			),
			'show_bar'  => array(
				'description' => __( 'Whether the progress bar should be drawn.', 'free-shipping-meter' ),
				'type'        => 'boolean',
				'readonly'    => true,
			),
		);
	}

	public static function assets(): void {
		if ( ! Plugin::enabled() || ! self::page_has_blocks() ) {
			return;
		}

		wp_enqueue_script(
			'icxcnika-fsm',
			Plugin::url( 'assets/meter.js' ),
			array( 'wp-data', 'wc-blocks-data-store' ),
			Plugin::version(),
			true
		);

		wp_localize_script(
			'icxcnika-fsm',
			'icxcnikaFsm',
			array(
				'namespace' => self::NAMESPACE,
				'cart'      => 'yes' === Plugin::settings()['where_cart'],
				'checkout'  => 'yes' === Plugin::settings()['where_checkout'],
			)
		);

		wp_enqueue_style( 'icxcnika-fsm', Plugin::url( 'assets/meter.css' ), array(), Plugin::version() );
	}

	private static function page_has_blocks(): bool {
		$post = get_post();

		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		return has_block( 'woocommerce/cart', $post ) || has_block( 'woocommerce/checkout', $post );
	}
}
