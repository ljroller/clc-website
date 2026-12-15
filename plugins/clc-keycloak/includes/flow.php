<?php
/**
 * The sign-in round trip: send the visitor to Keycloak, take them back,
 * check who they are, and log them in to the WordPress account with the same
 * verified email. Also logging out of Keycloak with WordPress, and (when
 * KCSSO_REPLACE_LOGIN is on) sending the login pages to Keycloak.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How long a sign-in lasts here: 30 days. */
define( 'KCSSO_SESSION', 30 * DAY_IN_SECONDS );

/** The settings from wp-config.php, or null when they are not all there. */
function kcsso_config() {
	if ( ! defined( 'KCSSO_ISSUER' ) || ! defined( 'KCSSO_CLIENT_ID' ) || ! defined( 'KCSSO_CLIENT_SECRET' ) ) {
		return null;
	}
	return array(
		'issuer'    => rtrim( (string) KCSSO_ISSUER, '/' ),
		'client_id' => (string) KCSSO_CLIENT_ID,
		'secret'    => (string) KCSSO_CLIENT_SECRET,
	);
}

function kcsso_replace_login() {
	return defined( 'KCSSO_REPLACE_LOGIN' ) && KCSSO_REPLACE_LOGIN && kcsso_config();
}

function kcsso_callback_url() {
	return add_query_arg( 'kcsso', 'callback', home_url( '/' ) );
}

function kcsso_start_url( $redirect_to = '' ) {
	$url = add_query_arg( 'kcsso', 'start', home_url( '/' ) );
	return $redirect_to ? add_query_arg( 'redirect_to', rawurlencode( $redirect_to ), $url ) : $url;
}

function kcsso_fail( $message ) {
	nocache_headers();
	wp_die(
		'<p>' . esc_html( $message ) . '</p><p><a href="' . esc_url( home_url( '/' ) ) . '">Back to the site</a></p>',
		'Sign-in',
		array( 'response' => 403 )
	);
}

function kcsso_log( $why ) {
	error_log( 'keycloak-sso: ' . $why ); // never the token, code, secret or email
}

/** Keycloak's published settings for the realm, kept an hour. */
function kcsso_discovery() {
	$cfg = kcsso_config();
	$doc = get_transient( 'kcsso_discovery' );
	if ( is_array( $doc ) ) {
		return $doc;
	}
	$res = wp_remote_get( $cfg['issuer'] . '/.well-known/openid-configuration', array( 'timeout' => 10 ) );
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		return null;
	}
	$doc = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( ! is_array( $doc ) || ( $doc['issuer'] ?? '' ) !== $cfg['issuer'] || empty( $doc['authorization_endpoint'] ) || empty( $doc['token_endpoint'] ) || empty( $doc['jwks_uri'] ) ) {
		return null;
	}
	set_transient( 'kcsso_discovery', $doc, HOUR_IN_SECONDS );
	return $doc;
}

function kcsso_jwks( $refresh = false ) {
	$keys = $refresh ? false : get_transient( 'kcsso_jwks' );
	if ( is_array( $keys ) ) {
		return $keys;
	}
	$disc = kcsso_discovery();
	if ( ! $disc ) {
		return array();
	}
	$res = wp_remote_get( $disc['jwks_uri'], array( 'timeout' => 10 ) );
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		return array();
	}
	$keys = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( ! is_array( $keys ) ) {
		return array();
	}
	set_transient( 'kcsso_jwks', $keys, HOUR_IN_SECONDS );
	return $keys;
}

