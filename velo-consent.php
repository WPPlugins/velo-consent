<?php
/**
 * Plugin Name:       Velo Consent
 * Plugin URI:        https://veloconsent.com/wordpress
 * Description:       Cookie consent banner and Google Consent Mode v2 for WordPress, with WP Consent API integration.
 * Version:           0.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Amplio Data
 * Author URI:        https://veloconsent.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       velo-consent
 *
 * @package VeloConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VELO_CONSENT_VERSION', '0.1.0' );
define( 'VELO_CONSENT_PLUGIN_FILE', __FILE__ );
define( 'VELO_CONSENT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'VELO_CONSENT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'VELO_CONSENT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'VELO_CONSENT_DEFAULT_API', 'https://app.veloconsent.com' );
define( 'VELO_CONSENT_DEFAULT_CDN', 'https://cdn.veloconsent.com/v1/velo.js' );

require_once VELO_CONSENT_PLUGIN_DIR . 'includes/options.php';
require_once VELO_CONSENT_PLUGIN_DIR . 'includes/frontend.php';
require_once VELO_CONSENT_PLUGIN_DIR . 'includes/consent-api.php';
require_once VELO_CONSENT_PLUGIN_DIR . 'includes/connect.php';
require_once VELO_CONSENT_PLUGIN_DIR . 'includes/admin.php';

add_filter( 'wp_consent_api_registered_' . VELO_CONSENT_PLUGIN_BASENAME, '__return_true' );

velo_consent_register_frontend_hooks();
velo_consent_register_consent_api_hooks();
velo_consent_register_admin_hooks();
