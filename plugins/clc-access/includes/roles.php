<?php
/**
 * Access roles: what exists, who holds what, and the changes the screen makes. The port of the pickle site's Access roles
 * tab (pap-events includes/access-roles.php) for the conference.
 *
 * Each access role is a WordPress role and a Keycloak group:
 *   - built in: Conference admin (clc_conference-admin, group "Conference admins"), from clc-keycloak's conference profile;
 *   - made here: WordPress role conference_<slug> and a top-level Keycloak group "Conference access: <Name>" carrying the
 *     attribute conference-access-role (made by kcsso_access_create_group(), which checks all of that). Its powers are the
 *     ones ticked, from clc_access_power_list() only. The list is the option clc_access_roles.
 * Giving or taking a role changes the Keycloak group and the WordPress role together, so it works at once and role sync
 * finds them matching at the next sign-in. The Keycloak calls are clc-keycloak's kcsso_* functions.
 *
 * @package CLC_Access
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ who */

/** @return bool May make, delete and change roles, and give or take any role. */
function clc_access_can_manage() {
	return is_user_logged_in() && current_user_can( CLC_ACCESS_CAP_MANAGE );
}

/** @return bool May give or take roles made here. */
function clc_access_can_assign() {
	return is_user_logged_in() && current_user_can( CLC_ACCESS_CAP_ASSIGN );
}

/** @return bool May open the screen. */
function clc_access_can_open() {
	return clc_access_may_open( clc_access_can_manage(), clc_access_can_assign() );
}

/* ---------------------------------------------------------- connection */

/**
 * Why roles cannot be changed from here right now, or '' when they can.
 *
 * @return string
 */
function clc_access_not_ready_reason() {
	$needed = array(
		'kcsso_access_ready', 'kcsso_access_group_prefix', 'kcsso_access_token', 'kcsso_kc_request', 'kcsso_access_create_group',
		'kcsso_access_delete_group', 'kcsso_access_find_group', 'kcsso_access_group_members', 'kcsso_access_person',
		'kcsso_access_set_member', 'kcsso_person_has_site_access', 'kcsso_create_local_user',
	);
	foreach ( $needed as $fn ) {
		if ( ! function_exists( $fn ) ) {
			return 'The sign-in plugin (CLC Keycloak 1.0.0 or later) is not active on this site.';
		}
	}
	if ( CLC_ACCESS_GROUP_PREFIX !== kcsso_access_group_prefix() ) {
		return 'The sign-in plugin is not set up as the conference site (KCSSO_CLIENT_ID in wp-config.php should be clc-conference).';
	}
	if ( ! kcsso_access_ready() ) {
		return 'wp-config.php has no KCSSO_PROVISION_CLIENT_ID and KCSSO_PROVISION_CLIENT_SECRET, which this screen uses to change groups in Keycloak.';
	}
	return '';
}

/** @return bool Can roles be changed from here? */
function clc_access_ready() {
	static $ready = null;
	if ( null === $ready ) {
		$ready = '' === clc_access_not_ready_reason();
	}
	return $ready;
}

function clc_access_off_error() {
	return new WP_Error( 'clc_access_off', 'This site is not connected to Keycloak for changing roles, so nothing was changed.' );
}

/* ---------------------------------------------------------------- roles */

/** @return string The Keycloak group of Conference admin. */
function clc_access_builtin_group() {
	if ( function_exists( 'kcsso_builtin_role_groups' ) && function_exists( 'kcsso_access_group_prefix' ) && CLC_ACCESS_GROUP_PREFIX === kcsso_access_group_prefix() ) {
		$groups = (array) kcsso_builtin_role_groups();
		if ( ! empty( $groups[ CLC_ACCESS_ADMIN_ROLE ] ) ) {
			return (string) $groups[ CLC_ACCESS_ADMIN_ROLE ];
		}
	}
	return 'Conference admins';
}

/**
 * The roles made here whose WordPress role still exists.
 *
 * @return array<string,array>
 */
function clc_access_made() {
	$made = get_option( CLC_ACCESS_OPTION, array() );
	$out  = array();
	foreach ( is_array( $made ) ? $made : array() as $role => $info ) {
		if ( is_array( $info ) && clc_access_is_made_role_name( $role ) && get_role( $role ) ) {
			$out[ $role ] = $info;
		}
	}
	return $out;
}

