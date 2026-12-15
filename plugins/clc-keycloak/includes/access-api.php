<?php
/**
 * The Keycloak side of a site's Access roles screen (on the conference: the clc-access plugin; it came from church-members on
 * the church): find, make and delete a role's group, and put people in it or take them out. Uses the site's provisioning
 * client (KCSSO_PROVISION_CLIENT_ID), which already manages people and groups in the realm; nothing here needs more power in
 * Keycloak.
 *
 * Each site's provisioning client can change every group in the realm, so this file decides which ones a site may touch, from
 * the site's profile (profile.php). Only two kinds of group, whatever the caller asks:
 *   - THIS site's built-in access role groups (kcsso_builtin_role_groups(); the church's match deploy/keycloak/church_roles.py);
 *   - groups THIS site's screen made: top level, carrying THIS site's attribute (kcsso_access_attr(), e.g. conference-access-role:
 *     the WordPress role they give) AND named with THIS site's prefix (kcsso_access_group_prefix(), e.g. "Conference access: ").
 *     Only these can be deleted.
 * So the pickle can never change a church group or a group the church's screen made, nor the other way round, and no site can
 * change a site access group ("Conference site", "Church site", ...), another site's built-in group (on the conference above all
 * "Church members", which also lets every church member sign in here), another app's group or anything giving the administrator role.
 *
 * Every function returns a WP_Error with a sentence a site admin can read when something fails; details go to the log.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The attribute that marks a group this site's screen made, as before 0.7.0. It follows KCSSO_CLIENT_ID but not the
 * kcsso_site_profile filter (filters may not be added yet when this file loads): call kcsso_access_attr() instead.
 */
if ( ! defined( 'KCSSO_ACCESS_ATTR' ) ) {
	define( 'KCSSO_ACCESS_ATTR', kcsso_site_profile_for( defined( 'KCSSO_CLIENT_ID' ) ? (string) KCSSO_CLIENT_ID : '' )['attribute'] );
}

/** Can this site change groups in Keycloak at all? */
function kcsso_access_ready() {
	return function_exists( 'kcsso_provision_configured' ) && kcsso_provision_configured();
}

function kcsso_access_error( $what, $res = null ) {
	$code = ( null === $res ) ? '' : ( is_wp_error( $res ) ? 'no answer' : (string) wp_remote_retrieve_response_code( $res ) );
	kcsso_log( 'access roles: ' . $what . ( '' !== $code ? ' (' . $code . ')' : '' ) );
	return new WP_Error( 'kcsso_access', 'Keycloak did not accept that just now, so nothing was changed. Please try again in a minute.' );
}

function kcsso_access_token() {
	if ( ! kcsso_access_ready() ) {
		return new WP_Error( 'kcsso_access_off', 'This site is not connected to Keycloak for changing roles, so nothing was changed.' );
	}
	$token = kcsso_provision_token();
	return $token ? $token : kcsso_access_error( 'no token' );
}

function kcsso_access_json( $res ) {
	return json_decode( wp_remote_retrieve_body( $res ), true );
}

/**
 * Is this group one this site's screen may change? Returns 'builtin', 'hub' or ''. $profile is for tests; by default this site's.
 */
function kcsso_access_group_kind( $group, $profile = null ) {
	if ( ! is_array( $group ) || empty( $group['name'] ) || ! is_string( $group['name'] ) ) {
		return '';
	}
	$profile = $profile ? $profile : kcsso_site_profile();
	$name    = $group['name'];
	$path    = (string) ( $group['path'] ?? '/' . $name );
	if ( '/' . $name !== $path ) {
		return ''; // top-level groups only
	}
	if ( kcsso_is_site_group_name( $name ) ) {
		return ''; // never a site access group
	}
	if ( kcsso_is_other_site_builtin_group( $name, (string) ( $profile['key'] ?? '' ) ) ) {
		return ''; // never another site's built-in group ("Church members" lets church members into the conference too)
	}
	if ( in_array( $name, kcsso_builtin_role_groups( $profile ), true ) ) {
		return 'builtin';
	}
	$attrs = ( isset( $group['attributes'] ) && is_array( $group['attributes'] ) ) ? $group['attributes'] : array();
	$own   = kcsso_access_attr( $profile );
	// A group marked for another site (alone or as well) belongs to that site, whatever its name.
	foreach ( kcsso_site_profiles() as $other ) {
		$v = $attrs[ $other['attribute'] ] ?? array();
		if ( $other['attribute'] !== $own && is_array( $v ) && '' !== (string) reset( $v ) ) {
			return '';
		}
	}
	$attr   = $attrs[ $own ] ?? array();
	$role   = is_array( $attr ) ? (string) reset( $attr ) : '';
	$prefix = kcsso_access_group_prefix( $profile );
	if ( '' === $role || 'administrator' === $role || 0 !== strpos( $name, $prefix ) || strlen( $name ) <= strlen( $prefix ) ) {
		return '';
	}
	return 'hub';
}

/**
 * May this site's screen make a group with this name for this WordPress role? True, or a WP_Error saying why not.
 * $profile is for tests; by default this site's.
 */
function kcsso_access_new_group_allowed( $name, $wp_role, $profile = null ) {
	$profile = $profile ? $profile : kcsso_site_profile();
	$name    = (string) $name;
	if ( in_array( $name, kcsso_builtin_role_groups( $profile ), true ) ) {
		return new WP_Error( 'kcsso_access_taken', 'That name belongs to one of the built-in roles.' );
	}
	$group = array(
		'name'       => $name,
		'path'       => '/' . $name,
		'attributes' => array( kcsso_access_attr( $profile ) => array( (string) $wp_role ) ),
	);
	if ( false !== strpos( $name, '/' ) || 'hub' !== kcsso_access_group_kind( $group, $profile ) ) {
		kcsso_log( 'access roles: refused to make a group outside this site\'s access roles' );
		return new WP_Error( 'kcsso_access_refused', sprintf( 'A new access role\'s group name must start with "%s", so nothing was changed.', kcsso_access_group_prefix( $profile ) ) );
	}
	return true;
}

