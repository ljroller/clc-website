<?php
/**
 * Accounts made from Keycloak (clc-keycloak 1.0.0; not in keycloak-sso 0.8.0).
 *
 * On the conference site every member of every congregation may sign in, so people arrive who have no WordPress account here
 * yet. With KCSSO_CREATE_USERS and KCSSO_REQUIRE_ACCESS both on, the sign-in step (flow.php) makes one for someone Keycloak lets
 * in (the `access` role on this site's client). The Access roles screen (the clc-access plugin) uses the same function to make
 * an account for an officer before giving them a role, and asks kcsso_person_has_site_access() whether that person may sign in.
 *
 *   kcsso_create_local_user( array $person, $created_by = 'access-screen' ): WP_User|WP_Error
 *   kcsso_person_has_site_access( $keycloak_person_id ): true|false|WP_Error
 *
 * The decisions that need no WordPress (may an account be made, which username, which role is too powerful) are in rules.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Make a WordPress account for a Keycloak person.
 *
 * $person is the Keycloak person as the Admin API gives it: id, email, emailVerified, firstName, lastName, username.
 * $created_by is stored in the user meta kcsso_created: 'sign-in' (made at first sign-in) or 'access-screen' (the default, for
 * the Access roles screen).
 *
 * Refuses (WP_Error) a person with no email or an unverified one, an email that an account here already has (code
 * 'kcsso_exists', with that account's user id as the error data), and a default role that would make an administrator.
 * The account gets the site's default role (subscriber), a long random password nobody knows (people sign in through Keycloak),
 * first, last and display name, a username nobody has, and the user meta kcsso_created and kcsso_keycloak_id. WordPress sends no
 * email. Fires do_action( 'kcsso_local_user_created', $user_id, $person ).
 */
function kcsso_create_local_user( array $person, $created_by = 'access-screen' ) {
	$created_by = 'sign-in' === $created_by ? 'sign-in' : 'access-screen';
	$email      = sanitize_email( isset( $person['email'] ) && is_string( $person['email'] ) ? trim( $person['email'] ) : '' );
	if ( '' === $email || ! is_email( $email ) ) {
		return new WP_Error( 'kcsso_no_email', 'That person has no email address in their sign-in account, so no account can be made here.' );
	}
	if ( true !== ( $person['emailVerified'] ?? false ) ) {
		return new WP_Error( 'kcsso_unverified', 'That person has not confirmed the email address in their sign-in account yet, so no account can be made here.' );
	}
	$existing = email_exists( $email );
	if ( $existing ) {
		return new WP_Error( 'kcsso_exists', 'There is already an account here with that email address.', (int) $existing );
	}

	// The site's default role for new accounts, never one with administrator powers.
	$role = (string) get_option( 'default_role', 'subscriber' );
	if ( '' === $role || ! get_role( $role ) ) {
		$role = 'subscriber';
	}
	$role_obj = get_role( $role );
	if ( ! $role_obj || ! kcsso_local_role_allowed( $role, (array) $role_obj->capabilities ) ) {
		kcsso_log( 'refused to make an account: the default role is missing or too powerful' );
		return new WP_Error( 'kcsso_role_refused', 'The site\'s role for new accounts has administrator powers or does not exist, so no account was made. An administrator can check it under Settings > General.' );
	}

	$login = kcsso_local_username_choice(
		isset( $person['username'] ) && is_string( $person['username'] ) ? $person['username'] : '',
		$email,
		'kcsso_local_username_taken'
	);
	if ( '' === $login ) {
		return new WP_Error( 'kcsso_no_username', 'No free username could be found for that person, so no account was made.' );
	}

	$first   = sanitize_text_field( isset( $person['firstName'] ) && is_string( $person['firstName'] ) ? $person['firstName'] : '' );
	$last    = sanitize_text_field( isset( $person['lastName'] ) && is_string( $person['lastName'] ) ? $person['lastName'] : '' );
	$last    = '-' === $last ? '' : $last; // what keycloak-sso sends Keycloak when it has no last name
	$display = trim( $first . ' ' . $last );
	$user_id = wp_insert_user(
		array(
			'user_login'   => $login,
			'user_pass'    => wp_generate_password( 64, true, true ),
			'user_email'   => $email,
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => '' !== $display ? $display : $login,
			'nickname'     => '' !== $first ? $first : $login,
			'role'         => $role,
		)
	);
	if ( is_wp_error( $user_id ) ) {
		if ( 'existing_user_email' === $user_id->get_error_code() ) { // made a moment ago by another request
			return new WP_Error( 'kcsso_exists', 'There is already an account here with that email address.', (int) email_exists( $email ) );
		}
		kcsso_log( 'could not make an account: ' . $user_id->get_error_code() );
		return new WP_Error( 'kcsso_not_made', 'The account could not be made just now. Please try again.' );
	}
	$user_id = (int) $user_id;

	update_user_meta( $user_id, 'kcsso_created', $created_by );
	$kc_id = isset( $person['id'] ) && is_string( $person['id'] ) ? trim( $person['id'] ) : '';
	if ( '' !== $kc_id && 1 === preg_match( '/^[A-Za-z0-9-]+$/', $kc_id ) ) {
		update_user_meta( $user_id, 'kcsso_keycloak_id', $kc_id );
	}
	kcsso_log( 'made account ' . $user_id . ' (' . $created_by . ')' );
	do_action( 'kcsso_local_user_created', $user_id, $person );

	$user = get_userdata( $user_id );
	return $user instanceof WP_User ? $user : new WP_Error( 'kcsso_not_made', 'The account could not be made just now. Please try again.' );
}