/**
 * Every access role: Conference admin first, then the made ones by name. Each: role, label, group, group_id ('' when
 * looked up by name), builtin, count.
 *
 * @return array<string,array>
 */
function clc_access_roles() {
	$out = array();
	if ( get_role( CLC_ACCESS_ADMIN_ROLE ) ) {
		$out[ CLC_ACCESS_ADMIN_ROLE ] = array(
			'role'     => CLC_ACCESS_ADMIN_ROLE,
			'label'    => 'Conference admin',
			'group'    => clc_access_builtin_group(),
			'group_id' => '',
			'builtin'  => true,
		);
	}
	$made = clc_access_made();
	uasort(
		$made,
		static function ( $a, $b ) {
			return strcasecmp( (string) ( $a['label'] ?? '' ), (string) ( $b['label'] ?? '' ) );
		}
	);
	foreach ( $made as $role => $info ) {
		$out[ $role ] = array(
			'role'     => $role,
			'label'    => (string) ( $info['label'] ?? $role ),
			'group'    => (string) ( $info['group'] ?? '' ),
			'group_id' => (string) ( $info['group_id'] ?? '' ),
			'builtin'  => false,
		);
	}
	$counts = count_users();
	foreach ( $out as $role => $info ) {
		$out[ $role ]['count'] = (int) ( $counts['avail_roles'][ $role ] ?? 0 );
	}
	return $out;
}

/**
 * One access role, or null.
 *
 * @param string $role WordPress role.
 * @return array|null
 */
function clc_access_role( $role ) {
	$all = clc_access_roles();
	return $all[ (string) $role ] ?? null;
}

/** @return array WordPress role => capabilities. */
function clc_access_role_caps_map() {
	$out = array();
	foreach ( wp_roles()->roles as $role => $data ) {
		$out[ $role ] = isset( $data['capabilities'] ) && is_array( $data['capabilities'] ) ? $data['capabilities'] : array();
	}
	return $out;
}

/**
 * The powers a role holds, by key. Conference admin: "Assign officers" plus its own top power (shown in words).
 *
 * @param string $role WordPress role.
 * @return string[]
 */
function clc_access_role_powers( $role ) {
	$r = get_role( $role );
	return $r ? clc_access_powers_from_caps( $r->capabilities ) : array();
}

/**
 * The power names, joined.
 *
 * @param string[] $keys Power keys.
 * @return string
 */
function clc_access_power_names( $keys ) {
	$list  = clc_access_power_list();
	$names = array();
	foreach ( (array) $keys as $key ) {
		if ( isset( $list[ $key ] ) ) {
			$names[] = $list[ $key ]['label'];
		}
	}
	return implode( ', ', $names );
}

/**
 * Give a made role exactly these powers (and reading the site). Conference admin is refused.
 *
 * @param string $role WordPress role.
 * @param array  $keys Power keys.
 * @return true|WP_Error
 */
function clc_access_set_powers( $role, $keys ) {
	if ( ! clc_access_may_shape_roles( clc_access_can_manage() ) ) {
		return new WP_Error( 'clc_access_denied', 'Only a Conference admin can change what a role may do.' );
	}
	$made = clc_access_made();
	if ( ! isset( $made[ $role ] ) ) {
		return new WP_Error( 'clc_access_builtin', 'What Conference admin may do is set by the site and cannot be changed here.' );
	}
	$wp_role = get_role( $role );
	$keep    = clc_access_caps_for_powers( $keys );
	foreach ( $keep as $cap ) {
		$wp_role->add_cap( $cap );
	}
	foreach ( array_keys( (array) $wp_role->capabilities ) as $cap ) {
		if ( ! in_array( $cap, $keep, true ) ) {
			$wp_role->remove_cap( $cap );
		}
	}
	return true;
}

/** @return string[] Names already in use, for a new role's name. */
function clc_access_taken_labels() {
	$taken = array();
	foreach ( wp_roles()->get_names() as $role => $name ) {
		$taken[] = (string) $name;
		$taken[] = translate_user_role( $name );
	}
	foreach ( (array) get_option( CLC_ACCESS_OPTION, array() ) as $info ) {
		if ( is_array( $info ) && isset( $info['label'] ) ) {
			$taken[] = (string) $info['label'];
		}
	}
	return $taken;
}

