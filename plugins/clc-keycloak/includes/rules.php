<?php
/**
 * Small decisions the sign-in code makes, kept free of WordPress so they can be tested
 * (tests/php/clc-keycloak/run.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Once the login pages belong to Keycloak, a password typed into any WordPress form (the softball
 * box, Ultimate Member's form, wp-login.php) must not sign anyone in, or old WordPress passwords would
 * stay valid and Keycloak password changes would change nothing. Administrators are the way back in
 * if Keycloak is down (/wp-login.php?local=1). Application passwords, REST and XML-RPC are not logins by form.
 */
function kcsso_password_login_blocked( $replace_login, $is_api_request, $user_is_administrator ) {
	return $replace_login && ! $is_api_request && ! $user_is_administrator;
}

/** A WordPress username Keycloak will take as a username: letters, digits and . _ @ + -, single spaces inside, 3 or more characters. */
function kcsso_username_allowed( $name ) {
	return strlen( $name ) >= 3 && 1 === preg_match( '/^[A-Za-z0-9._@+-]([A-Za-z0-9._@+ -]*[A-Za-z0-9._@+-])?$/', $name );
}

/**
 * The record Keycloak is sent when a person is created there. The username is their WordPress username when Keycloak
 * will take it (so they can sign in with it as before, in any letter case), otherwise their email.
 */
function kcsso_keycloak_user_payload( $email, $first, $last, $display_name, $login = '' ) {
	$email = strtolower( trim( $email ) );
	$login = trim( (string) $login );
	$first = trim( (string) $first );
	$last  = trim( (string) $last );
	if ( '' === $first && '' === $last ) {
		$parts = preg_split( '/\s+/', trim( (string) $display_name ), 2 );
		$first = (string) ( $parts[0] ?? '' );
		$last  = (string) ( $parts[1] ?? '' );
	}
	// Keycloak 26 refuses to sign in anyone without a first and last name.
	if ( '' === $first ) {
		$first = strstr( $email, '@', true ) ?: $email;
	}
	if ( '' === $last ) {
		$last = '-';
	}
	return array(
		'username'      => kcsso_username_allowed( $login ) ? strtolower( $login ) : $email,
		'email'         => $email,
		'firstName'     => $first,
		'lastName'      => $last,
		'enabled'       => true,
		'emailVerified' => true, // only approved accounts get here, and the set-password link goes to this address
	);
}

/**
 * Does the sign-in token say this person may use this site? Keycloak puts the person's roles on the site's client in the token
 * field kcsso_roles; the role `access` comes from membership of the site's group (deploy/keycloak/site-access.py).
 */
function kcsso_has_access_role( $claims, $role = 'access' ) {
	$roles = is_array( $claims ) ? ( $claims['kcsso_roles'] ?? array() ) : array();
	return is_array( $roles ) && in_array( $role, $roles, true );
}

/**
 * The email an administrator gets when someone is waiting to be let into a site. Who may use which site is decided in Keycloak, so the
 * administrator opens the person there and joins them to the site's group.
 */
function kcsso_waiting_message( $site_name, $person_name, $person_email, $group_name, $keycloak_url ) {
	$subject = sprintf( '%s: someone is waiting for access', $site_name );
	$body    = sprintf(
		"%1\$s (%2\$s) has registered or asked for access to %3\$s and is waiting.\n\nTo let them in: open their page in Keycloak, click the Groups tab, choose Join Group and pick \"%4\$s\".\n\n%5\$s\n\nIf you do not want them to have access, do nothing: they cannot sign in to this site until they are in that group.",
		$person_name,
		$person_email,
		$site_name,
		$group_name,
		$keycloak_url
	);
	return array( $subject, $body );
}

/** The email to a person when an administrator has let them into a site (the same on all three sites). */
function kcsso_granted_message( $site_name, $person_name, $site_url ) {
	$subject = sprintf( 'You now have access to %s', $site_name );
	$body    = sprintf(
		"Hi %1\$s,\n\nAn administrator has given you access to %2\$s.\n\nSign in here: %3\$s\n\nUse your email address (or username) and the password you set up, then the code from your authenticator app. If you have not set up a password for your sign-in account yet, look for the email with the link to do it.\n\nIf you did not ask for this, you can ignore this email.",
		$person_name,
		$site_name,
		$site_url
	);
	return array( $subject, $body );
}

