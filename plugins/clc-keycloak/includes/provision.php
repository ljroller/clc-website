<?php
/**
 * New people go to Keycloak too. When Ultimate Member, or an approvals screen through kcsso_grant_site_access(), approves
 * an account (or registration approves it on the spot), this site creates the person in Keycloak and Keycloak emails them a link to set a password.
 * Someone already in Keycloak (for instance from another site) is left alone and gets no email.
 * Needs KCSSO_PROVISION_CLIENT_ID and KCSSO_PROVISION_CLIENT_SECRET in wp-config.php: a Keycloak client
 * that may only manage users in the realm, not an administrator.
 * A failed attempt is retried a few times from WP-Cron and logged; nothing here ever blocks an approval.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function kcsso_provision_configured() {
	return kcsso_config() && defined( 'KCSSO_PROVISION_CLIENT_ID' ) && defined( 'KCSSO_PROVISION_CLIENT_SECRET' );
}

/** The Keycloak admin API root for the realm: https://host/admin/realms/sites */
function kcsso_admin_api() {
	$cfg = kcsso_config();
	return preg_replace( '#/realms/([^/]+)$#', '/admin/realms/$1', $cfg['issuer'] );
}

/** A short-lived token for the provisioning client. */
function kcsso_provision_token() {
	$tok = get_transient( 'kcsso_prov_token' );
	if ( $tok ) {
		return $tok;
	}
	$disc = kcsso_discovery();
	if ( ! $disc ) {
		return '';
	}
	$res  = wp_remote_post(
		$disc['token_endpoint'],
		array(
			'timeout' => 15,
			'body'    => array(
				'grant_type'    => 'client_credentials',
				'client_id'     => KCSSO_PROVISION_CLIENT_ID,
				'client_secret' => KCSSO_PROVISION_CLIENT_SECRET,
			),
		)
	);
	$body = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) || empty( $body['access_token'] ) ) {
		return '';
	}
	set_transient( 'kcsso_prov_token', $body['access_token'], max( 30, (int) ( $body['expires_in'] ?? 60 ) - 20 ) );
	return $body['access_token'];
}

function kcsso_kc_request( $method, $path, $token, $json = null ) {
	$args = array( 'method' => $method, 'timeout' => 15, 'headers' => array( 'Authorization' => 'Bearer ' . $token ) );
	if ( null !== $json ) {
		$args['headers']['Content-Type'] = 'application/json';
		$args['body']                    = wp_json_encode( $json );
	}
	return wp_remote_request( kcsso_admin_api() . $path, $args );
}

/** Is the person already in this site's group? */
function kcsso_in_site_group( $keycloak_user_id, $token ) {
	if ( ! defined( 'KCSSO_ACCESS_GROUP' ) ) {
		return true;
	}
	$res    = kcsso_kc_request( 'GET', '/users/' . rawurlencode( $keycloak_user_id ) . '/groups', $token );
	$groups = ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) ? array() : (array) json_decode( wp_remote_retrieve_body( $res ), true );
	foreach ( $groups as $g ) {
		if ( ( $g['name'] ?? '' ) === KCSSO_ACCESS_GROUP ) {
			return true;
		}
	}
	return false;
}

/**
 * Who may use this site is decided in Keycloak, by an administrator, not by registering: a person who has been approved here
 * is created in Keycloak but NOT let in. Tell the administrator once, with a link to the person's page. (KCSSO_AUTO_GROUP true
 * restores the old behaviour of adding them to the group straight away.)
 */