/**
 * Make a role: its Keycloak group first, then the WordPress role with the ticked powers. If the WordPress side fails the
 * group is deleted again, so nothing is left half made.
 *
 * @param string $label Typed name.
 * @param array  $keys  Power keys.
 * @return string|WP_Error The WordPress role.
 */
function clc_access_create( $label, $keys = array() ) {
	if ( ! clc_access_may_shape_roles( clc_access_can_manage() ) ) {
		return new WP_Error( 'clc_access_denied', 'Only a Conference admin can make roles.' );
	}
	if ( ! clc_access_ready() ) {
		return clc_access_off_error();
	}
	$checked = clc_access_check_label( $label, clc_access_taken_labels() );
	if ( '' !== $checked['error'] ) {
		return new WP_Error( 'clc_access_label', $checked['error'] );
	}
	$label = $checked['label'];
	$taken = array_merge( array_keys( wp_roles()->roles ), array_keys( (array) get_option( CLC_ACCESS_OPTION, array() ) ) );
	$role  = clc_access_role_name_for( $label, $taken );
	$group = clc_access_group_name_for( $label );
	$id    = kcsso_access_create_group( $group, $role );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	if ( ! add_role( $role, $label, array( 'read' => true ) ) ) {
		kcsso_access_delete_group( $id );
		return new WP_Error( 'clc_access_wp', 'The role could not be made on this site, so nothing was changed.' );
	}
	$made          = get_option( CLC_ACCESS_OPTION, array() );
	$made          = is_array( $made ) ? $made : array();
	$made[ $role ] = array(
		'label'    => $label,
		'group'    => $group,
		'group_id' => (string) $id,
		'created'  => time(),
	);
	update_option( CLC_ACCESS_OPTION, $made, false );
	clc_access_set_powers( $role, $keys );
	return $role;
}

/**
 * Delete a made role, once nobody holds it on this site or in Keycloak.
 *
 * @param string $role WordPress role.
 * @return true|WP_Error
 */
function clc_access_delete( $role ) {
	if ( ! clc_access_may_shape_roles( clc_access_can_manage() ) ) {
		return new WP_Error( 'clc_access_denied', 'Only a Conference admin can delete roles.' );
	}
	$made = clc_access_made();
	if ( ! isset( $made[ $role ] ) ) {
		return new WP_Error( 'clc_access_builtin', 'Conference admin is built in and cannot be deleted.' );
	}
	if ( ! clc_access_ready() ) {
		return clc_access_off_error();
	}
	$people = clc_access_people( $role );
	if ( is_wp_error( $people['error'] ) ) {
		return $people['error'];
	}
	if ( ! empty( $people['rows'] ) ) {
		return new WP_Error( 'clc_access_in_use', 'Please take this role away from everyone first.' );
	}
	$done = kcsso_access_delete_group( $made[ $role ]['group_id'] );
	if ( is_wp_error( $done ) ) {
		return $done;
	}
	remove_role( $role );
	$all = get_option( CLC_ACCESS_OPTION, array() );
	$all = is_array( $all ) ? $all : array();
	unset( $all[ $role ] );
	update_option( CLC_ACCESS_OPTION, $all, false );
	return true;
}

/* --------------------------------------------------------------- people */

/**
 * The Keycloak group id for a role (Conference admin is looked up by name).
 *
 * @param array $info Role.
 * @return string|WP_Error
 */
function clc_access_group_id( $info ) {
	if ( '' !== (string) $info['group_id'] ) {
		return (string) $info['group_id'];
	}
	if ( ! clc_access_ready() ) {
		return clc_access_off_error();
	}
	$group = kcsso_access_find_group( $info['group'] );
	if ( is_wp_error( $group ) ) {
		return $group;
	}
	if ( ! $group ) {
		return new WP_Error( 'clc_access_no_group', 'Keycloak has no group "' . $info['group'] . '" yet, so nobody can be given this role.' );
	}
	return (string) $group['id'];
}

/**
 * Who holds a role, on this site and in Keycloak, matched by email.
 *
 * @param string $role WordPress role.
 * @return array{rows:array,error:WP_Error|null} rows: email => user (WP_User|null), on_site, in_keycloak.
 */