function kcsso_cookie( $value, $expires ) {
	setcookie(
		'kcsso_b',
		$value,
		array( 'expires' => $expires, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax' )
	);
}

/** Step 1: send the visitor to Keycloak. */
function kcsso_start() {
	$cfg = kcsso_config();
	if ( ! $cfg ) {
		kcsso_fail( 'Sign-in is not set up on this site yet.' );
	}
	$target   = home_url( '/' );
	$explicit = false;
	if ( isset( $_GET['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$explicit = true;
		$target = wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), $target ); // phpcs:ignore
	}
	if ( is_user_logged_in() ) {
		wp_safe_redirect( $target );
		exit;
	}
	$disc = kcsso_discovery();
	if ( ! $disc ) {
		kcsso_log( 'discovery failed' );
		kcsso_fail( 'The sign-in service cannot be reached right now. Please try again in a few minutes.' );
	}

	$state    = kcsso_random( 16 );
	$nonce    = kcsso_random( 16 );
	$verifier = kcsso_random( 48 );
	$browser  = kcsso_random( 16 );
	set_transient(
		'kcsso_s_' . hash( 'sha256', $state ),
		array( 'verifier' => $verifier, 'nonce' => $nonce, 'target' => $target, 'explicit' => $explicit, 'browser' => hash( 'sha256', $browser ) ),
		10 * MINUTE_IN_SECONDS
	);
	kcsso_cookie( $browser, time() + 10 * MINUTE_IN_SECONDS );

	nocache_headers();
	wp_redirect( // phpcs:ignore WordPress.Security.SafeRedirect -- Keycloak is the intended host
		add_query_arg(
			array(
				'response_type'         => 'code',
				'client_id'             => $cfg['client_id'],
				'redirect_uri'          => rawurlencode( kcsso_callback_url() ),
				'scope'                 => rawurlencode( 'openid email profile' ),
				'state'                 => $state,
				'nonce'                 => $nonce,
				'code_challenge'        => kcsso_pkce_challenge( $verifier ),
				'code_challenge_method' => 'S256',
			),
			$disc['authorization_endpoint']
		)
	);
	exit;
}

/** Step 2: Keycloak sends the visitor back here with a code. */
function kcsso_callback() {
	$cfg = kcsso_config();
	if ( ! $cfg ) {
		kcsso_fail( 'Sign-in is not set up on this site yet.' );
	}
	nocache_headers();
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}

	// phpcs:disable WordPress.Security.NonceVerification -- the state value plays that part
	if ( isset( $_GET['error'] ) ) {
		kcsso_log( 'keycloak returned an error: ' . sanitize_key( wp_unslash( $_GET['error'] ) ) );
		kcsso_fail( 'Sign-in was cancelled or refused. You can try again.' );
	}
	$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
	$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
	// phpcs:enable
	$key  = 'kcsso_s_' . hash( 'sha256', $state );
	$sess = $state ? get_transient( $key ) : false;
	delete_transient( $key ); // a state value works once
	$browser = isset( $_COOKIE['kcsso_b'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['kcsso_b'] ) ) : '';
	kcsso_cookie( '', time() - HOUR_IN_SECONDS );
	if ( ! $code || ! is_array( $sess ) || ! $browser || ! hash_equals( $sess['browser'], hash( 'sha256', $browser ) ) ) {
		kcsso_log( 'state or browser check failed' );
		kcsso_fail( 'That sign-in link has expired or was not started in this browser. Please start again.' );
	}

	$disc = kcsso_discovery();
	if ( ! $disc ) {
		kcsso_fail( 'The sign-in service cannot be reached right now. Please try again in a few minutes.' );
	}
	$res = wp_remote_post(
		$disc['token_endpoint'],
		array(
			'timeout' => 15,
			'body'    => array(
				'grant_type'    => 'authorization_code',
				'code'          => $code,
				'redirect_uri'  => kcsso_callback_url(),
				'client_id'     => $cfg['client_id'],
				'client_secret' => $cfg['secret'],
				'code_verifier' => $sess['verifier'],
			),
		)
	);
	$body = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) || ! is_array( $body ) || empty( $body['id_token'] ) ) {
		kcsso_log( 'token exchange failed (' . ( is_wp_error( $res ) ? $res->get_error_message() : wp_remote_retrieve_response_code( $res ) ) . ')' );
		kcsso_fail( 'Sign-in could not be completed. Please try again.' );
	}

	$expect = array( 'issuer' => $cfg['issuer'], 'client_id' => $cfg['client_id'], 'nonce' => $sess['nonce'] );
	$check  = kcsso_verify_id_token( $body['id_token'], kcsso_jwks(), $expect );
	if ( ! $check['ok'] && 'signing key not found' === $check['error'] ) {
		$check = kcsso_verify_id_token( $body['id_token'], kcsso_jwks( true ), $expect ); // keys may have rotated
	}
	if ( ! $check['ok'] ) {
		kcsso_log( 'id token refused: ' . $check['error'] );
		kcsso_fail( 'Sign-in could not be completed. Please try again.' );
	}

	$claims = $check['claims'];
	$email  = isset( $claims['email'] ) ? sanitize_email( $claims['email'] ) : '';
	if ( ! $email || true !== ( $claims['email_verified'] ?? false ) ) {
		kcsso_log( 'no verified email in token' );
		kcsso_fail( 'Your sign-in does not have a verified email address, so it cannot be matched to an account here.' );
	}
	// Who may use this site is decided in Keycloak (membership of the site's group). Off until the site is told to require it.
	if ( defined( 'KCSSO_REQUIRE_ACCESS' ) && KCSSO_REQUIRE_ACCESS && ! kcsso_has_access_role( $claims ) ) {
		kcsso_log( 'no access role in the token for a verified email' );
		kcsso_fail( 'You do not have access to this site yet. If you have just registered, an administrator will let you in once your access is approved. Otherwise, please ask an administrator.' );
	}
	$user = get_user_by( 'email', $email );
	// clc-keycloak 1.0.0: someone Keycloak lets in (the access role) who has no account here yet gets one, only when the site
	// both requires access and is told to create accounts (KCSSO_CREATE_USERS). Role sync below then gives their roles as usual.
	$create = kcsso_may_create_local_user(
		defined( 'KCSSO_CREATE_USERS' ) && KCSSO_CREATE_USERS,
		defined( 'KCSSO_REQUIRE_ACCESS' ) && KCSSO_REQUIRE_ACCESS,
		$claims,
		(bool) $user
	);
	if ( ! $user && $create ) {
		$made = kcsso_create_local_user( kcsso_person_from_claims( $claims ), 'sign-in' );
		if ( is_wp_error( $made ) && 'kcsso_exists' === $made->get_error_code() ) {
			$data = $made->get_error_data();
			$made = get_userdata( (int) ( is_array( $data ) ? ( $data['user_id'] ?? 0 ) : $data ) ); // made a moment ago, e.g. by a second tab
		}
		if ( $made instanceof WP_User ) {
			$user = $made;
			kcsso_log( 'made an account at first sign-in, user ' . $user->ID );
		} else {
			kcsso_log( 'could not make an account at first sign-in: ' . ( is_wp_error( $made ) ? $made->get_error_code() : 'unknown' ) );
			kcsso_fail( 'Your account here could not be set up just now. Please try again in a few minutes, or ask an administrator.' );
		}
	}
	if ( ! $user ) {
		kcsso_log( 'no account for a verified email' );
		kcsso_fail( 'There is no account on this site with your email address. If you think there should be, please ask an administrator.' );
	}
	if ( ! kcsso_status_allows_login( get_user_meta( $user->ID, 'account_status', true ) ) ) {
		kcsso_log( 'account not approved, user ' . $user->ID );
		kcsso_fail( 'Your account here is not active yet. An administrator has to approve it first.' );
	}

	if ( function_exists( 'UM' ) && UM()->options()->get( 'deny_admin_frontend_login' ) && user_can( $user, 'administrator' ) ) {
		kcsso_fail( 'Administrators sign in at the administrator sign-in page.' ); // the same rule as Ultimate Member's own form
	}

	// This site's access roles from Keycloak (report only unless KCSSO_ROLE_SYNC is 'on'); never stops the sign-in.
	kcsso_sync_roles( $user, $claims );

	add_filter( 'auth_cookie_expiration', 'kcsso_session_length', 99 );
	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, true );
	remove_filter( 'auth_cookie_expiration', 'kcsso_session_length', 99 );
	set_transient( 'kcsso_idt_' . $user->ID, $body['id_token'], KCSSO_SESSION ); // so logging out can end the Keycloak session too
	do_action( 'wp_login', $user->user_login, $user );

	wp_safe_redirect( kcsso_landing_url( $user, $sess['target'], ! empty( $sess['explicit'] ) ) );
	exit;
}

