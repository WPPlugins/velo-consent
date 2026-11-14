<?php
/**
 * Admin settings page, notices and plugin action links for Velo Consent.
 *
 * @package VeloConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register admin hooks.
 *
 * @return void
 */
function velo_consent_register_admin_hooks() {
	add_action( 'admin_init', 'velo_consent_register_settings' );
	add_action( 'admin_init', 'velo_consent_handle_notice_dismiss' );
	add_action( 'admin_menu', 'velo_consent_register_settings_page' );
	add_action( 'admin_notices', 'velo_consent_render_setup_notice' );

	if ( defined( 'VELO_CONSENT_PLUGIN_BASENAME' ) ) {
		add_filter( 'plugin_action_links_' . VELO_CONSENT_PLUGIN_BASENAME, 'velo_consent_plugin_action_links' );
	}
}

/**
 * Add a "Settings" link to the Plugins list row.
 *
 * @param array<int|string, string> $links Existing action links.
 * @return array<int|string, string>
 */
function velo_consent_plugin_action_links( $links ) {
	if ( ! is_array( $links ) ) {
		$links = array();
	}
	$settings_url  = admin_url( 'options-general.php?page=velo-consent' );
	$settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'velo-consent' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}

/**
 * Register Settings > Velo Consent in the WordPress admin menu.
 *
 * @return void
 */
function velo_consent_register_settings_page() {
	$hook_suffix = add_options_page(
		__( 'Velo Consent', 'velo-consent' ),
		__( 'Velo Consent', 'velo-consent' ),
		'manage_options',
		'velo-consent',
		'velo_consent_render_settings_page'
	);

	if ( is_string( $hook_suffix ) && '' !== $hook_suffix ) {
		add_action( 'load-' . $hook_suffix, 'velo_consent_on_settings_page_load' );
	}
}

/**
 * Handle connect callback and disconnect form submissions when loading the settings page.
 *
 * @return void
 */