function clc_access_people( $role ) {
	$info  = clc_access_role( $role );
	$rows  = array();
	$error = null;
	if ( ! $info ) {
		return array(
			'rows'  => array(),
			'error' => new WP_Error( 'clc_access_none', 'That role could not be found.' ),
		);
	}
	foreach ( get_users( array( 'role' => $role, 'number' => 2000 ) ) as $user ) {
		$rows[ strtolower( $user->user_email ) ] = array(
			'user'        => $user,
			'on_site'     => true,
			'in_keycloak' => false,
		);
	}
	if ( ! clc_access_ready() ) {
		$error = clc_access_off_error();
	} else {
		$gid = clc_access_group_id( $info );
		if ( is_wp_error( $gid ) ) {
			$error = $gid;
		} else {
			$members = kcsso_access_group_members( $gid );
			if ( is_wp_error( $members ) ) {
				$error = $members;
			} else {
				foreach ( array_keys( (array) $members ) as $email ) {
					$email = strtolower( (string) $email );
					if ( isset( $rows[ $email ] ) ) {
						$rows[ $email ]['in_keycloak'] = true;
						continue;
					}
					$user           = get_user_by( 'email', $email );
					$rows[ $email ] = array(
						'user'        => $user ? $user : null,
						'on_site'     => false,
						'in_keycloak' => true,
					);
				}
			}
		}
	}
	uasort(
		$rows,
		static function ( $a, $b ) {
			return strcasecmp( $a['user'] ? $a['user']->display_name : '', $b['user'] ? $b['user']->display_name : '' );
		}
	);
	return array(
		'rows'  => $rows,
		'error' => $error,
	);
}

/**
 * Conference accounts that can be picked for a role: people who have signed in (or were added here), not administrators,
 * not holding the role on this site already, and not the person choosing when they only assign officers.
 *
 * @param string $role   WordPress role.
 * @param string $search Name or email filter.
 * @return WP_User[]
 */
function clc_access_candidates( $role, $search = '' ) {
	$args = array(
		'number'       => 1000,
		'orderby'      => 'display_name',
		'role__not_in' => array( 'administrator', $role ),
		'meta_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small list on a staff screen.
			'relation' => 'OR',
			array( 'key' => 'kcsso_keycloak_id', 'compare' => 'EXISTS' ),
			array( 'key' => 'kcsso_created', 'compare' => 'EXISTS' ),
			array( 'key' => 'kcsso_role_sync', 'compare' => 'EXISTS' ),
		),
	);
	$search = trim( (string) $search );
	if ( '' !== $search ) {
		$args['search']         = '*' . $search . '*';
		$args['search_columns'] = array( 'display_name', 'user_email', 'user_login' );
	}
	$me  = get_current_user_id();
	$out = array();
	foreach ( get_users( $args ) as $user ) {
		if ( empty( $user->roles ) || clc_access_target_protected( $user->roles, is_super_admin( $user->ID ) ) ) {
			continue;
		}
		if ( ! clc_access_may_change_holder( clc_access_can_manage(), clc_access_can_assign(), $role, array_keys( clc_access_made() ), $me === (int) $user->ID, true ) ) {
			continue;
		}
		$out[] = $user;
	}
	return $out;
}

/**
 * How many people other than this one can open the screen (administrators count).
 *
 * @param int $exclude User id.
 * @return int
 */
function clc_access_others_who_can_open( $exclude ) {
	$ids = get_users(
		array(
			'capability__in' => array( CLC_ACCESS_CAP_MANAGE, CLC_ACCESS_CAP_ASSIGN ),
			'exclude'        => array( (int) $exclude ),
			'fields'         => 'ID',
			'number'         => 1,
		)
	);
	return count( $ids );
}

/**
 * May the person signed in give ($giving) or take this role for this account? true, or a WP_Error saying why not.
 *
 * @param string       $role    WordPress role.
 * @param WP_User|null $user    The account (null: someone in Keycloak with no account here).
 * @param bool         $giving  Giving or taking away.
 * @return true|WP_Error
 */
