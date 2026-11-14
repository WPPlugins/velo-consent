<?php
/**
 * Front-end script tag output for Velo Consent.
 *
 * @package VeloConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register front-end hooks.
 *
 * @return void
 */
function velo_consent_register_frontend_hooks() {
	add_action( 'wp_head', 'velo_consent_print_head_snippet', 1 );
}

/**
 * Determine whether the current request is a REST API request.
 *
 * @return bool
 */
function velo_consent_is_rest_request() {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return true;
	}
	if ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) {
		return true;
	}
	return false;
}

/**
 * Determine whether the Velo script snippet should be printed on the current page.
 *
 * @return bool
 */
function velo_consent_should_print_snippet() {
	$site_id = velo_consent_get_site_id();
	if ( '' === $site_id ) {
		return false;
	}
	if ( is_admin() || is_feed() || velo_consent_is_rest_request() ) {
		return false;
	}
	return (bool) apply_filters( 'velo_consent_print_snippet', true, $site_id );
}

/**
 * Build the attribute map for the Velo script tag.
 *
 * @return array<string, string|bool>
 */
function velo_consent_build_snippet_attributes() {
	$site_id = velo_consent_get_site_id();
	if ( '' === $site_id ) {
		return array();
	}
	return array(
		'src'            => velo_consent_get_cdn_url(),
		'data-api'       => velo_consent_get_api_url(),
		'data-velo-site' => $site_id,
		'async'          => true,
	);
}

/**
 * Print the Velo consent script tag at priority 1 in wp_head.
 *
 * @return void
 */
function velo_consent_print_head_snippet() {
	if ( ! velo_consent_should_print_snippet() ) {
		return;
	}
	$attributes = velo_consent_build_snippet_attributes();
	if ( empty( $attributes ) ) {
		return;
	}
	wp_print_script_tag( $attributes );
}