/**
 * Where someone goes once signed in.
 *
 * With Ultimate Member: do what it does after its own login form signs someone in: run its "after login" hook
 * (which records the last-login time, and which the church dashboard uses to send members to the dashboard;
 * that may redirect and stop here), then go to the page asked for, or where the role's setting says.
 *
 * Without it: WordPress's own 'login_redirect' filter, exactly as wp-login.php applies it, so the church dashboard's
 * filter sends everyone to Member Home as before. Other sites with no such filter go to the page asked for.
 */
function kcsso_landing_url( $user, $target, $explicit ) {
	if ( ! function_exists( 'um_fetch_user' ) ) {
		// Without Ultimate Member: WordPress's own after-sign-in filter, as wp-login.php applies it. The church dashboard
		// uses it to send everyone to Member Home, which is what its Ultimate Member hook did.
		$url = apply_filters( 'login_redirect', $target, $explicit ? $target : '', $user );
		return wp_validate_redirect( $url, $target );
	}
	um_fetch_user( $user->ID );
	do_action( 'um_on_login_before_redirect', $user->ID );
	if ( $explicit ) {
		return $target;
	}
	switch ( um_user( 'after_login' ) ) {
		case 'redirect_admin':
			$url = admin_url();
			break;
		case 'redirect_url':
			$url = apply_filters( 'um_login_redirect_url', um_user( 'login_redirect_url' ), $user->ID );
			break;
		case 'refresh':
			$url = $target;
			break;
		default:
			$url = um_user_profile_url();
	}
	return wp_validate_redirect( $url, $target );
}