function clc_access_check_change( $role, $user, $giving ) {
	$is_self = $user instanceof WP_User && get_current_user_id() === (int) $user->ID;
	if ( ! clc_access_may_change_holder( clc_access_can_manage(), clc_access_can_assign(), $role, array_keys( clc_access_made() ), $is_self, $giving ) ) {
		if ( CLC_ACCESS_ADMIN_ROLE === $role ) {
			return new WP_Error( 'clc_access_denied', 'Only a Conference admin can give or take away Conference admin.' );
		}
		if ( $is_self && $giving ) {
			return new WP_Error( 'clc_access_denied', 'You cannot give yourself a role. Please ask a Conference admin.' );
		}
		return new WP_Error( 'clc_access_denied', 'You cannot change who has this role.' );
	}
	if ( $user instanceof WP_User && clc_access_target_protected( $user->roles, is_super_admin( $user->ID ) ) ) {
		return new WP_Error( 'clc_access_admin', $user->display_name . ' is a site administrator. Administrators are never changed here.' );
	}
	if ( ! $giving && $user instanceof WP_User ) {
		$why = clc_access_removal_blocked( $user->roles, $role, clc_access_role_caps_map(), $is_self, clc_access_others_who_can_open( $user->ID ) );
		if ( 'self' === $why ) {
			return new WP_Error( 'clc_access_self', 'Taking this role away would shut you out of this screen, so nothing was changed. Ask someone else to do it.' );
		}
		if ( 'last' === $why ) {
			return new WP_Error( 'clc_access_last', $user->display_name . ' is the last person who can run this screen, so nothing was changed.' );
		}
	}
	return true;
}

/**
 * The Keycloak person with this id, as an array (id, email, emailVerified, firstName, lastName, username).
 *
 * @param string $person_id Keycloak id.
 * @return array|WP_Error
 */
function clc_access_kc_person_record( $person_id ) {
	$token = kcsso_access_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$res = kcsso_kc_request( 'GET', '/users/' . rawurlencode( (string) $person_id ), $token );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return new WP_Error( 'clc_access_kc', 'Keycloak could not be read just now, so nothing was changed. Please try again in a minute.' );
	}
	$person = json_decode( wp_remote_retrieve_body( $res ), true );
	return is_array( $person ) && ! empty( $person['id'] ) ? $person : new WP_Error( 'clc_access_kc', 'Keycloak could not be read just now, so nothing was changed. Please try again in a minute.' );
}

/**
 * Does this Keycloak person have the conference sign-in? true, or a WP_Error to show.
 *
 * @param string $person_id Keycloak id.
 * @param string $who       Name or email, for the message.
 * @return true|WP_Error
 */
function clc_access_require_site_access( $person_id, $who ) {
	$has = kcsso_person_has_site_access( $person_id );
	if ( is_wp_error( $has ) ) {
		return $has;
	}
	if ( true !== $has ) {
		return new WP_Error(
			'clc_access_no_site',
			$who . ' cannot sign in to this site yet. They must be a member of one of the conference\'s congregations, or be let into the "Conference site" group in Keycloak first.'
		);
	}
	return true;
}

/**
 * Give a role to an account: Keycloak group, then WordPress role. Doing it again when half done finishes the job.
 *
 * @param string $role    WordPress role.
 * @param int    $user_id Account.
 * @return true|WP_Error
 */
function clc_access_add_person( $role, $user_id ) {
	$info = clc_access_role( $role );
	$user = get_userdata( (int) $user_id );
	if ( ! $info || ! $user ) {
		return new WP_Error( 'clc_access_none', 'That person or role could not be found.' );
	}
	$ok = clc_access_check_change( $role, $user, true );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	if ( ! clc_access_ready() ) {
		return clc_access_off_error();
	}
	$gid = clc_access_group_id( $info );
	if ( is_wp_error( $gid ) ) {
		return $gid;
	}
	$person = kcsso_access_person( $user->user_email );
	if ( is_wp_error( $person ) ) {
		return $person;
	}
	if ( '' === $person ) {
		return new WP_Error( 'clc_access_no_person', $user->display_name . ' has no sign-in in Keycloak, so they cannot be given a role.' );
	}
	$access = clc_access_require_site_access( $person, $user->display_name );
	if ( is_wp_error( $access ) ) {
		return $access;
	}
	$done = kcsso_access_set_member( $gid, $person, true );
	if ( is_wp_error( $done ) ) {
		return $done;
	}
	$user->add_role( $role ); // keeps every role they have
	return true;
}

/**
 * Give a role by email: find them in Keycloak, check they may sign in here, make their account if they have none, then
 * give the role.
 *
 * @param string $role  WordPress role.
 * @param string $email Email address.
 * @return true|WP_Error
 */
