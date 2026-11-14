<?php
/**
 * WP Consent API integration for Velo Consent.
 *
 * @package VeloConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register WP Consent API filters and script hooks.
 *
 * @return void
 */
function velo_consent_register_consent_api_hooks() {
	add_filter( 'wp_get_consent_type', 'velo_consent_filter_consent_type' );
	add_action( 'wp_enqueue_scripts', 'velo_consent_enqueue_bridge' );
}

/**
 * Return the default server-side consent type ('optin').
 *
 * The client-side bridge refines window.wp_consent_type per visitor region
 * once the Velo SDK resolves regional policy.
 *
 * @param string|bool $consent_type Existing consent type.
 * @return string
 */
function velo_consent_filter_consent_type( $consent_type = '' ) {
	unset( $consent_type );
	return 'optin';
}

/**
 * Enqueue the WP Consent API bridge script in the document head when the snippet is active.
 *
 * @return void
 */
function velo_consent_enqueue_bridge() {
	if ( ! velo_consent_should_print_snippet() ) {
		return;
	}

	$deps = array();
	if ( function_exists( 'wp_script_is' ) && ( wp_script_is( 'wp-consent-api', 'registered' ) || wp_script_is( 'wp-consent-api', 'enqueued' ) ) ) {
		$deps[] = 'wp-consent-api';
	}

	wp_enqueue_script(
		'velo-consent-wp-bridge',
		VELO_CONSENT_PLUGIN_URL . 'assets/js/wp-consent-bridge.js',
		$deps,
		VELO_CONSENT_VERSION,
		false
	);
}
