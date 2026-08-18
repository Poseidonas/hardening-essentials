<?php
declare(strict_types=1);

namespace ICXCNIKA\HardeningEssentials;

final class Updater {

	private const CACHE = 'icxcnika_hardening_release';

	public function register(): void {
		add_filter( 'update_plugins_github.com', array( $this, 'check' ), 10, 3 );
		add_filter( 'plugins_api', array( $this, 'details' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'normalize_source' ), 10, 4 );
	}

	public function check( $update, array $plugin_data, string $plugin_file ) {
		if ( plugin_basename( FILE ) !== $plugin_file ) {
			return $update;
		}
		$release = $this->release();
		$version = null !== $release ? $release['version'] : (string) ( $plugin_data['Version'] ?? Plugin::version() );

		return array(
			'id'           => 'https://github.com/' . REPO,
			'slug'         => SLUG,
			'plugin'       => $plugin_file,
			'version'      => $version,
			'new_version'  => $version,
			'url'          => null !== $release && '' !== $release['url'] ? $release['url'] : (string) ( $plugin_data['PluginURI'] ?? '' ),
			'package'      => null !== $release ? $release['package'] : '',
			'requires'     => (string) ( $plugin_data['RequiresWP'] ?? '' ),
			'requires_php' => (string) ( $plugin_data['RequiresPHP'] ?? '' ),
			'icons'        => array(),
			'banners'      => array(),
			'banners_rtl'  => array(),
		);
	}

	public function details( $result, string $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || SLUG !== ( $args->slug ?? '' ) ) {
			return $result;
		}
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$data    = get_plugin_data( FILE, false, false );
		$release = $this->release();

		return (object) array(
			'name'          => $data['Name'],
			'slug'          => SLUG,
			'version'       => $release['version'] ?? $data['Version'],
			'author'        => '<a href="' . esc_url( $data['AuthorURI'] ) . '">' . esc_html( $data['Author'] ) . '</a>',
			'homepage'      => $data['PluginURI'],
			'requires'      => $data['RequiresWP'],
			'requires_php'  => $data['RequiresPHP'],
			'last_updated'  => $release['published'] ?? '',
			'download_link' => $release['package'] ?? '',
			'sections'      => array(
				'description' => wp_kses_post( wpautop( $data['Description'] ) ),
				'changelog'   => wp_kses_post( wpautop( esc_html( $release['notes'] ?? '' ) ) ),
			),
		);
	}

	public function normalize_source( $source, $remote_source, $upgrader, $hook_extra ) {
		global $wp_filesystem;
		if ( is_wp_error( $source ) || ( $hook_extra['plugin'] ?? '' ) !== plugin_basename( FILE ) ) {
			return $source;
		}
		$expected = trailingslashit( $remote_source ) . SLUG . '/';
		if ( untrailingslashit( $source ) === untrailingslashit( $expected ) ) {
			return $source;
		}
		if ( $wp_filesystem && $wp_filesystem->move( $source, $expected, true ) ) {
			return $expected;
		}
		return new \WP_Error( 'icxcnika_hardening_rename_failed', __( 'The update package could not be renamed.', 'hardening-essentials' ) );
	}

	private function release(): ?array {
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) ) {
			return array() === $cached ? null : $cached;
		}

		$release  = array();
		$response = wp_remote_get(
			'https://api.github.com/repos/' . REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url(),
				),
			)
		);

		if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $body ) && ! empty( $body['tag_name'] ) ) {
				$package = (string) ( $body['zipball_url'] ?? '' );
				foreach ( (array) ( $body['assets'] ?? array() ) as $asset ) {
					if ( SLUG . '.zip' === ( $asset['name'] ?? '' ) ) {
						$package = (string) $asset['browser_download_url'];
						break;
					}
				}
				$release = array(
					'version'   => ltrim( (string) $body['tag_name'], 'vV' ),
					'package'   => $package,
					'url'       => (string) ( $body['html_url'] ?? '' ),
					'notes'     => (string) ( $body['body'] ?? '' ),
					'published' => (string) ( $body['published_at'] ?? '' ),
				);
			}
		}

		set_transient( self::CACHE, $release, array() === $release ? HOUR_IN_SECONDS : 12 * HOUR_IN_SECONDS );
		return array() === $release ? null : $release;
	}
}
