<?php
declare(strict_types=1);

namespace ICXCNIKA\HardeningEssentials;

final class Htaccess {

	private const MARKER = 'Hardening Essentials';

	public static function server_supported(): bool {
		global $is_apache;
		return ! empty( $is_apache );
	}

	public static function sync( array $settings ): void {
		self::load_dependencies();
		self::apply(
			self::uploads_file(),
			! empty( $settings['uploads_php'] ),
			self::uploads_rules(),
			trailingslashit( wp_get_upload_dir()['baseurl'] ),
			true
		);
		self::apply(
			self::root_file(),
			! empty( $settings['apache_rules'] ),
			self::root_rules(),
			home_url( '/' ),
			false
		);
	}

	public static function remove_all(): void {
		self::load_dependencies();
		self::remove( self::uploads_file(), true );
		self::remove( self::root_file(), false );
	}

	public static function uploads_rules(): array {
		$pattern = '\.(php|phtml|php[0-9]|phar)$';
		return (array) apply_filters(
			'icxcnika_hardening_uploads_rules',
			array(
				'<IfModule mod_authz_core.c>',
				'<FilesMatch "' . $pattern . '">',
				'Require all denied',
				'</FilesMatch>',
				'</IfModule>',
				'<IfModule !mod_authz_core.c>',
				'<FilesMatch "' . $pattern . '">',
				'Order allow,deny',
				'Deny from all',
				'</FilesMatch>',
				'</IfModule>',
			)
		);
	}

	public static function root_rules(): array {
		$pattern = '^(wp-config\.php|readme\.html|license\.txt|\.htaccess)$';
		return (array) apply_filters(
			'icxcnika_hardening_root_rules',
			array(
				'Options -Indexes',
				'<IfModule mod_authz_core.c>',
				'<FilesMatch "' . $pattern . '">',
				'Require all denied',
				'</FilesMatch>',
				'</IfModule>',
				'<IfModule !mod_authz_core.c>',
				'<FilesMatch "' . $pattern . '">',
				'Order allow,deny',
				'Deny from all',
				'</FilesMatch>',
				'</IfModule>',
			)
		);
	}

	public static function nginx_uploads_hint(): string {
		return "location ~* /wp-content/uploads/.*\\.(php|phtml|php[0-9]|phar)$ {\n    deny all;\n}";
	}

	public static function nginx_root_hint(): string {
		return "autoindex off;\nlocation ~* ^/(wp-config\\.php|readme\\.html|license\\.txt) {\n    deny all;\n}";
	}

	private static function apply( string $file, bool $enabled, array $rules, string $probe_url, bool $delete_when_empty ): void {
		if ( ! $enabled ) {
			self::remove( $file, $delete_when_empty );
			return;
		}
		if ( self::has_block( $file ) && extract_from_markers( $file, self::MARKER ) === $rules ) {
			return;
		}
		if ( ! insert_with_markers( $file, self::MARKER, $rules ) ) {
			self::notice(
				sprintf(
					__( 'Rules could not be written to %s. Check that the file is writable.', 'hardening-essentials' ),
					self::display_path( $file )
				),
				'error'
			);
			return;
		}
		$status = self::probe( $probe_url );
		if ( $status >= 500 ) {
			self::remove( $file, $delete_when_empty );
			self::notice(
				sprintf(
					__( 'Rules in %1$s were reverted because the site returned HTTP %2$d after they were applied.', 'hardening-essentials' ),
					self::display_path( $file ),
					$status
				),
				'error'
			);
			return;
		}
		self::notice(
			sprintf( __( 'Rules were written to %s.', 'hardening-essentials' ), self::display_path( $file ) ),
			'success'
		);
	}

	private static function remove( string $file, bool $delete_when_empty ): void {
		if ( ! self::has_block( $file ) ) {
			return;
		}
		$content = (string) file_get_contents( $file );
		$marker  = preg_quote( self::MARKER, '/' );
		$updated = (string) preg_replace( '/^# BEGIN ' . $marker . '\R.*?^# END ' . $marker . '\R?/ms', '', $content );
		if ( $updated === $content ) {
			return;
		}
		if ( $delete_when_empty && '' === trim( $updated ) ) {
			wp_delete_file( $file );
			return;
		}
		file_put_contents( $file, $updated, LOCK_EX );
	}

	private static function has_block( string $file ): bool {
		if ( ! is_file( $file ) || ! is_readable( $file ) ) {
			return false;
		}
		return str_contains( (string) file_get_contents( $file ), '# BEGIN ' . self::MARKER );
	}

	private static function probe( string $url ): int {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 5,
				'redirection' => 0,
				'sslverify'   => false,
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return 0;
		}
		return (int) wp_remote_retrieve_response_code( $response );
	}

	private static function notice( string $message, string $type ): void {
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error( 'icxcnika_hardening_settings', 'icxcnika_hardening_htaccess_' . md5( $message ), $message, $type );
		}
	}

	private static function root_file(): string {
		return get_home_path() . '.htaccess';
	}

	private static function uploads_file(): string {
		return trailingslashit( wp_get_upload_dir()['basedir'] ) . '.htaccess';
	}

	private static function display_path( string $file ): string {
		$relative = str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( $file ) );
		return '' !== $relative ? $relative : $file;
	}

	private static function load_dependencies(): void {
		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
	}
}