function kcsso_tell_admin_waiting( $wp_user, $keycloak_user_id, $token ) {
	if ( ! defined( 'KCSSO_ACCESS_GROUP' ) || kcsso_in_site_group( $keycloak_user_id, $token ) ) {
		return;
	}
	$notified = (array) get_option( 'kcsso_notified', array() );
	if ( isset( $notified[ $wp_user->ID ] ) ) {
		return;
	}
	$cfg     = kcsso_config();
	$realm   = basename( $cfg['issuer'] );
	$host    = preg_replace( '#/realms/.*$#', '', $cfg['issuer'] );
	$url     = $host . '/admin/master/console/#/' . rawurlencode( $realm ) . '/users/' . rawurlencode( $keycloak_user_id ) . '/groups';
	$to      = defined( 'KCSSO_NOTIFY_EMAIL' ) ? KCSSO_NOTIFY_EMAIL : get_option( 'admin_email' );
	$name    = trim( $wp_user->first_name . ' ' . $wp_user->last_name ) ?: $wp_user->display_name;
	list( $subject, $body ) = kcsso_waiting_message( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $name, $wp_user->user_email, KCSSO_ACCESS_GROUP, $url );
	if ( wp_mail( $to, $subject, $body ) ) {
		$notified[ $wp_user->ID ] = time();
		update_option( 'kcsso_notified', $notified, false );
	}
}

/**
 * Put the person in this site's group in Keycloak (KCSSO_ACCESS_GROUP, e.g. "Church site"), which is what lets them sign in here.
 * Returns true when they are in it afterwards (or no group is configured).
 */
function kcsso_ensure_site_group( $keycloak_user_id, $token ) {
	if ( ! defined( 'KCSSO_ACCESS_GROUP' ) || '' === (string) KCSSO_ACCESS_GROUP ) {
		return true;
	}
	$res    = kcsso_kc_request( 'GET', '/groups?exact=true&search=' . rawurlencode( KCSSO_ACCESS_GROUP ), $token );
	$groups = ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	$gid    = '';
	foreach ( (array) $groups as $g ) {
		if ( ( $g['name'] ?? '' ) === KCSSO_ACCESS_GROUP ) {
			$gid = $g['id'];
		}
	}
	if ( ! $gid ) {
		return false;
	}
	$res = kcsso_kc_request( 'PUT', '/users/' . rawurlencode( $keycloak_user_id ) . '/groups/' . rawurlencode( $gid ), $token );
	return ! is_wp_error( $res ) && 204 === (int) wp_remote_retrieve_response_code( $res );
}

/**
 * The person exists in Keycloak: let them in straight away (KCSSO_AUTO_GROUP, or someone on this site has just approved
 * them, see kcsso_grant_site_access()) or tell the administrator they are waiting.
 */
function kcsso_after_person_ready( $wp_user, $keycloak_user_id, $token ) {
	if ( ( defined( 'KCSSO_AUTO_GROUP' ) && KCSSO_AUTO_GROUP ) || kcsso_grant_pending( $wp_user->ID ) ) {
		$ok = kcsso_ensure_site_group( $keycloak_user_id, $token );
		if ( $ok ) {
			kcsso_grant_pending( $wp_user->ID, false );
		}
		return $ok;
	}
	kcsso_tell_admin_waiting( $wp_user, $keycloak_user_id, $token );
	return true;
}

/**
 * Make sure the person is in Keycloak. Returns 'exists', 'created' or an error string.
 */
