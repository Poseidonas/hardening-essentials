<?php
declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-htaccess.php';

$icxcnika_hardening_cleanup = static function (): void {
	\ICXCNIKA\HardeningEssentials\Htaccess::remove_all();
	delete_option( 'icxcnika_hardening_settings' );
	delete_option( 'icxcnika_hardening_registry_key' );
	delete_transient( 'icxcnika_hardening_release' );
	wp_clear_scheduled_hook( 'icxcnika_hardening_registry_ping' );
};

if ( is_multisite() ) {
	$icxcnika_hardening_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $icxcnika_hardening_sites as $icxcnika_hardening_site_id ) {
		switch_to_blog( (int) $icxcnika_hardening_site_id );
		$icxcnika_hardening_cleanup();
		restore_current_blog();
	}
} else {
	$icxcnika_hardening_cleanup();
}