function clc_access_add_by_email( $role, $email ) {
	$email = strtolower( trim( (string) $email ) );
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'clc_access_email', 'Please type a whole email address.' );
	}
	if ( ! clc_access_role( $role ) ) {
		return new WP_Error( 'clc_access_none', 'That role could not be found.' );
	}
	$user = get_user_by( 'email', $email );
	$ok   = clc_access_check_change( $role, $user ? $user : null, true );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	if ( ! clc_access_ready() ) {
		return clc_access_off_error();
	}
	if ( $user ) {
		return clc_access_add_person( $role, $user->ID );
	}
	$person_id = kcsso_access_person( $email );
	if ( is_wp_error( $person_id ) ) {
		return $person_id;
	}
	if ( '' === $person_id ) {
		return new WP_Error( 'clc_access_no_person', 'Nobody signs in with ' . $email . '. Please check the address, or ask them which email they use to sign in.' );
	}
	$access = clc_access_require_site_access( $person_id, $email );
	if ( is_wp_error( $access ) ) {
		return $access;
	}
	$person = clc_access_kc_person_record( $person_id );
	if ( is_wp_error( $person ) ) {
		return $person;
	}
	if ( strtolower( (string) ( $person['email'] ?? '' ) ) !== $email ) {
		return new WP_Error( 'clc_access_no_person', 'Nobody signs in with ' . $email . '. Please check the address.' );
	}
	$made = kcsso_create_local_user( $person, 'access-screen' );
	if ( is_wp_error( $made ) ) {
		if ( 'kcsso_exists' !== $made->get_error_code() ) {
			return $made;
		}
		$data    = $made->get_error_data();
		$user_id = is_array( $data ) ? (int) ( $data['user_id'] ?? ( $data['id'] ?? 0 ) ) : (int) $data;
		if ( ! $user_id ) {
			return $made;
		}
	} else {
		$user_id = (int) $made->ID;
		update_user_meta( $user_id, 'kcsso_created', 'access-screen' );
	}
	return clc_access_add_person( $role, $user_id );
}

/**
 * Take a role away, by email (someone may be in the Keycloak group with no account here). Keycloak first, then WordPress.
 * Someone left with no role gets the site's default role, as role sync does.
 *
 * @param string $role  WordPress role.
 * @param string $email Email address.
 * @return true|WP_Error
 */
function clc_access_remove_person( $role, $email ) {
	$info  = clc_access_role( $role );
	$email = strtolower( (string) sanitize_email( (string) $email ) );
	$user  = '' !== $email ? get_user_by( 'email', $email ) : false;
	if ( ! $info || '' === $email ) {
		return new WP_Error( 'clc_access_none', 'That person or role could not be found.' );
	}
	$ok = clc_access_check_change( $role, $user ? $user : null, false );
	if ( is_wp_error( $ok ) ) {
		return $ok;
	}
	if ( ! clc_access_ready() ) {
		return clc_access_off_error();
	}
	$gid = clc_access_group_id( $info );
	if ( is_wp_error( $gid ) ) {
		return $gid;
	}
	$person = kcsso_access_person( $email );
	if ( is_wp_error( $person ) ) {
		return $person;
	}
	if ( '' !== $person ) {
		$done = kcsso_access_set_member( $gid, $person, false );
		if ( is_wp_error( $done ) ) {
			return $done;
		}
	}
	if ( $user && in_array( $role, (array) $user->roles, true ) ) {
		$user->remove_role( $role );
		if ( empty( $user->roles ) ) {
			$fallback = (string) get_option( 'default_role', 'subscriber' );
			$user->add_role( ( get_role( $fallback ) && 'administrator' !== $fallback ) ? $fallback : 'subscriber' );
		}
	}
	return true;
}

/* ------------------------------------------------------------ role sync */

add_filter( 'kcsso_role_map', 'clc_access_role_map' );
/**
 * Role sync learns the made roles: 'group:<group name>' => WordPress role. Conference admin is clc-keycloak's own.
 *
 * @param mixed $map Keycloak role => WordPress role.
 * @return array
 */
function clc_access_role_map( $map ) {
	$map = is_array( $map ) ? $map : array();
	foreach ( clc_access_made() as $role => $info ) {
		$group = (string) ( $info['group'] ?? '' );
		if ( 0 === strpos( $group, CLC_ACCESS_GROUP_PREFIX ) ) {
			$map[ 'group:' . $group ] = $role;
		}
	}
	return $map;
}
