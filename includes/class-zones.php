<?php
declare(strict_types=1);

namespace ICXCNIKA\ShippingMeter;

final class Zones {

	public static function report(): array {
		$rows     = array();
		$fallback = Goal::fallback();

		foreach ( self::all() as $zone ) {
			$where = self::locations( $zone );
			$free  = array();
			$best  = null;

			foreach ( $zone->get_shipping_methods( true ) as $method ) {
				if ( 'free_shipping' !== $method->id ) {
					continue;
				}

				$requires = (string) ( $method->requires ?? '' );
				$amount   = (float) wc_format_decimal( (string) ( $method->min_amount ?? '0' ) );

				$free[] = self::describe( $requires, $amount );

				if ( in_array( $requires, array( 'min_amount', 'either', 'both' ), true ) && $amount > 0 && ( null === $best || $amount < $best ) ) {
					$best = $amount;
				}
			}

			if ( array() === $free ) {
				$free[] = __( 'none', 'free-shipping-meter' );
			}

			if ( null !== $best ) {
				/* translators: %s: an amount of money. */
				$meter = sprintf( __( 'counts towards %s', 'free-shipping-meter' ), Goal::price( $best ) );
			} elseif ( null !== $fallback ) {
				/* translators: %s: an amount of money. */
				$meter = sprintf( __( 'falls back to %s', 'free-shipping-meter' ), Goal::price( $fallback ) );
			} else {
				$meter = __( 'nothing, it stays quiet', 'free-shipping-meter' );
			}

			$rows[] = array(
				'zone'  => $zone->get_zone_name(),
				'where' => $where,
				'free'  => implode( ', ', $free ),
				'meter' => $meter,
			);
		}

		return $rows;
	}

	private static function describe( string $requires, float $amount ): string {
		if ( 'coupon' === $requires ) {
			return __( 'only with a coupon', 'free-shipping-meter' );
		}

		if ( '' === $requires ) {
			return __( 'always free', 'free-shipping-meter' );
		}

		if ( 'both' === $requires ) {
			/* translators: %s: an amount of money. */
			return sprintf( __( '%s and a coupon', 'free-shipping-meter' ), Goal::price( $amount ) );
		}

		if ( 'either' === $requires ) {
			/* translators: %s: an amount of money. */
			return sprintf( __( '%s or a coupon', 'free-shipping-meter' ), Goal::price( $amount ) );
		}

		return Goal::price( $amount );
	}

	private static function locations( \WC_Shipping_Zone $zone ): string {
		if ( 0 === $zone->get_id() ) {
			return __( 'everywhere else', 'free-shipping-meter' );
		}

		$countries = \WC()->countries->get_countries();
		$names     = array();

		foreach ( $zone->get_zone_locations() as $location ) {
			if ( 'country' === $location->type && isset( $countries[ $location->code ] ) ) {
				$names[] = $countries[ $location->code ];
			} else {
				$names[] = $location->code;
			}
		}

		if ( count( $names ) > 4 ) {
			$names = array_slice( $names, 0, 4 );
			/* translators: %s: a list of places. */
			return sprintf( __( '%s and more', 'free-shipping-meter' ), implode( ', ', $names ) );
		}

		return array() === $names ? __( 'nowhere yet', 'free-shipping-meter' ) : implode( ', ', $names );
	}

	private static function all(): array {
		$zones = array();

		foreach ( \WC_Shipping_Zones::get_zones() as $data ) {
			$zone = \WC_Shipping_Zones::get_zone( (int) $data['id'] );

			if ( $zone instanceof \WC_Shipping_Zone ) {
				$zones[] = $zone;
			}
		}

		$zones[] = \WC_Shipping_Zones::get_zone( 0 );

		return $zones;
	}
}
