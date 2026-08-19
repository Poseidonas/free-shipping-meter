<?php
declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$icxcnika_fsm_cleanup = static function (): void {
	$keys = array(
		'enabled',
		'where_cart',
		'where_checkout',
		'where_product',
		'where_mini_cart',
		'where_banner',
		'show_bar',
		'fallback_amount',
		'message_progress',
		'message_reached',
	);

	foreach ( $keys as $key ) {
		delete_option( 'icxcnika_fsm_settings_' . $key );
	}

	delete_option( 'icxcnika_fsm_registry_key' );
	delete_transient( 'icxcnika_fsm_release' );
	wp_clear_scheduled_hook( 'icxcnika_fsm_registry_ping' );
};

if ( is_multisite() ) {
	$icxcnika_fsm_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $icxcnika_fsm_sites as $icxcnika_fsm_site_id ) {
		switch_to_blog( (int) $icxcnika_fsm_site_id );
		$icxcnika_fsm_cleanup();
		restore_current_blog();
	}
} else {
	$icxcnika_fsm_cleanup();
}
