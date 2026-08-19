<?php
declare(strict_types=1);

namespace ICXCNIKA\ShippingMeter;

final class Goal {

	public static function state(): array {
		$cart = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;

		if ( null === $cart || ! Plugin::enabled() ) {
			return self::none();
		}

		$best = null;

		foreach ( self::candidates() as $candidate ) {
			$total     = self::total_for( $cart, $candidate['ignore_discounts'] );
			$remaining = max( 0.0, $candidate['amount'] - $total );

			if ( null === $best || $remaining < $best['remaining'] ) {
				$best = array(
					'threshold' => $candidate['amount'],
					'current'   => $total,
					'remaining' => $remaining,
					'source'    => $candidate['source'],
					'label'     => $candidate['label'],
				);
			}
		}

		if ( null === $best ) {
			return self::none();
		}

		$state = array(
			'active'    => true,
			'threshold' => (float) $best['threshold'],
			'current'   => (float) $best['current'],
			'remaining' => (float) $best['remaining'],
			'reached'   => $best['remaining'] <= 0,
			'source'    => $best['source'],
			'label'     => $best['label'],
		);

		$state['message'] = self::message( $state );

		return (array) apply_filters( 'icxcnika_fsm_state', $state );
	}

	public static function candidates(): array {
		$found = array();

		foreach ( self::methods() as $method ) {
			$amount = self::amount_of( $method );

			if ( null === $amount ) {
				continue;
			}

			$found[] = array(
				'amount'           => $amount,
				'ignore_discounts' => 'yes' === ( $method->ignore_discounts ?? 'no' ),
				'source'           => 'zone',
				'label'            => $method->get_title(),
			);
		}

		if ( array() === $found ) {
			$fallback = self::fallback();

			if ( null !== $fallback ) {
				$found[] = array(
					'amount'           => $fallback,
					'ignore_discounts' => false,
					'source'           => 'fallback',
					'label'            => __( 'Free shipping', 'free-shipping-meter' ),
				);
			}
		}

		return $found;
	}

	public static function methods(): array {
		$cart = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;

		if ( null === $cart ) {
			return array();
		}

		$packages = $cart->get_shipping_packages();

		if ( array() === $packages ) {
			return array();
		}

		$package = reset( $packages );
		$zone    = \WC_Shipping_Zones::get_zone_matching_package( $package );
		$methods = array();

		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( 'free_shipping' === $method->id ) {
				$methods[] = $method;
			}
		}

		return $methods;
	}

	private static function amount_of( $method ): ?float {
		$requires = (string) ( $method->requires ?? '' );

		if ( ! in_array( $requires, array( 'min_amount', 'either', 'both' ), true ) ) {
			return null;
		}

		$amount = (float) wc_format_decimal( (string) ( $method->min_amount ?? '0' ) );

		return $amount > 0 ? $amount : null;
	}

	private static function total_for( \WC_Cart $cart, bool $ignore_discounts ): float {
		$total = (float) $cart->get_displayed_subtotal();

		if ( ! $ignore_discounts ) {
			$total -= (float) $cart->get_discount_total();

			if ( $cart->display_prices_including_tax() ) {
				$total -= (float) $cart->get_discount_tax();
			}
		}

		return round( $total, wc_get_price_decimals() );
	}

	public static function fallback(): ?float {
		return self::amount( (string) Plugin::settings()['fallback_amount'] );
	}

	public static function amount( string $value ): ?float {
		$value = trim( $value );

		if ( str_starts_with( $value, '-' ) ) {
			return null;
		}

		$clean = (string) preg_replace( '/[^0-9.,]/', '', $value );

		if ( '' === $clean ) {
			return null;
		}

		$dot   = strrpos( $clean, '.' );
		$comma = strrpos( $clean, ',' );

		if ( false !== $dot && false !== $comma ) {
			$clean = $comma > $dot
				? str_replace( array( '.', ',' ), array( '', '.' ), $clean )
				: str_replace( ',', '', $clean );
		} elseif ( false !== $comma ) {
			$clean = str_replace( ',', '.', $clean );
		}

		$number = (float) $clean;

		return $number > 0 ? $number : null;
	}

	public static function message( array $state ): string {
		$settings = Plugin::settings();

		if ( $state['reached'] ) {
			$template = trim( (string) $settings['message_reached'] );

			if ( '' !== $template ) {
				return self::fill( $template, $state );
			}

			return __( 'Your order qualifies for free shipping.', 'free-shipping-meter' );
		}

		$template = trim( (string) $settings['message_progress'] );

		if ( '' !== $template ) {
			return self::fill( $template, $state );
		}

		return sprintf(
			/* translators: %s: an amount of money, already formatted. */
			__( 'Add %s more and shipping is free.', 'free-shipping-meter' ),
			self::price( $state['remaining'] )
		);
	}

	private static function fill( string $template, array $state ): string {
		return str_replace(
			array( '{remaining}', '{threshold}', '{total}' ),
			array( self::price( $state['remaining'] ), self::price( $state['threshold'] ), self::price( $state['current'] ) ),
			$template
		);
	}

	public static function price( float $value ): string {
		return html_entity_decode( wp_strip_all_tags( wc_price( $value ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
	}

	private static function none(): array {
		return array(
			'active'    => false,
			'threshold' => 0.0,
			'current'   => 0.0,
			'remaining' => 0.0,
			'reached'   => false,
			'source'    => '',
			'label'     => '',
			'message'   => '',
		);
	}
}