/** Is this username taken here, or one WordPress would not take as it is? (for kcsso_local_username_choice()) */
function kcsso_local_username_taken( $name ) {
	if ( sanitize_user( $name, true ) !== $name || ! validate_username( $name ) || username_exists( $name ) ) {
		return true;
	}
	$illegal = array_map( 'strtolower', (array) apply_filters( 'illegal_user_logins', array() ) );
	return in_array( strtolower( $name ), $illegal, true );
}

/**
 * The Keycloak id (UUID) of this site's sign-in client (KCSSO_CLIENT_ID), which the Admin API's role-mapping addresses need.
 * KCSSO_CLIENT_UUID when set; otherwise looked up once through the helper client and kept in the option kcsso_client_uuid.
 * Looking it up needs realm-management query-clients (or view-clients) on the helper client; without it, set KCSSO_CLIENT_UUID.
 */
function kcsso_client_uuid( $token ) {
	if ( defined( 'KCSSO_CLIENT_UUID' ) && '' !== (string) KCSSO_CLIENT_UUID ) {
		return (string) KCSSO_CLIENT_UUID;
	}
	$cfg    = kcsso_config();
	$cached = get_option( 'kcsso_client_uuid' );
	if ( is_array( $cached ) && ( $cached['client_id'] ?? '' ) === $cfg['client_id'] && ! empty( $cached['id'] ) ) {
		return (string) $cached['id'];
	}
	$res = kcsso_kc_request( 'GET', '/clients?search=false&clientId=' . rawurlencode( $cfg['client_id'] ), $token );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return kcsso_access_error( 'look up this site\'s client (the helper client needs query-clients, or set KCSSO_CLIENT_UUID)', $res );
	}
	foreach ( (array) json_decode( wp_remote_retrieve_body( $res ), true ) as $client ) {
		if ( is_array( $client ) && ( $client['clientId'] ?? '' ) === $cfg['client_id'] && ! empty( $client['id'] ) && is_string( $client['id'] ) ) {
			update_option( 'kcsso_client_uuid', array( 'client_id' => $cfg['client_id'], 'id' => $client['id'] ), false );
			return $client['id'];
		}
	}
	return kcsso_access_error( 'this site\'s client was not found' );
}

/**
 * May this Keycloak person sign in to this site? True when their effective (composite) roles on this site's client
 * (KCSSO_CLIENT_ID) include `access`, which they get from a congregation's members group, "Conference site" or
 * "Conference admins". Asked through the helper client (Admin API GET /users/{id}/role-mappings/clients/{client}/composite).
 * WP_Error when Keycloak could not be asked.
 */
function kcsso_person_has_site_access( $keycloak_person_id ) {
	$id = trim( (string) $keycloak_person_id );
	if ( '' === $id || 1 !== preg_match( '/^[A-Za-z0-9-]+$/', $id ) ) {
		return new WP_Error( 'kcsso_access', 'That is not a sign-in account, so its access could not be checked.' );
	}
	$token = kcsso_access_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$client = kcsso_client_uuid( $token );
	if ( is_wp_error( $client ) ) {
		return $client;
	}
	$res  = kcsso_kc_request( 'GET', '/users/' . rawurlencode( $id ) . '/role-mappings/clients/' . rawurlencode( $client ) . '/composite', $token );
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	if ( 404 === $code ) {
		delete_option( 'kcsso_client_uuid' ); // the person is gone, or the client was made again with a new id
	}
	if ( 200 !== $code ) {
		return kcsso_access_error( 'read a person\'s roles on this site\'s client', $res );
	}
	return kcsso_role_list_has( json_decode( wp_remote_retrieve_body( $res ), true ), 'access' );
}