function kcsso_provision_user( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user || ! $user->user_email ) {
		return 'no such user';
	}
	if ( ! kcsso_status_allows_login( get_user_meta( $user_id, 'account_status', true ) ) ) {
		return 'account not approved';
	}
	$token = kcsso_provision_token();
	if ( ! $token ) {
		return 'no token';
	}
	$payload = kcsso_keycloak_user_payload( $user->user_email, get_user_meta( $user_id, 'first_name', true ), get_user_meta( $user_id, 'last_name', true ), $user->display_name, $user->user_login );

	$res = kcsso_kc_request( 'GET', '/users?exact=true&email=' . rawurlencode( $payload['email'] ), $token );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return 'lookup failed';
	}
	$found = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( ! empty( $found[0]['id'] ) ) {
		// Already there (for instance from another site): no email, but they may now use this site too.
		return kcsso_after_person_ready( $user, $found[0]['id'], $token ) ? 'exists' : 'group failed';
	}

	$res  = kcsso_kc_request( 'POST', '/users', $token, $payload );
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	if ( 409 === $code ) {
		// Either this person was created a moment ago from another site, or their WordPress username belongs to someone else.
		$again = kcsso_kc_request( 'GET', '/users?exact=true&email=' . rawurlencode( $payload['email'] ), $token );
		$again_list = ( ! is_wp_error( $again ) && 200 === (int) wp_remote_retrieve_response_code( $again ) ) ? json_decode( wp_remote_retrieve_body( $again ), true ) : null;
		if ( ! empty( $again_list[0]['id'] ) ) {
			return kcsso_after_person_ready( $user, $again_list[0]['id'], $token ) ? 'exists' : 'group failed';
		}
		$payload['username'] = $payload['email']; // sign in with the email instead
		$res                 = kcsso_kc_request( 'POST', '/users', $token, $payload );
		$code                = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	}
	if ( 201 !== $code ) {
		return 'create failed (' . $code . ')';
	}
	$loc = wp_remote_retrieve_header( $res, 'location' );
	$id  = $loc ? basename( $loc ) : '';
	if ( ! $id ) {
		return 'created but no id';
	}
	// The set-password email goes out even if the group could not be set, because a later retry finds the person already
	// there ('exists') and never sends it.
	$grouped = kcsso_after_person_ready( $user, $id, $token );
	$cfg     = kcsso_config();
	$res = kcsso_kc_request(
		'PUT',
		'/users/' . rawurlencode( $id ) . '/execute-actions-email?client_id=' . rawurlencode( $cfg['client_id'] ) . '&redirect_uri=' . rawurlencode( kcsso_callback_url() ) . '&lifespan=604800',
		$token,
		array( 'UPDATE_PASSWORD' )
	);
	if ( is_wp_error( $res ) || 204 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return $grouped ? 'created, set-password email failed' : 'created, group failed';
	}
	return $grouped ? 'created' : 'created, group failed';
}

/** Try now; on failure keep the person in a short retry list (an option, not user meta, so nothing syncs). Returns the result. */
function kcsso_provision_now_or_retry( $user_id ) {
	if ( ! kcsso_provision_configured() ) {
		return 'not configured';
	}
	$result = kcsso_provision_user( $user_id );
	kcsso_log( 'provision user ' . (int) $user_id . ': ' . $result );
	$queue = (array) get_option( 'kcsso_provision_queue', array() );
	if ( in_array( $result, array( 'exists', 'created', 'account not approved', 'no such user' ), true ) ) {
		unset( $queue[ $user_id ] );
	} elseif ( 'created, set-password email failed' === $result || ( 'created, group failed' === $result && ! kcsso_grant_pending( $user_id ) ) ) {
		unset( $queue[ $user_id ] ); // the person exists; sending again could email twice. An administrator can resend from Keycloak.
	} else {
		// Includes a group that could not be set for someone an approver let in: the retry finds the person ('exists') and
		// only sets the group.
		$queue[ $user_id ] = ( $queue[ $user_id ] ?? 0 ) + 1;
		if ( $queue[ $user_id ] > 5 ) {
			unset( $queue[ $user_id ] );
			kcsso_log( 'gave up provisioning user ' . (int) $user_id );
		} elseif ( ! wp_next_scheduled( 'kcsso_provision_retry' ) ) {
			wp_schedule_single_event( time() + 15 * MINUTE_IN_SECONDS, 'kcsso_provision_retry' );
		}
	}
	update_option( 'kcsso_provision_queue', $queue, false );
	return $result;
}

/**
 * People an approver on this site has let in, who still have to be put in the site's Keycloak group (a short list in an
 * option, kept until the group is set, so a retry from WP-Cron still adds them rather than emailing the administrator).
 * kcsso_grant_pending( $id ) asks; kcsso_grant_pending( $id, true|false ) sets or clears.
 */
function kcsso_grant_pending( $user_id, $set = null ) {
	$user_id = (int) $user_id;
	$pending = (array) get_option( 'kcsso_grant_pending', array() );
	if ( null === $set ) {
		return isset( $pending[ $user_id ] );
	}
	if ( $set ) {
		$pending[ $user_id ] = time();
	} else {
		unset( $pending[ $user_id ] );
	}
	update_option( 'kcsso_grant_pending', $pending, false );
	return (bool) $set;
}