function kcsso_session_length() {
	return KCSSO_SESSION;
}

add_action(
	'init',
	function () {
		if ( ! isset( $_GET['kcsso'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$step = sanitize_key( wp_unslash( $_GET['kcsso'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'start' === $step ) {
			kcsso_start();
		} elseif ( 'callback' === $step ) {
			kcsso_callback();
		}
	},
	1
);

/** Logging out here also ends the Keycloak session, so the other sites do not stay signed in. */
add_action(
	'wp_logout',
	function ( $user_id ) {
		$cfg = kcsso_config();
		$idt = get_transient( 'kcsso_idt_' . $user_id );
		if ( ! $cfg || ! $idt || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}
		delete_transient( 'kcsso_idt_' . $user_id );
		$disc = kcsso_discovery();
		if ( ! $disc || empty( $disc['end_session_endpoint'] ) ) {
			return;
		}
		wp_redirect( // phpcs:ignore WordPress.Security.SafeRedirect -- Keycloak is the intended host
			add_query_arg(
				array(
					'id_token_hint'            => $idt,
					'client_id'                => $cfg['client_id'],
					'post_logout_redirect_uri' => rawurlencode( home_url( '/' ) ),
				),
				$disc['end_session_endpoint']
			)
		);
		exit;
	}
);

/** [kcsso_login text="Sign in"] - a link that starts the Keycloak sign-in. */
add_shortcode(
	'kcsso_login',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'text' => 'Sign in' ), $atts, 'kcsso_login' );
		return '<a class="kcsso-login button" href="' . esc_url( kcsso_start_url() ) . '">' . esc_html( $atts['text'] ) . '</a>';
	}
);

/* ---- Only when KCSSO_REPLACE_LOGIN is on: the login pages become Keycloak. ---- */

add_filter(
	'login_url',
	function ( $url, $redirect ) {
		return kcsso_replace_login() ? kcsso_start_url( $redirect ) : $url;
	},
	10,
	2
);

/** The Ultimate Member pages that ask for a password: login and password reset. */
function kcsso_login_page_ids() {
	$um  = (array) get_option( 'um_options', array() );
	$ids = array();
	foreach ( array( 'core_login', 'core_password-reset' ) as $k ) {
		if ( ! empty( $um[ $k ] ) ) {
			$ids[] = (int) $um[ $k ];
		}
	}
	return $ids;
}

add_action(
	'template_redirect',
	function () {
		$ids = kcsso_login_page_ids();
		if ( ! kcsso_replace_login() || is_user_logged_in() || ! $ids || ! is_page( $ids ) ) { // is_page( array() ) would match every page
			return;
		}
		$target = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), home_url( '/' ) ) : home_url( '/' ); // phpcs:ignore
		wp_safe_redirect( kcsso_start_url( $target ) );
		exit;
	},
	1
);

