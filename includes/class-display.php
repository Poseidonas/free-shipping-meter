<?php
declare(strict_types=1);

namespace ICXCNIKA\ShippingMeter;

final class Display {

	public static function register(): void {
		if ( ! Plugin::enabled() ) {
			return;
		}

		$settings = Plugin::settings();

		add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ) );
		add_shortcode( 'icxcnika_free_shipping_meter', array( self::class, 'shortcode' ) );

		if ( 'yes' === $settings['where_cart'] ) {
			add_action( 'woocommerce_before_cart_table', array( self::class, 'render' ), 20 );
		}

		if ( 'yes' === $settings['where_checkout'] ) {
			add_action( 'woocommerce_before_checkout_form', array( self::class, 'render' ), 20 );
		}

		if ( 'yes' === $settings['where_product'] ) {
			add_action( 'woocommerce_single_product_summary', array( self::class, 'render' ), 35 );
		}

		if ( 'yes' === $settings['where_mini_cart'] ) {
			add_action( 'woocommerce_before_mini_cart_contents', array( self::class, 'render' ), 20 );
		}

		if ( 'yes' === $settings['where_banner'] ) {
			add_action( 'wp_body_open', array( self::class, 'banner' ), 5 );
		}
	}

	public static function assets(): void {
		wp_register_style( 'icxcnika-fsm', Plugin::url( 'assets/meter.css' ), array(), Plugin::version() );
		wp_enqueue_style( 'icxcnika-fsm' );
	}

	public static function render(): void {
		echo self::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- html() escapes every part it prints.
	}

	public static function banner(): void {
		$html = self::html( 'icxcnika-fsm-banner' );

		if ( '' === $html ) {
			return;
		}

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- html() escapes every part it prints.
	}

	public static function shortcode( $atts ): string {
		unset( $atts );

		return self::html();
	}

	public static function html( string $extra_class = '' ): string {
		if ( ! Plugin::enabled() ) {
			return '';
		}

		$state = Goal::state();

		if ( ! $state['active'] || '' === $state['message'] ) {
			return '';
		}

		$classes = 'icxcnika-fsm' . ( $state['reached'] ? ' is-reached' : '' ) . ( '' !== $extra_class ? ' ' . $extra_class : '' );
		$bar     = '';

		if ( 'yes' === Plugin::settings()['show_bar'] && $state['threshold'] > 0 ) {
			$bar = sprintf(
				'<progress class="icxcnika-fsm-bar" max="%1$s" value="%2$s">%3$s</progress>',
				esc_attr( (string) $state['threshold'] ),
				esc_attr( (string) min( $state['current'], $state['threshold'] ) ),
				esc_html( $state['message'] )
			);
		}

		return sprintf(
			'<div class="%1$s" data-icxcnika-fsm="1"><p class="icxcnika-fsm-text">%2$s</p>%3$s</div>',
			esc_attr( $classes ),
			esc_html( $state['message'] ),
			$bar
		);
	}
}