function velo_consent_on_settings_page_load() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$request_method = isset( $_SERVER['REQUEST_METHOD'] )
		? strtoupper( sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_METHOD'] ) ) )
		: 'GET';

	if ( 'POST' === $request_method && isset( $_POST['velo_consent_action'] ) ) {
		$action = sanitize_text_field( wp_unslash( (string) $_POST['velo_consent_action'] ) );
		if ( 'disconnect' === $action ) {
			check_admin_referer( 'velo_consent_disconnect', 'velo_consent_disconnect_nonce' );
			delete_option( 'velo_consent_site_id' );
			$redirect_url = add_query_arg(
				array(
					'page'        => 'velo-consent',
					'velo_notice' => 'disconnected',
				),
				admin_url( 'options-general.php' )
			);
			wp_safe_redirect( $redirect_url );
			exit;
		}
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth-style state parameter is verified with hash_equals in velo_consent_handle_connect_callback.
	if ( isset( $_GET['velo_site'] ) || isset( $_GET['state'] ) || isset( $_GET['error'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$result = velo_consent_handle_connect_callback( $_GET, get_current_user_id() );
		if ( ! empty( $result['ok'] ) && 'connected' === $result['code'] ) {
			$redirect_url = add_query_arg(
				array(
					'page'        => 'velo-consent',
					'velo_notice' => 'connected',
				),
				admin_url( 'options-general.php' )
			);
			wp_safe_redirect( $redirect_url );
			exit;
		}
		if ( ! empty( $result['code'] ) && 'none' !== $result['code'] ) {
			$GLOBALS['velo_consent_connect_notice'] = $result['code'];
		}
	}
}

/**
 * Handle dismissal of the setup admin notice.
 *
 * @return void
 */
function velo_consent_handle_notice_dismiss() {
	if ( ! isset( $_GET['velo_consent_dismiss_notice'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'velo_consent_dismiss_notice' );
	update_user_meta( get_current_user_id(), 'velo_consent_notice_dismissed', '1' );

	$redirect_url = remove_query_arg( array( 'velo_consent_dismiss_notice', '_wpnonce' ) );
	wp_safe_redirect( $redirect_url );
	exit;
}

/**
 * Render a dismissible setup notice on the Plugins and Dashboard screens when not connected.
 *
 * @return void
 */
function velo_consent_render_setup_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( '' !== velo_consent_get_site_id() ) {
		return;
	}
	if ( ! function_exists( 'get_current_screen' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! is_object( $screen ) || empty( $screen->id ) ) {
		return;
	}
	$allowed_screens = array( 'dashboard', 'plugins', 'dashboard-network', 'plugins-network' );
	if ( ! in_array( $screen->id, $allowed_screens, true ) ) {
		return;
	}
	if ( get_user_meta( get_current_user_id(), 'velo_consent_notice_dismissed', true ) ) {
		return;
	}

	$settings_url = admin_url( 'options-general.php?page=velo-consent' );
	$dismiss_url  = wp_nonce_url(
		add_query_arg( 'velo_consent_dismiss_notice', '1' ),
		'velo_consent_dismiss_notice'
	);
	?>
	<div class="notice notice-info is-dismissible">
		<p>
			<?php esc_html_e( 'Velo Consent is installed but not connected yet.', 'velo-consent' ); ?>
			<a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Connect your site', 'velo-consent' ); ?></a>
			&middot;
			<a href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Dismiss', 'velo-consent' ); ?></a>
		</p>
	</div>
	<?php
}

/**
 * Check whether the WP Consent API plugin is active.
 *
 * @param array<int, string>|null $active_plugins Optional list of active plugin basenames.
 * @return bool
 */
function velo_consent_is_wp_consent_api_active( $active_plugins = null ) {
	if ( function_exists( 'wp_set_consent' ) || function_exists( 'wp_has_consent' ) || class_exists( 'WP_Consent_API' ) ) {
		return true;
	}
	$plugins = is_array( $active_plugins ) ? $active_plugins : velo_consent_get_active_plugin_list();
	foreach ( $plugins as $plugin_file ) {
		if ( ! is_string( $plugin_file ) ) {
			continue;
		}
		if ( 'wp-consent-api/wp-consent-api.php' === $plugin_file || 0 === strpos( $plugin_file, 'wp-consent-api/' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Return the list of active plugin basenames across single-site and network activations.
 *
 * @return array<int, string>
 */
function velo_consent_get_active_plugin_list() {
	$active = get_option( 'active_plugins', array() );
	if ( ! is_array( $active ) ) {
		$active = array();
	}
	if ( function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_site_option' ) ) {
		$network = get_site_option( 'active_sitewide_plugins', array() );
		if ( is_array( $network ) ) {
			$active = array_merge( $active, array_keys( $network ) );
		}
	}
	return array_values( array_unique( array_filter( $active, 'is_string' ) ) );
}

/**
 * Detect active third-party cookie consent plugins that would conflict with Velo Consent.
 *
 * @param array<int, string>|null $active_plugins Optional list of active plugin basenames.
 * @return array<int, string> List of detected plugin names.
 */
function velo_consent_detect_conflicting_plugins( $active_plugins = null ) {
	$plugins = is_array( $active_plugins ) ? $active_plugins : velo_consent_get_active_plugin_list();

	$known_conflicts = array(
		'complianz-gdpr'         => 'Complianz',
		'cookie-law-info'        => 'CookieYes',
		'cookie-notice'          => 'Cookie Notice',
		'borlabs-cookie'         => 'Borlabs',
		'real-cookie-banner'     => 'Real Cookie Banner',
		'gdpr-cookie-compliance' => 'GDPR Cookie Compliance',
		'cookiebot'              => 'Cookiebot',
	);

	$detected = array();

	foreach ( $plugins as $plugin_file ) {
		if ( ! is_string( $plugin_file ) || '' === $plugin_file ) {
			continue;
		}
		$normalized = strtolower( $plugin_file );
		foreach ( $known_conflicts as $slug => $label ) {
			if (
				0 === strpos( $normalized, $slug . '/' ) ||
				0 === strpos( $normalized, $slug . '-' ) ||
				$slug . '.php' === $normalized
			) {
				$detected[ $slug ] = $label;
			}
		}
	}

	return array_values( $detected );
}

/**
 * Render any flash notice on the Velo Consent settings screen.
 *
 * @return void
 */
function velo_consent_render_settings_notices() {
	$notice = '';
	if ( ! empty( $GLOBALS['velo_consent_connect_notice'] ) && is_string( $GLOBALS['velo_consent_connect_notice'] ) ) {
		$notice = $GLOBALS['velo_consent_connect_notice'];
	} elseif ( isset( $_GET['velo_notice'] ) && is_scalar( $_GET['velo_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice = sanitize_key( wp_unslash( (string) $_GET['velo_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	if ( '' === $notice ) {
		return;
	}

	if ( 'connected' === $notice ) {
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Connected to Velo. Your cookie banner is active on the front end.', 'velo-consent' ); ?></p>
		</div>
		<?php
	} elseif ( 'disconnected' === $notice ) {
		?>
		<div class="notice notice-info is-dismissible">
			<p><?php esc_html_e( 'Disconnected from Velo. The banner script has been removed from your site.', 'velo-consent' ); ?></p>
		</div>
		<?php
	} elseif ( 'cancelled' === $notice ) {
		?>
		<div class="notice notice-warning is-dismissible">
			<p><?php esc_html_e( 'Connection was cancelled.', 'velo-consent' ); ?></p>
		</div>
		<?php
	} elseif ( 'invalid_state' === $notice ) {
		?>
		<div class="notice notice-error is-dismissible">
			<p><?php esc_html_e( 'Could not verify the connection state. The link may have expired. Please try again.', 'velo-consent' ); ?></p>
		</div>
		<?php
	} elseif ( 'invalid_site' === $notice ) {
		?>
		<div class="notice notice-error is-dismissible">
			<p><?php esc_html_e( 'The site ID returned by Velo was not valid. Nothing was saved.', 'velo-consent' ); ?></p>
		</div>
		<?php
	}
}

/**
 * Render the Settings API form fields for manual site ID and advanced endpoints.
 *
 * @param string $site_id Current site ID.
 * @param string $api_url Current API URL.
 * @param string $cdn_url Current CDN script URL.
 * @return void
 */
function velo_consent_render_manual_settings_form( $site_id, $api_url, $cdn_url ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( 'velo_consent_settings' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="velo_consent_site_id"><?php esc_html_e( 'Site ID', 'velo-consent' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="velo_consent_site_id"
						name="velo_consent_site_id"
						value="<?php echo esc_attr( $site_id ); ?>"
						class="regular-text code"
						maxlength="64"
						autocomplete="off"
					/>
					<p class="description">
						<?php esc_html_e( 'Letters, numbers, hyphens and underscores only (up to 64 characters).', 'velo-consent' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="velo_consent_api"><?php esc_html_e( 'API endpoint (advanced)', 'velo-consent' ); ?></label>
				</th>
				<td>
					<input
						type="url"
						id="velo_consent_api"
						name="velo_consent_api"
						value="<?php echo esc_attr( $api_url ); ?>"
						class="regular-text code"
					/>
					<p class="description">
						<?php esc_html_e( 'HTTPS only. Leave at the default unless instructed otherwise.', 'velo-consent' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="velo_consent_cdn"><?php esc_html_e( 'CDN script URL (advanced)', 'velo-consent' ); ?></label>
				</th>
				<td>
					<input
						type="url"
						id="velo_consent_cdn"
						name="velo_consent_cdn"
						value="<?php echo esc_attr( $cdn_url ); ?>"
						class="regular-text code"
					/>
					<p class="description">
						<?php esc_html_e( 'HTTPS only. Leave at the default unless instructed otherwise.', 'velo-consent' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php submit_button( __( 'Save', 'velo-consent' ) ); ?>
	</form>
	<?php
}

/**
 * Render the Settings > Velo Consent admin page.
 *
 * @return void
 */
function velo_consent_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$site_id = velo_consent_get_site_id();
	$api_url = velo_consent_get_api_url();
	$cdn_url = velo_consent_get_cdn_url();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Velo Consent', 'velo-consent' ); ?></h1>

		<?php velo_consent_render_settings_notices(); ?>

		<?php if ( '' === $site_id ) : ?>
			<?php $connect_url = velo_consent_build_connect_url( get_current_user_id() ); ?>
			<div class="card">
				<h2><?php esc_html_e( 'Connect your site', 'velo-consent' ); ?></h2>
				<p>
					<?php esc_html_e( 'Connect WordPress to your Velo account to load your cookie banner and Google Consent Mode v2 in the site header.', 'velo-consent' ); ?>
				</p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( $connect_url ); ?>">
						<?php esc_html_e( 'Connect to Velo', 'velo-consent' ); ?>
					</a>
				</p>
				<details>
					<summary><?php esc_html_e( 'Enter a site ID manually', 'velo-consent' ); ?></summary>
					<?php velo_consent_render_manual_settings_form( $site_id, $api_url, $cdn_url ); ?>
				</details>
			</div>
		<?php else : ?>
			<?php
			$console_url       = 'https://app.veloconsent.com/configuration';
			$snippet_enabled   = (bool) apply_filters( 'velo_consent_print_snippet', true, $site_id );
			$consent_api_on    = velo_consent_is_wp_consent_api_active();
			$consent_api_url   = admin_url( 'plugin-install.php?s=wp+consent+api&tab=search&type=term' );
			$conflicts         = velo_consent_detect_conflicting_plugins();
			$disconnect_action = admin_url( 'options-general.php?page=velo-consent' );
			?>
			<div class="card">
				<h2><?php esc_html_e( 'Connected', 'velo-consent' ); ?></h2>
				<p>
					<?php esc_html_e( 'Site ID:', 'velo-consent' ); ?>
					<code><?php echo esc_html( $site_id ); ?></code>
				</p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( $console_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Open Velo console', 'velo-consent' ); ?>
					</a>
				</p>
				<form method="post" action="<?php echo esc_url( $disconnect_action ); ?>">
					<?php wp_nonce_field( 'velo_consent_disconnect', 'velo_consent_disconnect_nonce' ); ?>
					<input type="hidden" name="velo_consent_action" value="disconnect" />
					<?php submit_button( __( 'Disconnect', 'velo-consent' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<div class="card">
				<h2><?php esc_html_e( 'Status check', 'velo-consent' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Banner snippet', 'velo-consent' ); ?></th>
						<td>
							<?php if ( $snippet_enabled ) : ?>
								<p><?php esc_html_e( 'Active. The Velo script is printed at the top of the site head.', 'velo-consent' ); ?></p>
							<?php else : ?>
								<p><?php esc_html_e( 'Paused. The velo_consent_print_snippet filter returned false.', 'velo-consent' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'WP Consent API', 'velo-consent' ); ?></th>
						<td>
							<?php if ( $consent_api_on ) : ?>
								<p><?php esc_html_e( 'Active. Visitor choices are passed to WP Consent API.', 'velo-consent' ); ?></p>
							<?php else : ?>
								<p>
									<?php esc_html_e( 'Not installed. We recommend installing', 'velo-consent' ); ?>
									<a href="<?php echo esc_url( $consent_api_url ); ?>"><?php esc_html_e( 'WP Consent API', 'velo-consent' ); ?></a>
									<?php esc_html_e( 'so WooCommerce, Site Kit and other plugins follow the visitor\'s choice.', 'velo-consent' ); ?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Other consent plugins', 'velo-consent' ); ?></th>
						<td>
							<?php if ( ! empty( $conflicts ) ) : ?>
								<div class="notice notice-warning inline">
									<p>
										<?php
										printf(
											/* translators: %s: comma-separated list of active cookie consent plugin names. */
											esc_html__( 'Another consent plugin is active (%s). Two banners conflict and send contradictory signals. Deactivate the other plugin.', 'velo-consent' ),
											esc_html( implode( ', ', $conflicts ) )
										);
										?>
									</p>
								</div>
							<?php else : ?>
								<p><?php esc_html_e( 'None detected.', 'velo-consent' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				</table>
			</div>

			<div class="card">
				<details>
					<summary><?php esc_html_e( 'Edit site ID or advanced endpoints', 'velo-consent' ); ?></summary>
					<?php velo_consent_render_manual_settings_form( $site_id, $api_url, $cdn_url ); ?>
				</details>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