add_action(
	'login_init',
	function () {
		if ( ! kcsso_replace_login() || is_user_logged_in() || ! empty( $_GET['local'] ) || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore
			return;
		}
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'login'; // phpcs:ignore
		if ( in_array( $action, array( 'login', 'lostpassword', 'retrievepassword', 'register' ), true ) ) {
			$target = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), home_url( '/' ) ) : home_url( '/' ); // phpcs:ignore
			wp_safe_redirect( kcsso_start_url( $target ) );
			exit;
		}
	}
);

/* ---- Only when KCSSO_REPLACE_LOGIN is on: passwords belong to Keycloak. ---- */

add_filter(
	'authenticate',
	function ( $user ) {
		if ( ! ( $user instanceof WP_User ) ) {
			return $user;
		}
		$api = ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI );
		if ( kcsso_password_login_blocked( (bool) kcsso_replace_login(), $api, user_can( $user, 'administrator' ) ) ) {
			return new WP_Error( 'kcsso_use_keycloak', 'Please sign in with your sign-in account. Your password is now kept there.' );
		}
		// Ultimate Member turns away accounts it has not approved at its own login check. Once it is switched off, this
		// does the same for the WordPress login form (the Keycloak sign-in already checks it in kcsso_callback()).
		if ( ! function_exists( 'UM' ) && ! kcsso_status_allows_login( get_user_meta( $user->ID, 'account_status', true ) ) ) {
			return new WP_Error( 'kcsso_not_approved', 'Your account here is not active yet. An administrator has to approve it first.' );
		}
		return $user;
	},
	100
);

/**
 * Plugins such as miniOrange Two-Factor handle a login form's submission themselves, early on init, and can finish the
 * login without going through the authenticate filter above. So turn such a submission away first, before they see it:
 * once the login pages belong to Keycloak, a username and password posted to any form is refused unless it belongs to an
 * administrator (the way back in if Keycloak is down). Unknown usernames get the same answer.
 */
add_action(
	'init',
	function () {
		if ( ! kcsso_replace_login() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['log'] ) || ! isset( $_POST['pwd'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$api = ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI );
		$typed = trim( (string) wp_unslash( $_POST['log'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$user  = get_user_by( 'login', $typed );
		if ( ! $user && false !== strpos( $typed, '@' ) ) {
			$user = get_user_by( 'email', $typed );
		}
		if ( ! kcsso_password_login_blocked( true, $api, $user && user_can( $user, 'administrator' ) ) ) {
			return;
		}
		nocache_headers();
		wp_die(
			'<p>Please sign in with your sign-in account. Your password is now kept there.</p><p><a href="' . esc_url( kcsso_start_url() ) . '">Sign in</a></p>',
			'Sign-in',
			array( 'response' => 403 )
		);
	},
	1
);

/** Ultimate Member's account page: its "change password" tab would only change an old WordPress password. */
add_filter(
	'um_account_page_default_tabs_hook',
	function ( $tabs ) {
		if ( ! kcsso_replace_login() ) {
			return $tabs;
		}
		foreach ( $tabs as $order => $group ) {
			if ( is_array( $group ) && isset( $group['password'] ) ) {
				unset( $tabs[ $order ]['password'] );
			}
		}
		return $tabs;
	}
);

/**
 * Ultimate Member asks for the member's current WordPress password before it deletes an account, erases or exports
 * their data, or changes their email and name. Once Keycloak holds passwords, that old password is stale or unknown to
 * the member, so those steps would be refused for no good reason. The member is already signed in; no password is asked.
 */
foreach ( array( 'general', 'delete', 'privacy_erase_data', 'privacy_download_data' ) as $kcsso_tab ) {
	add_filter(
		'um_account_' . $kcsso_tab . '_require_current',
		function ( $required ) {
			return kcsso_replace_login() ? false : $required;
		}
	);
}

/** [kcsso_account text="Change your password or sign-in settings"] - a link to the person's page in Keycloak. */
add_shortcode(
	'kcsso_account',
	function ( $atts ) {
		$cfg = kcsso_config();
		if ( ! $cfg ) {
			return '';
		}
		$atts = shortcode_atts( array( 'text' => 'Change your password or sign-in settings' ), $atts, 'kcsso_account' );
		return '<a class="kcsso-account button" href="' . esc_url( $cfg['issuer'] . '/account/' ) . '">' . esc_html( $atts['text'] ) . '</a>';
	}
);