/**
 * Let an approved account into this site: make sure the person is in Keycloak (a new person is emailed a link to set a
 * password) and put them in the site's group (KCSSO_ACCESS_GROUP). For an approvals screen, after it has approved the
 * account; call kcsso_grant_pending( $id, true ) before approving if the approval itself runs kcsso_provision_now_or_retry()
 * (Ultimate Member's does), so that run adds the group instead of emailing the administrator.
 * Returns 'created' or 'exists' when the person can sign in, 'not configured' when this site cannot reach Keycloak's admin
 * API, or another result when it will be tried again from WP-Cron.
 */
function kcsso_grant_site_access( $user_id ) {
	$user_id = (int) $user_id;
	if ( ! kcsso_provision_configured() ) {
		return 'not configured';
	}
	kcsso_grant_pending( $user_id, true );
	$result = kcsso_provision_now_or_retry( $user_id );
	if ( in_array( $result, array( 'created', 'exists' ), true ) ) {
		kcsso_grant_pending( $user_id, false );
		// Told by the approver, so the every-15-minutes check must not tell them again.
		$granted             = (array) get_option( 'kcsso_granted', array() );
		$granted[ $user_id ] = time();
		update_option( 'kcsso_granted', $granted, false );
	}
	return $result;
}

/**
 * Email someone Keycloak's link to choose a new password (for an approvals screen's "password reset" button once passwords
 * live in Keycloak). Returns true, or a WP_Error that says why not.
 */
function kcsso_send_password_email( $user_id ) {
	$user = get_userdata( (int) $user_id );
	if ( ! $user || ! $user->user_email ) {
		return new WP_Error( 'kcsso_no_user', 'That account does not exist.' );
	}
	if ( ! kcsso_provision_configured() ) {
		return new WP_Error( 'kcsso_not_configured', 'This site cannot reach the sign-in service to send that email.' );
	}
	$token = kcsso_provision_token();
	if ( ! $token ) {
		return new WP_Error( 'kcsso_no_token', 'The sign-in service did not answer. Please try again in a few minutes.' );
	}
	$res  = kcsso_kc_request( 'GET', '/users?exact=true&email=' . rawurlencode( strtolower( $user->user_email ) ), $token );
	$list = ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	if ( empty( $list[0]['id'] ) ) {
		return new WP_Error( 'kcsso_no_person', 'That person has no sign-in account yet, so there is no password to reset.' );
	}
	$cfg = kcsso_config();
	$res = kcsso_kc_request(
		'PUT',
		'/users/' . rawurlencode( $list[0]['id'] ) . '/execute-actions-email?client_id=' . rawurlencode( $cfg['client_id'] ) . '&redirect_uri=' . rawurlencode( kcsso_callback_url() ) . '&lifespan=86400',
		$token,
		array( 'UPDATE_PASSWORD' )
	);
	if ( is_wp_error( $res ) || 204 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		kcsso_log( 'password email for user ' . (int) $user_id . ' failed' );
		return new WP_Error( 'kcsso_not_sent', 'The password email could not be sent. Please try again.' );
	}
	kcsso_log( 'password email sent for user ' . (int) $user_id );
	return true;
}

add_action(
	'kcsso_provision_retry',
	function () {
		foreach ( array_keys( (array) get_option( 'kcsso_provision_queue', array() ) ) as $user_id ) {
			kcsso_provision_now_or_retry( (int) $user_id );
		}
	}
);

// Ultimate Member: approval by an administrator, by email confirmation, or on the spot at registration.
add_action(
	'um_after_user_status_is_changed',
	function ( $status, $user_id ) {
		if ( 'approved' === $status ) {
			kcsso_provision_now_or_retry( (int) $user_id );
		}
	},
	20,
	2
);
add_action(
	'um_after_user_is_approved',
	function ( $user_id ) {
		kcsso_provision_now_or_retry( (int) $user_id );
	},
	20
);
add_action(
	'um_post_registration_approved_hook',
	function ( $user_id ) {
		kcsso_provision_now_or_retry( (int) $user_id );
	},
	20
);

