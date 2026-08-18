<?php
declare(strict_types=1);

namespace ICXCNIKA\HardeningEssentials;

final class Registry {

	private const HOOK       = 'icxcnika_hardening_registry_ping';
	private const URL        = '';
	private const KEY_OPTION = 'icxcnika_hardening_registry_key';

	public static function register(): void {
		add_action( self::HOOK, array( self::class, 'ping' ) );
		add_action( 'init', array( self::class, 'schedule' ) );
	}

	public static function url(): string {
		return defined( 'ICXCNIKA_REGISTRY_URL' ) ? (string) ICXCNIKA_REGISTRY_URL : self::URL;
	}

	public static function key(): string {
		$key = get_option( self::KEY_OPTION, '' );
		if ( ! is_string( $key ) || '' === $key ) {
			$key = wp_generate_password( 48, false, false );
			add_option( self::KEY_OPTION, $key, '', false );
		}
		return $key;
	}

	public static function active(): bool {
		if ( defined( 'ICXCNIKA_REGISTRY_DISABLE' ) && ICXCNIKA_REGISTRY_DISABLE ) {
			return false;
		}
		return '' !== self::url();
	}

	public static function schedule(): void {
		$scheduled = (bool) wp_next_scheduled( self::HOOK );
		if ( self::active() && ! $scheduled ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', self::HOOK );
		} elseif ( ! self::active() && $scheduled ) {
			self::unschedule();
		}
	}

	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}

	public static function ping(): void {
		self::send( 'weekly' );
	}

	public static function send( string $event ): void {
		if ( ! self::active() ) {
			return;
		}
		wp_remote_post(
			self::url(),
			array(
				'blocking' => false,
				'timeout'  => 3,
				'headers'  => array(
					'Content-Type'   => 'application/json',
					'X-ICXCNIKA-Key' => self::key(),
				),
				'body'     => wp_json_encode( self::payload( $event ) ),
			)
		);
	}

	public static function payload( string $event ): array {
		return (array) apply_filters(
			'icxcnika_hardening_registry_payload',
			array(
				'plugin'      => SLUG,
				'version'     => Plugin::version(),
				'event'       => $event,
				'home_url'    => home_url(),
				'site_url'    => site_url(),
				'wp_version'  => get_bloginfo( 'version' ),
				'wc_version'  => defined( 'WC_VERSION' ) ? WC_VERSION : null,
				'php_version' => PHP_VERSION,
				'locale'      => get_locale(),
				'multisite'   => is_multisite(),
			)
		);
	}
}
