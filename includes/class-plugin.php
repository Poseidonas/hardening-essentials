<?php
declare(strict_types=1);

namespace ICXCNIKA\HardeningEssentials;

final class Plugin {

	public static function boot(): void {
		add_action( 'init', array( self::class, 'load_textdomain' ) );
		add_action( 'update_option_' . OPTION, array( self::class, 'on_settings_saved' ), 10, 2 );
		add_action( 'add_option_' . OPTION, array( self::class, 'on_settings_added' ), 10, 2 );

		( new Switches( self::settings() ) )->register();
		( new Updater() )->register();
		Registry::register();

		if ( is_admin() ) {
			( new Settings() )->register();
		}
	}

	public static function load_textdomain(): void {
		load_plugin_textdomain( 'hardening-essentials', false, dirname( plugin_basename( FILE ) ) . '/languages' );
	}

	public static function version(): string {
		static $version = null;
		if ( null === $version ) {
			$data    = get_file_data( FILE, array( 'Version' => 'Version' ) );
			$version = '' !== $data['Version'] ? $data['Version'] : '0.0.0';
		}
		return $version;
	}

	public static function defaults(): array {
		return array(
			'xmlrpc'                => true,
			'user_enumeration'      => true,
			'file_editors'          => true,
			'version_info'          => true,
			'pingbacks'             => true,
			'login_errors'          => true,
			'security_headers'      => true,
			'application_passwords' => false,
			'uploads_php'           => false,
			'apache_rules'          => false,
		);
	}

	public static function stored(): array {
		return self::normalize( get_option( OPTION, array() ) );
	}

	public static function settings(): array {
		return self::normalize( apply_filters( 'icxcnika_hardening_settings', self::stored() ) );
	}

	public static function normalize( $raw ): array {
		$raw      = is_array( $raw ) ? $raw : array();
		$settings = array();
		foreach ( self::defaults() as $key => $default ) {
			$settings[ $key ] = array_key_exists( $key, $raw ) ? (bool) $raw[ $key ] : $default;
		}
		return $settings;
	}

	public static function on_settings_saved( $old_value, $value ): void {
		Htaccess::sync( self::normalize( $value ) );
	}

	public static function on_settings_added( string $option, $value ): void {
		Htaccess::sync( self::normalize( $value ) );
	}

	public static function activate(): void {
		if ( false === get_option( OPTION, false ) ) {
			add_option( OPTION, self::defaults() );
		}
		Htaccess::sync( self::settings() );
		Registry::schedule();
		Registry::send( 'activate' );
	}

	public static function deactivate(): void {
		Htaccess::remove_all();
		Registry::unschedule();
		Registry::send( 'deactivate' );
	}
}
