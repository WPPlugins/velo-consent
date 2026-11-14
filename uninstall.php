<?php
/**
 * Uninstall Velo Consent.
 *
 * Removes all options stored by the plugin.
 *
 * @package VeloConsent
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'velo_consent_site_id' );
delete_option( 'velo_consent_api' );
delete_option( 'velo_consent_cdn' );

if ( function_exists( 'delete_metadata' ) ) {
	delete_metadata( 'user', 0, 'velo_consent_notice_dismissed', '', true );
}