/**
 * A member who changes their email here (Ultimate Member's account page) would no longer match their Keycloak person and
 * could not sign in. So the change is made in Keycloak too. If Keycloak refuses (the new address belongs to someone else
 * there), it is logged; nothing here blocks the change.
 */
add_action(
	'profile_update',
	function ( $user_id, $old_user ) {
		$user = get_userdata( $user_id );
		if ( ! kcsso_provision_configured() || ! $user || ! $old_user || strtolower( $user->user_email ) === strtolower( $old_user->user_email ) ) {
			return;
		}
		$token = kcsso_provision_token();
		if ( ! $token ) {
			kcsso_log( 'email change for user ' . (int) $user_id . ': no token' );
			return;
		}
		$res  = kcsso_kc_request( 'GET', '/users?exact=true&email=' . rawurlencode( strtolower( $old_user->user_email ) ), $token );
		$list = ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $list[0]['id'] ) ) {
			kcsso_log( 'email change for user ' . (int) $user_id . ': no Keycloak person with the old email' );
			return;
		}
		$person          = $list[0];
		$person['email'] = strtolower( $user->user_email );
		$res             = kcsso_kc_request( 'PUT', '/users/' . rawurlencode( $person['id'] ), $token, $person );
		kcsso_log( 'email change for user ' . (int) $user_id . ': Keycloak answered ' . ( is_wp_error( $res ) ? 'error' : (int) wp_remote_retrieve_response_code( $res ) ) );
	},
	20,
	2
);

/*
 * Telling people when they have been let in. Keycloak sends nothing when an administrator adds someone to a group, so each site
 * looks every 15 minutes at the people it told the administrator about, and emails the ones who are now in the site's group.
 */
add_filter(
	'cron_schedules',
	function ( $schedules ) {
		$schedules['kcsso_15min'] = array( 'interval' => 15 * MINUTE_IN_SECONDS, 'display' => 'Every 15 minutes (Keycloak Sign-in)' );
		return $schedules;
	}
);

add_action(
	'init',
	function () {
		if ( kcsso_provision_configured() && defined( 'KCSSO_ACCESS_GROUP' ) && ! wp_next_scheduled( 'kcsso_access_check' ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'kcsso_15min', 'kcsso_access_check' );
		}
	}
);

add_action(
	'kcsso_access_check',
	function () {
		if ( ! kcsso_provision_configured() || ! defined( 'KCSSO_ACCESS_GROUP' ) ) {
			return;
		}
		$waiting = (array) get_option( 'kcsso_notified', array() );
		$granted = (array) get_option( 'kcsso_granted', array() );
		$token   = $waiting ? kcsso_provision_token() : '';
		if ( ! $token ) {
			return;
		}
		$done = 0;
		foreach ( array_keys( $waiting ) as $user_id ) {
			if ( isset( $granted[ $user_id ] ) || $done >= 20 ) {
				continue;
			}
			$user = get_userdata( (int) $user_id );
			if ( ! $user ) {
				unset( $waiting[ $user_id ] ); // deleted since
				continue;
			}
			$res  = kcsso_kc_request( 'GET', '/users?exact=true&email=' . rawurlencode( strtolower( $user->user_email ) ), $token );
			$list = ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
			if ( empty( $list[0]['id'] ) || ! kcsso_in_site_group( $list[0]['id'], $token ) ) {
				continue;
			}
			$name = trim( $user->first_name . ' ' . $user->last_name ) ?: $user->display_name;
			list( $subject, $body ) = kcsso_granted_message( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $name, home_url( '/' ) );
			if ( wp_mail( $user->user_email, $subject, $body ) ) {
				$granted[ $user_id ] = time();
				++$done;
				kcsso_log( 'told user ' . (int) $user_id . ' they now have access' );
			}
		}
		update_option( 'kcsso_notified', $waiting, false );
		update_option( 'kcsso_granted', $granted, false );
	}
);