/** The top-level group with exactly this name, or null when there is none. WP_Error when Keycloak could not be asked. */
function kcsso_access_find_group( $name ) {
	$token = kcsso_access_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$res = kcsso_kc_request( 'GET', '/groups?exact=true&briefRepresentation=false&search=' . rawurlencode( $name ), $token );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return kcsso_access_error( 'find group', $res );
	}
	foreach ( (array) kcsso_access_json( $res ) as $g ) {
		if ( ( $g['name'] ?? '' ) === $name && ( $g['path'] ?? '/' . $name ) === '/' . $name ) {
			return $g;
		}
	}
	return null;
}

/** A group by id, but only one this site's screen may change; otherwise a WP_Error. */
function kcsso_access_group( $group_id, $token ) {
	$res = kcsso_kc_request( 'GET', '/groups/' . rawurlencode( $group_id ), $token );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return kcsso_access_error( 'read group', $res );
	}
	$g = kcsso_access_json( $res );
	if ( ! kcsso_access_group_kind( $g ) ) {
		kcsso_log( 'access roles: refused a group that is not an access role group' );
		return new WP_Error( 'kcsso_access_refused', 'That group is not an access role, so it cannot be changed here.' );
	}
	return $g;
}

/**
 * Make the group for a role made on this site's screen. $name is the whole group name and must start with this site's prefix;
 * $wp_role is stored on it in this site's attribute (kcsso_access_attr()).
 * Returns the group's id.
 */
function kcsso_access_create_group( $name, $wp_role ) {
	$token = kcsso_access_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$allowed = kcsso_access_new_group_allowed( $name, $wp_role );
	if ( is_wp_error( $allowed ) ) {
		return $allowed;
	}
	$res  = kcsso_kc_request( 'POST', '/groups', $token, array( 'name' => $name, 'attributes' => array( kcsso_access_attr() => array( (string) $wp_role ) ) ) );
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	if ( 409 === $code ) {
		return new WP_Error( 'kcsso_access_taken', 'Keycloak already has a group with that name. Please choose another name.' );
	}
	if ( 201 !== $code ) {
		return kcsso_access_error( 'create group', $res );
	}
	$loc = (string) wp_remote_retrieve_header( $res, 'location' );
	$id  = $loc ? basename( $loc ) : '';
	if ( '' === $id ) {
		$found = kcsso_access_find_group( $name );
		$id    = is_array( $found ) ? (string) $found['id'] : '';
	}
	return '' !== $id ? $id : kcsso_access_error( 'create group: no id' );
}

/** Delete a group this site's screen made. Built-in groups and anything else are refused. */
function kcsso_access_delete_group( $group_id ) {
	$token = kcsso_access_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$g = kcsso_access_group( $group_id, $token );
	if ( is_wp_error( $g ) ) {
		return $g;
	}
	if ( 'hub' !== kcsso_access_group_kind( $g ) ) {
		return new WP_Error( 'kcsso_access_refused', 'Built-in roles cannot be deleted.' );
	}
	$res = kcsso_kc_request( 'DELETE', '/groups/' . rawurlencode( $group_id ), $token );
	if ( is_wp_error( $res ) || 204 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return kcsso_access_error( 'delete group', $res );
	}
	return true;
}

/** Who is in the group: lowercased email => Keycloak person id. */
function kcsso_access_group_members( $group_id ) {
	$token = kcsso_access_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$g = kcsso_access_group( $group_id, $token );
	if ( is_wp_error( $g ) ) {
		return $g;
	}
	$out   = array();
	$first = 0;
	do {
		$res = kcsso_kc_request( 'GET', '/groups/' . rawurlencode( $group_id ) . '/members?briefRepresentation=true&max=200&first=' . $first, $token );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return kcsso_access_error( 'list members', $res );
		}
		$page = (array) kcsso_access_json( $res );
		foreach ( $page as $person ) {
			if ( ! empty( $person['email'] ) && ! empty( $person['id'] ) ) {
				$out[ strtolower( $person['email'] ) ] = (string) $person['id'];
			}
		}
		$first += 200;
	} while ( 200 === count( $page ) && $first < 5000 );
	return $out;
}

/** The Keycloak person with this email: their id, '' when there is none. */
function kcsso_access_person( $email ) {
	$token = kcsso_access_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$res = kcsso_kc_request( 'GET', '/users?exact=true&briefRepresentation=true&email=' . rawurlencode( strtolower( (string) $email ) ), $token );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return kcsso_access_error( 'find person', $res );
	}
	$list = (array) kcsso_access_json( $res );
	return empty( $list[0]['id'] ) ? '' : (string) $list[0]['id'];
}

/** Put the person in the group ($in true) or take them out. Doing what is already so is fine. */
function kcsso_access_set_member( $group_id, $person_id, $in ) {
	$token = kcsso_access_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$g = kcsso_access_group( $group_id, $token );
	if ( is_wp_error( $g ) ) {
		return $g;
	}
	$res  = kcsso_kc_request( $in ? 'PUT' : 'DELETE', '/users/' . rawurlencode( $person_id ) . '/groups/' . rawurlencode( $group_id ), $token );
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	if ( 204 !== $code && ! ( ! $in && 404 === $code ) ) {
		return kcsso_access_error( $in ? 'add to group' : 'remove from group', $res );
	}
	return true;
}
