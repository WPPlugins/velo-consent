<?php
/**
 * Velo console connect and disconnect flow helpers.
 *
 * @package VeloConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build the per-user transient key used to store the connect state token.
 *
 * @param int $user_id WordPress user ID. Defaults to current user.
 * @return string
 */
function velo_consent_get_state_transient_key( $user_id = 0 ) {
	$uid = (int) $user_id;
	if ( $uid <= 0 && function_exists( 'get_current_user_id' ) ) {
		$uid = (int) get_current_user_id();
	}
	return 'velo_consent_state_' . $uid;
}

/**
 * Generate a 32-character state token and store it in a user transient for 30 minutes.
 *
 * @param int $user_id WordPress user ID. Defaults to current user.
 * @return string Generated 32-character token.
 */
function velo_consent_generate_connect_state( $user_id = 0 ) {
	$state = wp_generate_password( 32, false, false );
	$ttl   = defined( 'MINUTE_IN_SECONDS' ) ? 30 * MINUTE_IN_SECONDS : 1800;
	set_transient( velo_consent_get_state_transient_key( $user_id ), $state, $ttl );
	return $state;
}

/**
 * Build the GET URL that starts the Velo console connection flow.
 *
 * @param int         $user_id WordPress user ID. Defaults to current user.
 * @param string|null $state   Optional pre-generated state token.
 * @return string Full HTTPS connect URL.
 */
function velo_consent_build_connect_url( $user_id = 0, $state = null ) {
	if ( ! is_string( $state ) || '' === $state ) {
		$state = velo_consent_generate_connect_state( $user_id );
	}

	$api_base = velo_consent_get_api_url();
	$params   = array(
		'platform' => 'wordpress',
		'site_url' => home_url(),
		'return'   => admin_url( 'options-general.php?page=velo-consent' ),
		'state'    => $state,
		'name'     => get_bloginfo( 'name' ),
	);

	return $api_base . '/connect?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
}

/**
 * Validate and process the connect callback query parameters.
 *
 * Requires manage_options capability, verifies the state token with hash_equals
 * against the per-user transient, deletes the transient, and saves the sanitized site ID.
 *
 * @param array<string, mixed> $query   Query parameters (typically $_GET).
 * @param int                  $user_id WordPress user ID. Defaults to current user.
 * @return array{ok: bool, code: string, site_id?: string}
 */
function velo_consent_handle_connect_callback( array $query, $user_id = 0 ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return array(
			'ok'   => false,
			'code' => 'forbidden',
		);
	}

	$transient_key = velo_consent_get_state_transient_key( $user_id );

	if ( isset( $query['error'] ) && is_scalar( $query['error'] ) && '' !== trim( (string) $query['error'] ) ) {
		delete_transient( $transient_key );
		return array(
			'ok'   => false,
			'code' => 'cancelled',
		);
	}

	if ( ! isset( $query['velo_site'] ) && ! isset( $query['state'] ) ) {
		return array(
			'ok'   => false,
			'code' => 'none',
		);
	}

	$provided_state = isset( $query['state'] ) && is_scalar( $query['state'] )
		? sanitize_text_field( wp_unslash( (string) $query['state'] ) )
		: '';
	$raw_site       = isset( $query['velo_site'] ) && is_scalar( $query['velo_site'] )
		? wp_unslash( (string) $query['velo_site'] )
		: '';

	$stored_state = get_transient( $transient_key );
	delete_transient( $transient_key );

	if ( ! is_string( $stored_state ) || '' === $stored_state || '' === $provided_state || ! hash_equals( $stored_state, $provided_state ) ) {
		return array(
			'ok'   => false,
			'code' => 'invalid_state',
		);
	}

	$site_id = velo_consent_sanitize_site_id( $raw_site );
	if ( '' === $site_id ) {
		return array(
			'ok'   => false,
			'code' => 'invalid_site',
		);
	}

	update_option( 'velo_consent_site_id', $site_id );

	return array(
		'ok'      => true,
		'code'    => 'connected',
		'site_id' => $site_id,
	);
}
