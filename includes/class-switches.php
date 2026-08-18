<?php
declare(strict_types=1);

namespace ICXCNIKA\HardeningEssentials;

final class Switches {

	public function __construct( private array $settings ) {}

	public function register(): void {
		if ( $this->on( 'xmlrpc' ) ) {
			add_action( 'init', array( $this, 'refuse_xmlrpc_request' ), 0 );
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'xmlrpc_methods', '__return_empty_array', 100 );
			add_filter( 'wp_headers', array( $this, 'strip_pingback_header' ) );
			remove_action( 'wp_head', 'rsd_link' );
		}

		if ( $this->on( 'user_enumeration' ) ) {
			add_action( 'template_redirect', array( $this, 'block_author_query' ), 0 );
			add_action( 'template_redirect', array( $this, 'block_users_sitemap' ), 0 );
			add_filter( 'rest_endpoints', array( $this, 'hide_users_endpoints' ) );
			add_filter( 'wp_sitemaps_add_provider', array( $this, 'remove_users_sitemap' ), 10, 2 );
			add_filter( 'oembed_response_data', array( $this, 'strip_oembed_author' ) );
		}

		if ( $this->on( 'file_editors' ) ) {
			if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
				define( 'DISALLOW_FILE_EDIT', true );
			}
			add_filter( 'map_meta_cap', array( $this, 'deny_file_editing' ), 10, 2 );
		}

		if ( $this->on( 'version_info' ) ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
			add_filter( 'script_loader_src', array( $this, 'strip_core_version' ) );
			add_filter( 'style_loader_src', array( $this, 'strip_core_version' ) );
			add_action( 'send_headers', array( $this, 'remove_powered_by_header' ) );
		}

		if ( $this->on( 'pingbacks' ) ) {
			add_filter( 'xmlrpc_methods', array( $this, 'remove_pingback_methods' ) );
			add_filter( 'pings_open', '__return_false', 20 );
			add_filter( 'wp_headers', array( $this, 'strip_pingback_header' ) );
		}

		if ( $this->on( 'login_errors' ) ) {
			add_filter( 'authenticate', array( $this, 'generic_authentication_error' ), 100 );
		}

		if ( $this->on( 'security_headers' ) ) {
			add_action( 'send_headers', array( $this, 'send_security_headers' ) );
		}

		if ( $this->on( 'application_passwords' ) ) {
			add_filter( 'wp_is_application_passwords_available', '__return_false' );
		}
	}

	public function refuse_xmlrpc_request(): void {
		if ( ! defined( 'XMLRPC_REQUEST' ) || ! XMLRPC_REQUEST ) {
			return;
		}
		status_header( 403 );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=' . get_option( 'blog_charset' ) );
		echo esc_html__( 'XML-RPC is disabled on this site.', 'hardening-essentials' );
		exit;
	}

	public function strip_pingback_header( array $headers ): array {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	public function block_author_query(): void {
		if ( is_admin() || is_user_logged_in() || ! is_author() ) {
			return;
		}
		if ( ! isset( $_GET['author'] ) ) {
			return;
		}
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}

	public function block_users_sitemap(): void {
		if ( 'users' !== get_query_var( 'sitemap' ) ) {
			return;
		}
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}

	public function hide_users_endpoints( array $endpoints ): array {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( str_starts_with( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	}

	public function remove_users_sitemap( $provider, string $name ) {
		return 'users' === $name ? false : $provider;
	}

	public function strip_oembed_author( array $data ): array {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}

	public function deny_file_editing( array $caps, string $cap ): array {
		if ( in_array( $cap, array( 'edit_files', 'edit_plugins', 'edit_themes' ), true ) ) {
			return array( 'do_not_allow' );
		}
		return $caps;
	}

	public function strip_core_version( $src ) {
		if ( ! is_string( $src ) || ! str_contains( $src, 'ver=' ) ) {
			return $src;
		}
		$query = (string) wp_parse_url( $src, PHP_URL_QUERY );
		wp_parse_str( $query, $args );
		if ( isset( $args['ver'] ) && get_bloginfo( 'version' ) === (string) $args['ver'] ) {
			return remove_query_arg( 'ver', $src );
		}
		return $src;
	}

	public function remove_powered_by_header(): void {
		if ( ! headers_sent() ) {
			header_remove( 'X-Powered-By' );
		}
	}

	public function remove_pingback_methods( array $methods ): array {
		unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		return $methods;
	}

	public function generic_authentication_error( $user ) {
		if ( ! $user instanceof \WP_Error ) {
			return $user;
		}
		$codes = array( 'invalid_username', 'incorrect_password', 'invalid_email', 'invalidcombo' );
		if ( ! array_intersect( $codes, $user->get_error_codes() ) ) {
			return $user;
		}
		$message = (string) apply_filters(
			'icxcnika_hardening_login_error_message',
			__( 'The username or password you entered is not correct.', 'hardening-essentials' )
		);
		return new \WP_Error(
			'invalid_credentials',
			'<strong>' . esc_html__( 'Error:', 'hardening-essentials' ) . '</strong> ' . esc_html( $message )
		);
	}

	public function send_security_headers(): void {
		if ( headers_sent() ) {
			return;
		}
		$headers = (array) apply_filters(
			'icxcnika_hardening_security_headers',
			array(
				'X-Content-Type-Options' => 'nosniff',
				'X-Frame-Options'        => 'SAMEORIGIN',
				'Referrer-Policy'        => 'strict-origin-when-cross-origin',
			)
		);
		foreach ( $headers as $name => $value ) {
			header( $name . ': ' . $value );
		}
	}

	private function on( string $key ): bool {
		return ! empty( $this->settings[ $key ] );
	}
}
