=== Hardening Essentials ===
Contributors: poseidonas
Tags: security, hardening, xml-rpc, user enumeration, security headers
Requires at least: 6.7
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Ten independent WordPress hardening switches on one native settings page. No scanner, no firewall, no bundled extras.

== Description ==

The plugin adds a page under Settings > Hardening with ten checkboxes. Each one is independent and takes effect as soon as the settings are saved.

* Disable XML-RPC
* Block user enumeration
* Disable file editors
* Hide version information
* Disable pingbacks and trackbacks
* Generic login errors
* Send security headers
* Disable application passwords
* Block PHP execution in uploads (Apache)
* Disable directory listing and protect sensitive files (Apache)

The two Apache switches write marker blocks to the root .htaccess and to wp-content/uploads/.htaccess. The rules are verified with one request to the site and reverted if the server answers with an HTTP 5xx status. They are removed on deactivation and on uninstall.

The plugin reports its installation URL to the author on activation, on deactivation and once a week for support and update purposes. Each report carries a random installation key generated locally on first use. No content, user data or personal data are sent. Define ICXCNIKA_REGISTRY_DISABLE as true in wp-config.php to turn the reporting off.

Updates are delivered from GitHub Releases.

== Installation ==

1. Upload the plugin folder to wp-content/plugins or install the zip from Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Open Settings > Hardening and review the switches.

== Frequently Asked Questions ==

= Does it change my .htaccess without asking? =

Only when one of the two Apache switches is enabled. Both are off by default. The rules live between marker comments and are removed when the switch, the plugin activation or the plugin itself is removed.

= What happens on Nginx? =

The two Apache switches are unavailable and the settings page shows the equivalent Nginx directives to add manually.

= Which data does the installation report contain? =

Plugin slug and version, home URL, site URL, WordPress version, WooCommerce version if present, PHP version, locale and whether the site is a multisite.

== Changelog ==

= 1.0.0 =
* Initial release.
