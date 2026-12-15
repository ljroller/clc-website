<?php
/**
 * Which site this is (keycloak-sso 0.7.0). The plugin came from the church, softball and pickle sites; each has its own
 * built-in access roles and its own way of marking the Keycloak groups its Access roles screen makes. The site's client id
 * (KCSSO_CLIENT_ID) picks the profile. In this copy (clc-keycloak, the conference's) any client id we do not know gets the
 * CONFERENCE's profile, not the church's. The other sites' profiles stay so their site groups ("Church site", ...) and their
 * groups are recognised and never treated as conference roles.
 *
 * A profile:
 *   key             conference | church | pickle | softball
 *   builtin_groups  WordPress role => Keycloak group for the site's built-in access roles. The Keycloak client role on the site's
 *                   client has the same name as the WordPress role (deploy/keycloak/church_roles.py for the church,
 *                   pickle_roles.py for the pickle, softball_roles.py for softball; softball's from 0.8.0).
 *   attribute       the group attribute that marks a group made on this site's Access roles screen (value: the WordPress role)
 *   group_prefix    every group made on that screen starts with this
 *   site_group      the Keycloak group that lets people into the site (KCSSO_ACCESS_GROUP, when set, wins for wording)
 *   site_word       how the site is named in sentences ("church")
 *
 * The filter kcsso_site_profile( $profile, $client_id ) can change it; whatever it returns is checked and filled in from the
 * client id's own profile.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Every profile we know, by key. */
function kcsso_site_profiles() {
	return array(
		'conference' => array(
			'key'            => 'conference',
			'builtin_groups' => array(
				'clc_conference-admin' => 'Conference admins',
			),
			'attribute'      => 'conference-access-role',
			'group_prefix'   => 'Conference access: ',
			'site_group'     => 'Conference site',
			'site_word'      => 'conference',
		),
		'church'     => array(
			'key'            => 'church',
			'builtin_groups' => array(
				'um_church-member'      => 'Church members',
				'um_conference-members' => 'Church conference members',
				'um_church-admin'       => 'Church admins',
				'um_church-head-slug'   => 'Church head slug',
				'um_church-head-scrub'  => 'Church head scrub',
			),
			'attribute'      => 'church-access-role',
			'group_prefix'   => 'Church access: ',
			'site_group'     => 'Church site',
			'site_word'      => 'church',
		),
		'pickle'     => array(
			'key'            => 'pickle',
			'builtin_groups' => array(
				'pap_host'  => 'Pickle hosts',
				'um_brewer' => 'Pickle brewers',
			),
			'attribute'      => 'pickle-access-role',
			'group_prefix'   => 'Pickle access: ',
			'site_group'     => 'Pickle site',
			'site_word'      => 'pickle',
		),
		'softball'   => array(
			'key'            => 'softball',
			'builtin_groups' => array(
				'sball_league_manager' => 'Softball league managers',
				'sball_team_manager'   => 'Softball team managers',
				'sball_scorekeeper'    => 'Softball scorekeepers',
				'sball_player_role'    => 'Softball players',
			),
			'attribute'      => 'softball-access-role',
			'group_prefix'   => 'Softball access: ',
			'site_group'     => 'Softball site',
			'site_word'      => 'softball',
		),
	);
}

/** The profile for a Keycloak client id, before the filter. Unknown ids get the conference's (this is the conference's copy). */
function kcsso_site_profile_for( $client_id ) {
	$keys     = array(
		'clc-conference'   => 'conference',
		'stlukes-clc'      => 'church',
		'partyatthepickle' => 'pickle',
		'slushsoftball'    => 'softball',
	);
	$profiles = kcsso_site_profiles();
	return $profiles[ $keys[ (string) $client_id ] ?? 'conference' ];
}

/**
 * Make a profile safe to use: every field present and of the right type, missing or broken fields taken from $base, and
 * no built-in group that would give the administrator role.
 */