/**
 * Role sync: what a sign-in would change in a person's access roles on this site. Keycloak decides them (a client role per
 * WordPress role, given by a group; on the conference clc_conference-admin from "Conference admins") and puts them in the token
 * field kcsso_roles.
 *   $claims    the verified ID token's claims
 *   $current   the WordPress roles the person holds now
 *   $map       Keycloak client role => WordPress role, only roles that exist on this site (empty: sync is not used here);
 *              a key 'group:<name>' instead matches a Keycloak group the person is in (the token's kcsso_groups field)
 *   $is_admin  administrators are never touched, so the emergency administrator login keeps working
 * Roles outside the map (editor, subscriber, other plugins' roles) are never added or removed. A token without the kcsso_roles
 * field changes nothing (it also means the person has no role at all on this site's client, not even site access). If taking
 * roles away would leave the person with no role, $fallback is added so the account stays usable.
 * Returns array( 'status' => inactive | admin | no_roles_in_token | match | change, 'add' => [...], 'remove' => [...] ).
 */
function kcsso_role_sync_plan( $claims, $current, $map, $is_admin, $fallback = 'subscriber' ) {
	$out = array( 'status' => 'match', 'add' => array(), 'remove' => array() );
	if ( ! $map ) {
		$out['status'] = 'inactive';
		return $out;
	}
	if ( $is_admin ) {
		$out['status'] = 'admin';
		return $out;
	}
	if ( ! is_array( $claims ) || ! isset( $claims['kcsso_roles'] ) || ! is_array( $claims['kcsso_roles'] ) ) {
		$out['status'] = 'no_roles_in_token';
		return $out;
	}
	$current = array_values( array_map( 'strval', (array) $current ) );
	$desired = array();
	foreach ( $claims['kcsso_roles'] as $kc_role ) {
		if ( is_string( $kc_role ) && 0 !== strpos( $kc_role, 'group:' ) && isset( $map[ $kc_role ] ) ) {
			$desired[] = $map[ $kc_role ];
		}
	}
	// Roles made on the Church admin hub's Access roles screen are given by a Keycloak group alone; the token lists the person's
	// groups in kcsso_groups and the map names them 'group:<group name>'. A token without kcsso_groups (the realm's "kcsso groups"
	// mapper not applied yet) says nothing about those roles, so they are left exactly as they are.
	if ( isset( $claims['kcsso_groups'] ) && is_array( $claims['kcsso_groups'] ) ) {
		foreach ( $claims['kcsso_groups'] as $group ) {
			$key = is_string( $group ) ? 'group:' . ltrim( $group, '/' ) : '';
			if ( '' !== $key && isset( $map[ $key ] ) ) {
				$desired[] = $map[ $key ];
			}
		}
	} else {
		foreach ( array_keys( $map ) as $key ) {
			if ( 0 === strpos( (string) $key, 'group:' ) ) {
				unset( $map[ $key ] );
			}
		}
	}
	$desired = array_values( array_unique( $desired ) );
	$managed = array_values( array_unique( array_values( $map ) ) );
	$add     = array_values( array_diff( $desired, $current ) );
	$remove  = array_values( array_diff( array_intersect( $current, $managed ), $desired ) );
	if ( ! $add && ! $remove ) {
		return $out;
	}
	$after = array_merge( array_diff( $current, $remove ), $add );
	if ( ! $after && '' !== (string) $fallback ) {
		$add[] = (string) $fallback;
	}
	sort( $add );
	sort( $remove );
	return array( 'status' => 'change', 'add' => $add, 'remove' => $remove );
}

/*
 * ---- Accounts made at first sign-in (clc-keycloak 1.0.0; the WordPress side is in create-users.php). ----
 */

/**
 * May this sign-in make a WordPress account for the person? Only when the site requires access (KCSSO_REQUIRE_ACCESS) AND is
 * told to make accounts (KCSSO_CREATE_USERS), the token has a verified email and the `access` role on this site's client, and
 * no account here has that email yet. With KCSSO_REQUIRE_ACCESS off nobody's access is checked, so no account is ever made.
 */
