<?php
/**
 * Option registration, getters and sanitizers for Velo Consent.
 *
 * @package VeloConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'VELO_CONSENT_DEFAULT_API' ) ) {
	define( 'VELO_CONSENT_DEFAULT_API', 'https://app.veloconsent.com' );
}

if ( ! defined( 'VELO_CONSENT_DEFAULT_CDN' ) ) {
	define( 'VELO_CONSENT_DEFAULT_CDN', 'https://cdn.veloconsent.com/v1/velo.js' );
}

/**
 * Sanitize the Velo site ID to [A-Za-z0-9_-] and at most 64 characters.
 *
 * @param mixed $value Raw input value.
 * @return string Sanitized site ID.
 */
function velo_consent_sanitize_site_id( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$cleaned = preg_replace( '/[^A-Za-z0-9_-]/', '', trim( (string) $value ) );
	if ( ! is_string( $cleaned ) || '' === $cleaned ) {
		return '';
	}
	return substr( $cleaned, 0, 64 );
}

/**
 * Sanitize an HTTPS endpoint URL, falling back to the given default.
 *
 * @param mixed  $value        Raw URL value.
 * @param string $default_url  Fallback HTTPS URL.
 * @param bool   $strip_slash  Whether to strip trailing slashes.
 * @return string Sanitized HTTPS URL.
 */
function velo_consent_sanitize_https_url( $value, $default_url, $strip_slash = false ) {
	if ( ! is_scalar( $value ) ) {
		return $default_url;
	}
	$raw = trim( (string) $value );
	if ( '' === $raw ) {
		return $default_url;
	}
	if ( 0 !== strpos( strtolower( $raw ), 'https://' ) ) {
		return $default_url;
	}
	$sanitized = esc_url_raw( $raw, array( 'https' ) );
	if ( '' === $sanitized || 0 !== strpos( strtolower( $sanitized ), 'https://' ) ) {
		return $default_url;
	}
	$parts = wp_parse_url( $sanitized );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
		return $default_url;
	}
	if ( $strip_slash ) {
		$sanitized = untrailingslashit( $sanitized );
	}
	return $sanitized;
}

/**
 * Sanitize the Velo API base URL (https only).
 *
 * @param mixed $value Raw input value.
 * @return string Sanitized API base URL.
 */
function velo_consent_sanitize_api_url( $value ) {
	return velo_consent_sanitize_https_url( $value, VELO_CONSENT_DEFAULT_API, true );
}

/**
 * Sanitize the Velo CDN script URL (https only).
 *
 * @param mixed $value Raw input value.
 * @return string Sanitized CDN script URL.
 */
function velo_consent_sanitize_cdn_url( $value ) {
	return velo_consent_sanitize_https_url( $value, VELO_CONSENT_DEFAULT_CDN, false );
}

/**
 * Get the configured Velo site ID.
 *
 * @return string Sanitized site ID, or empty string when not set.
 */
function velo_consent_get_site_id() {
	return velo_consent_sanitize_site_id( get_option( 'velo_consent_site_id', '' ) );
}

/**
 * Get the configured Velo API URL.
 *
 * @return string Sanitized HTTPS API base URL.
 */
function velo_consent_get_api_url() {
	return velo_consent_sanitize_api_url( get_option( 'velo_consent_api', VELO_CONSENT_DEFAULT_API ) );
}

/**
 * Get the configured Velo CDN script URL.
 *
 * @return string Sanitized HTTPS CDN script URL.
 */
function velo_consent_get_cdn_url() {
	return velo_consent_sanitize_cdn_url( get_option( 'velo_consent_cdn', VELO_CONSENT_DEFAULT_CDN ) );
}

/**
 * Register plugin settings with the WordPress Settings API.
 *
 * @return void
 */
function velo_consent_register_settings() {
	register_setting(
		'velo_consent_settings',
		'velo_consent_site_id',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'velo_consent_sanitize_site_id',
			'default'           => '',
		)
	);

	register_setting(
		'velo_consent_settings',
		'velo_consent_api',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'velo_consent_sanitize_api_url',
			'default'           => VELO_CONSENT_DEFAULT_API,
		)
	);

	register_setting(
		'velo_consent_settings',
		'velo_consent_cdn',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'velo_consent_sanitize_cdn_url',
			'default'           => VELO_CONSENT_DEFAULT_CDN,
		)
	);
}