function kcsso_site_profile_clean( $profile, $base ) {
	$profile = is_array( $profile ) ? $profile : array();
	$out     = $base;
	foreach ( array( 'key', 'attribute', 'group_prefix', 'site_group', 'site_word' ) as $field ) {
		if ( isset( $profile[ $field ] ) && is_string( $profile[ $field ] ) && '' !== trim( $profile[ $field ] ) ) {
			$out[ $field ] = $profile[ $field ];
		}
	}
	if ( isset( $profile['builtin_groups'] ) && is_array( $profile['builtin_groups'] ) ) {
		$out['builtin_groups'] = $profile['builtin_groups'];
	}
	$groups = array();
	foreach ( (array) $out['builtin_groups'] as $role => $group ) {
		if ( is_string( $role ) && is_string( $group ) && '' !== $role && '' !== $group && 'administrator' !== $role ) {
			$groups[ $role ] = $group;
		}
	}
	$out['builtin_groups'] = $groups;
	return $out;
}

/** This site's profile, from KCSSO_CLIENT_ID and the kcsso_site_profile filter. */
function kcsso_site_profile() {
	$client_id = defined( 'KCSSO_CLIENT_ID' ) ? (string) KCSSO_CLIENT_ID : '';
	$base      = kcsso_site_profile_for( $client_id );
	return kcsso_site_profile_clean( apply_filters( 'kcsso_site_profile', $base, $client_id ), $base );
}

/** WordPress role => Keycloak group for this site's built-in access roles. */
function kcsso_builtin_role_groups( $profile = null ) {
	$profile = $profile ? $profile : kcsso_site_profile();
	return $profile['builtin_groups'];
}

/** This site's built-in access roles for role sync: the Keycloak client role and the WordPress role have the same name. */
function kcsso_default_role_map( $profile = null ) {
	$roles = array_keys( kcsso_builtin_role_groups( $profile ) );
	return $roles ? array_combine( $roles, $roles ) : array();
}

/** The attribute that marks a group made on this site's Access roles screen (KCSSO_ACCESS_ATTR is the same, without the filter). */
function kcsso_access_attr( $profile = null ) {
	$profile = $profile ? $profile : kcsso_site_profile();
	return $profile['attribute'];
}

/** The start of every group name made on this site's Access roles screen ("Conference access: "). */
function kcsso_access_group_prefix( $profile = null ) {
	$profile = $profile ? $profile : kcsso_site_profile();
	return $profile['group_prefix'];
}

/** The Keycloak group that lets people into this site: KCSSO_ACCESS_GROUP when set, otherwise the profile's. */
function kcsso_site_group_name( $profile = null ) {
	if ( defined( 'KCSSO_ACCESS_GROUP' ) && '' !== (string) KCSSO_ACCESS_GROUP ) {
		return (string) KCSSO_ACCESS_GROUP;
	}
	$profile = $profile ? $profile : kcsso_site_profile();
	return $profile['site_group'];
}

/**
 * Is this the name of a group that lets people into a site ("Conference site", "Church site", "Pickle site", KCSSO_ACCESS_GROUP, or any name
 * without a colon that ends in "site")? Those are never access roles, whatever a filter says.
 */
function kcsso_is_site_group_name( $name ) {
	$name  = trim( (string) $name );
	$sites = array();
	foreach ( kcsso_site_profiles() as $p ) {
		$sites[] = strtolower( $p['site_group'] );
	}
	if ( defined( 'KCSSO_ACCESS_GROUP' ) && '' !== (string) KCSSO_ACCESS_GROUP ) {
		$sites[] = strtolower( trim( (string) KCSSO_ACCESS_GROUP ) );
	}
	if ( in_array( strtolower( $name ), $sites, true ) ) {
		return true;
	}
	return false === strpos( $name, ':' ) && 1 === preg_match( '/(^|\s)site$/i', $name );
}

/**
 * Is this the name of another site's built-in access role group ("Church members", "Pickle hosts", ...)? $own_key is the key of
 * the profile asking. Such a group belongs to that site (on the conference, "Church members" also lets every church member sign
 * in here), so the conference's Access roles screen may never change it, whatever a filter says (clc-keycloak 1.0.0).
 */
function kcsso_is_other_site_builtin_group( $name, $own_key ) {
	$name = (string) $name;
	foreach ( kcsso_site_profiles() as $key => $p ) {
		if ( $key !== $own_key && in_array( $name, $p['builtin_groups'], true ) ) {
			return true;
		}
	}
	return false;
}