function kcsso_may_create_local_user( $create_users, $require_access, $claims, $account_exists ) {
	if ( $account_exists || true !== (bool) $create_users || true !== (bool) $require_access || ! is_array( $claims ) ) {
		return false;
	}
	$email = isset( $claims['email'] ) && is_string( $claims['email'] ) ? trim( $claims['email'] ) : '';
	if ( '' === $email || false === strpos( $email, '@' ) || true !== ( $claims['email_verified'] ?? false ) ) {
		return false;
	}
	return kcsso_has_access_role( $claims );
}

/** The Keycloak person (as the Admin API names the fields) from a verified ID token's claims, for kcsso_create_local_user(). */
function kcsso_person_from_claims( $claims ) {
	$claims = is_array( $claims ) ? $claims : array();
	$text   = function ( $key ) use ( $claims ) {
		return isset( $claims[ $key ] ) && is_string( $claims[ $key ] ) ? trim( $claims[ $key ] ) : '';
	};
	return array(
		'id'            => $text( 'sub' ),
		'email'         => $text( 'email' ),
		'emailVerified' => true === ( $claims['email_verified'] ?? false ),
		'firstName'     => $text( 'given_name' ),
		'lastName'      => $text( 'family_name' ),
		'username'      => $text( 'preferred_username' ),
	);
}

/**
 * A name cut down to what WordPress keeps in a username (sanitize_user() with $strict: letters, digits, space _ . - @), lower
 * case, single spaces, at most 50 characters so a "-NN" still fits in WordPress's 60.
 */
function kcsso_clean_username( $name ) {
	$name = strtolower( trim( (string) $name ) );
	$name = (string) preg_replace( '/[^a-z0-9 _.@-]/', '', $name );
	$name = trim( (string) preg_replace( '/\s+/', ' ', $name ) );
	return trim( substr( $name, 0, 50 ) );
}

/**
 * The username a new account starts from: the person's Keycloak username, else the part of their email before the @ (also when
 * the Keycloak username is itself an email address, so the address is not used as their login here), else "member".
 */
function kcsso_local_username_base( $keycloak_username, $email ) {
	$name = false === strpos( (string) $keycloak_username, '@' ) ? kcsso_clean_username( $keycloak_username ) : '';
	if ( '' === $name ) {
		$at   = strpos( (string) $email, '@' );
		$name = kcsso_clean_username( false === $at ? '' : substr( (string) $email, 0, $at ) );
	}
	return '' === $name ? 'member' : $name;
}

/**
 * A username nobody has: the base (kcsso_local_username_base()), then base-2, base-3, ... $is_taken( $name ) says whether a name
 * is taken or cannot be used. '' when none is free within $max tries.
 */
function kcsso_local_username_choice( $keycloak_username, $email, callable $is_taken, $max = 500 ) {
	$base = kcsso_local_username_base( $keycloak_username, $email );
	for ( $n = 1; $n <= $max; $n++ ) {
		$name = 1 === $n ? $base : $base . '-' . $n;
		if ( ! $is_taken( $name ) ) {
			return $name;
		}
	}
	return '';
}

/**
 * May an account made by sign-in (or by the Access roles screen) be given this role? Never administrator, nor any role with
 * powers over the site, its users or its code. $caps is the role's capabilities (name => granted).
 */
function kcsso_local_role_allowed( $role, $caps ) {
	if ( '' === (string) $role || 'administrator' === (string) $role ) {
		return false;
	}
	$powerful = array( 'manage_options', 'promote_users', 'create_users', 'edit_users', 'delete_users', 'list_users', 'activate_plugins', 'install_plugins', 'edit_plugins', 'update_plugins', 'delete_plugins', 'switch_themes', 'edit_themes', 'install_themes', 'update_core', 'unfiltered_upload', 'manage_network', 'manage_sites', 'manage_network_users' );
	foreach ( (array) $caps as $cap => $granted ) {
		if ( $granted && in_array( (string) $cap, $powerful, true ) ) {
			return false;
		}
	}
	return true;
}

/** Does a list of Keycloak role records (the Admin API's role-mappings answer) include the role with this name? */
function kcsso_role_list_has( $roles, $name = 'access' ) {
	foreach ( is_array( $roles ) ? $roles : array() as $role ) {
		if ( is_array( $role ) && isset( $role['name'] ) && $name === $role['name'] ) {
			return true;
		}
	}
	return false;
}
