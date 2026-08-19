<?php
declare(strict_types=1);

namespace ICXCNIKA\ShippingMeter;

final class Settings {

	public const SECTION     = 'icxcnika_fsm';
	private const LAST_GROUP = 'icxcnika_fsm_messages';

	public function register(): void {
		add_filter( 'woocommerce_get_sections_shipping', array( $this, 'add_section' ) );
		add_filter( 'woocommerce_get_settings_shipping', array( $this, 'add_settings' ), 10, 2 );
		add_action( 'woocommerce_settings_' . self::LAST_GROUP . '_after', array( $this, 'after_settings' ), 20 );
		add_filter( 'plugin_action_links_' . plugin_basename( FILE ), array( $this, 'action_links' ) );
	}

	public function action_links( array $links ): array {
		$url = admin_url( 'admin.php?page=wc-settings&tab=shipping&section=' . self::SECTION );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'free-shipping-meter' ) . '</a>' );

		return $links;
	}

	public function add_section( $sections ) {
		$sections                  = is_array( $sections ) ? $sections : array();
		$sections[ self::SECTION ] = __( 'Free shipping meter', 'free-shipping-meter' );

		return $sections;
	}

	public function add_settings( $settings, $current_section ) {
		if ( self::SECTION !== $current_section ) {
			return $settings;
		}

		$prefix = OPTION . '_';

		return array(
			array(
				'title' => __( 'Free shipping meter', 'free-shipping-meter' ),
				'type'  => 'title',
				'desc'  => __( 'Tells the customer how much more is needed for free shipping. The amount is read from the shipping zone that applies to their address, so it follows your shipping settings instead of a number typed by hand.', 'free-shipping-meter' ),
				'id'    => 'icxcnika_fsm_main',
			),
			array(
				'title'   => __( 'Meter', 'free-shipping-meter' ),
				'id'      => $prefix . 'enabled',
				'type'    => 'checkbox',
				'desc'    => __( 'Show the meter', 'free-shipping-meter' ),
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Progress bar', 'free-shipping-meter' ),
				'id'      => $prefix . 'show_bar',
				'type'    => 'checkbox',
				'desc'    => __( 'Draw a bar under the sentence', 'free-shipping-meter' ),
				'default' => 'yes',
			),
			array(
				'title' => __( 'Amount when no zone says otherwise', 'free-shipping-meter' ),
				'id'    => $prefix . 'fallback_amount',
				'type'  => 'text',
				'desc'  => __( 'Used only where the matching zone has no free shipping with a minimum amount. Leave empty and the meter simply stays quiet, which is the honest answer.', 'free-shipping-meter' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'icxcnika_fsm_main',
			),
			array(
				'title' => __( 'Where it appears', 'free-shipping-meter' ),
				'type'  => 'title',
				'desc'  => __( 'The cart and checkout work on the classic pages and on the blocks alike. The other places are classic only, because the blocks draw those areas themselves.', 'free-shipping-meter' ),
				'id'    => 'icxcnika_fsm_where',
			),
			array(
				'title'   => __( 'Cart', 'free-shipping-meter' ),
				'id'      => $prefix . 'where_cart',
				'type'    => 'checkbox',
				'desc'    => __( 'Above the cart', 'free-shipping-meter' ),
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Checkout', 'free-shipping-meter' ),
				'id'      => $prefix . 'where_checkout',
				'type'    => 'checkbox',
				'desc'    => __( 'Above the checkout form', 'free-shipping-meter' ),
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Product page', 'free-shipping-meter' ),
				'id'      => $prefix . 'where_product',
				'type'    => 'checkbox',
				'desc'    => __( 'Under the add to cart button', 'free-shipping-meter' ),
				'default' => 'no',
			),
			array(
				'title'   => __( 'Mini cart', 'free-shipping-meter' ),
				'id'      => $prefix . 'where_mini_cart',
				'type'    => 'checkbox',
				'desc'    => __( 'Inside the cart drawer', 'free-shipping-meter' ),
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Bar across the site', 'free-shipping-meter' ),
				'id'      => $prefix . 'where_banner',
				'type'    => 'checkbox',
				'desc'    => __( 'At the top of every page while the cart holds something', 'free-shipping-meter' ),
				'default' => 'no',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'icxcnika_fsm_where',
			),
			array(
				'title' => __( 'Wording', 'free-shipping-meter' ),
				'type'  => 'title',
				'desc'  => __( 'Leave a field empty for the built in wording. Write {remaining} for what is missing, {threshold} for the amount needed and {total} for what the cart counts so far.', 'free-shipping-meter' ),
				'id'    => self::LAST_GROUP,
			),
			array(
				'title' => __( 'While something is missing', 'free-shipping-meter' ),
				'id'    => $prefix . 'message_progress',
				'type'  => 'text',
				'css'   => 'width: 100%;',
			),
			array(
				'title' => __( 'Once shipping is free', 'free-shipping-meter' ),
				'id'    => $prefix . 'message_reached',
				'type'  => 'text',
				'css'   => 'width: 100%;',
			),
			array(
				'type' => 'sectionend',
				'id'   => self::LAST_GROUP,
			),
		);
	}

	public function after_settings(): void {
		global $current_section;

		if ( self::SECTION !== $current_section ) {
			return;
		}

		$this->zones();
		$this->footer();
	}

	private function zones(): void {
		echo '<h2>' . esc_html__( 'What each zone offers', 'free-shipping-meter' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'The meter reads these amounts. A zone with no free shipping, or one that only gives it with a coupon, has no amount to count towards, and the meter stays quiet there.', 'free-shipping-meter' ) . '</p>';

		$rows = Zones::report();

		echo '<table class="widefat striped"><thead><tr>';
		foreach ( array(
			__( 'Zone', 'free-shipping-meter' ),
			__( 'Where', 'free-shipping-meter' ),
			__( 'Free shipping', 'free-shipping-meter' ),
			__( 'The meter shows', 'free-shipping-meter' ),
		) as $heading ) {
			echo '<th scope="col">' . esc_html( $heading ) . '</th>';
		}
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			printf(
				'<tr><td>%1$s</td><td>%2$s</td><td>%3$s</td><td>%4$s</td></tr>',
				esc_html( $row['zone'] ),
				esc_html( $row['where'] ),
				esc_html( $row['free'] ),
				esc_html( $row['meter'] )
			);
		}

		echo '</tbody></table>';
	}

	private function footer(): void {
		$parts = array();

		/* translators: %s: plugin version. */
		$parts[] = esc_html( sprintf( __( 'Version %s', 'free-shipping-meter' ), Plugin::version() ) );

		if ( Registry::active() ) {
			/* translators: %s: site address. */
			$parts[] = esc_html( sprintf( __( 'Registered site: %s', 'free-shipping-meter' ), home_url() ) );
			$parts[] = esc_html__( 'This plugin reports its installation URL to the author for support and update purposes.', 'free-shipping-meter' );
		} else {
			/* translators: %s: site address. */
			$parts[] = esc_html( sprintf( __( 'Installed on: %s', 'free-shipping-meter' ), home_url() ) );
		}

		$parts[] = '<a href="' . esc_url( 'https://github.com/' . REPO . '#readme' ) . '">' . esc_html__( 'Documentation', 'free-shipping-meter' ) . '</a>';

		echo '<hr /><p class="description">' . wp_kses( implode( ' &middot; ', $parts ), array( 'a' => array( 'href' => array() ) ) ) . '</p>';
	}
}
