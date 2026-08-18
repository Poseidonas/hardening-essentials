<?php
declare(strict_types=1);

namespace ICXCNIKA\HardeningEssentials;

final class Settings {

	private const GROUP   = 'icxcnika_hardening';
	private const SECTION = 'icxcnika_hardening_main';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FILE ), array( $this, 'action_links' ) );
	}

	public function add_menu(): void {
		add_options_page(
			__( 'Hardening Essentials', 'hardening-essentials' ),
			__( 'Hardening', 'hardening-essentials' ),
			'manage_options',
			SLUG,
			array( $this, 'render' )
		);
	}

	public function action_links( array $links ): array {
		$url = admin_url( 'options-general.php?page=' . SLUG );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'hardening-essentials' ) . '</a>' );
		return $links;
	}

	public function register_settings(): void {
		register_setting(
			self::GROUP,
			OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => Plugin::defaults(),
			)
		);
		add_settings_section( self::SECTION, '', array( $this, 'render_intro' ), SLUG );
		foreach ( $this->fields() as $key => $field ) {
			add_settings_field(
				$key,
				$field['label'],
				array( $this, 'render_field' ),
				SLUG,
				self::SECTION,
				array(
					'key'       => $key,
					'field'     => $field,
					'label_for' => OPTION . '-' . $key,
				)
			);
		}
	}

	public function sanitize( $input ): array {
		$input  = is_array( $input ) ? $input : array();
		$output = array();
		foreach ( array_keys( Plugin::defaults() ) as $key ) {
			$output[ $key ] = ! empty( $input[ $key ] );
		}
		return $output;
	}

	public function render_intro(): void {
		echo '<p>' . esc_html__( 'Each switch is independent and takes effect as soon as the settings are saved.', 'hardening-essentials' ) . '</p>';
	}

	public function render_field( array $args ): void {
		$key       = $args['key'];
		$field     = $args['field'];
		$stored    = Plugin::stored();
		$id        = OPTION . '-' . $key;
		$disabled  = ! empty( $field['apache'] ) && ! Htaccess::server_supported();
		$is_active = ! $disabled && ! empty( $stored[ $key ] );

		printf(
			'<input type="checkbox" id="%1$s" name="%2$s[%3$s]" value="1" %4$s %5$s />',
			esc_attr( $id ),
			esc_attr( OPTION ),
			esc_attr( $key ),
			checked( $is_active, true, false ),
			disabled( $disabled, true, false )
		);
		echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';

		if ( $disabled ) {
			echo '<p class="description">' . esc_html__( 'The server does not report Apache or LiteSpeed, so this option is unavailable here. Equivalent Nginx directives:', 'hardening-essentials' ) . '</p>';
			echo '<pre><code>' . esc_html( $field['nginx'] ) . '</code></pre>';
		}
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		echo '<form action="options.php" method="post">';
		settings_fields( self::GROUP );
		do_settings_sections( SLUG );
		submit_button();
		echo '</form>';
		$this->render_footer();
		echo '</div>';
	}

	private function render_footer(): void {
		$parts   = array();
		$parts[] = esc_html( sprintf( __( 'Version %s', 'hardening-essentials' ), Plugin::version() ) );

		if ( Registry::active() ) {
			$parts[] = esc_html( sprintf( __( 'Registered site: %s', 'hardening-essentials' ), home_url() ) );
			$parts[] = esc_html__( 'This plugin reports its installation URL to the author for support and update purposes.', 'hardening-essentials' );
		} else {
			$parts[] = esc_html( sprintf( __( 'Installed on: %s', 'hardening-essentials' ), home_url() ) );
		}

		$parts[] = '<a href="' . esc_url( 'https://github.com/' . REPO . '#readme' ) . '">' . esc_html__( 'Documentation', 'hardening-essentials' ) . '</a>';

		echo '<hr /><p class="description">' . wp_kses( implode( ' &middot; ', $parts ), array( 'a' => array( 'href' => array() ) ) ) . '</p>';
	}

	private function fields(): array {
		return array(
			'xmlrpc'                => array(
				'label'       => __( 'Disable XML-RPC', 'hardening-essentials' ),
				'description' => __( 'Turns off the XML-RPC endpoint and removes the X-Pingback header and the RSD discovery link. Keep it enabled only if you rely on Jetpack or the WordPress mobile apps.', 'hardening-essentials' ),
			),
			'user_enumeration'      => array(
				'label'       => __( 'Block user enumeration', 'hardening-essentials' ),
				'description' => __( 'Returns 404 for ?author=N requests from visitors, hides the users REST endpoint and the users sitemap from visitors, and removes author details from oEmbed responses. Author archives with pretty permalinks keep working.', 'hardening-essentials' ),
			),
			'file_editors'          => array(
				'label'       => __( 'Disable file editors', 'hardening-essentials' ),
				'description' => __( 'Removes the theme and plugin file editors from the dashboard.', 'hardening-essentials' ),
			),
			'version_info'          => array(
				'label'       => __( 'Hide version information', 'hardening-essentials' ),
				'description' => __( 'Removes the generator tag, the WordPress version from core asset URLs and the X-Powered-By header.', 'hardening-essentials' ),
			),
			'pingbacks'             => array(
				'label'       => __( 'Disable pingbacks and trackbacks', 'hardening-essentials' ),
				'description' => __( 'Removes the pingback XML-RPC methods and closes pings on all content.', 'hardening-essentials' ),
			),
			'login_errors'          => array(
				'label'       => __( 'Generic login errors', 'hardening-essentials' ),
				'description' => __( 'A wrong username and a wrong password produce the same message, so the login form does not reveal which accounts exist.', 'hardening-essentials' ),
			),
			'security_headers'      => array(
				'label'       => __( 'Send security headers', 'hardening-essentials' ),
				'description' => __( 'Adds X-Content-Type-Options: nosniff, X-Frame-Options: SAMEORIGIN and Referrer-Policy: strict-origin-when-cross-origin to front-end responses.', 'hardening-essentials' ),
			),
			'application_passwords' => array(
				'label'       => __( 'Disable application passwords', 'hardening-essentials' ),
				'description' => __( 'Turns off application passwords for all users. Leave this off if external services authenticate with them.', 'hardening-essentials' ),
			),
			'uploads_php'           => array(
				'label'       => __( 'Block PHP execution in uploads (Apache)', 'hardening-essentials' ),
				'description' => __( 'Writes rules to wp-content/uploads/.htaccess that deny access to PHP files. The rules are removed when this option or the plugin is turned off.', 'hardening-essentials' ),
				'apache'      => true,
				'nginx'       => Htaccess::nginx_uploads_hint(),
			),
			'apache_rules'          => array(
				'label'       => __( 'Disable directory listing and protect sensitive files (Apache)', 'hardening-essentials' ),
				'description' => __( 'Writes rules to the root .htaccess: Options -Indexes and denied access to wp-config.php, readme.html and license.txt. The site is checked after saving and the rules are reverted if the server returns an error.', 'hardening-essentials' ),
				'apache'      => true,
				'nginx'       => Htaccess::nginx_root_hint(),
			),
		);
	}
}
