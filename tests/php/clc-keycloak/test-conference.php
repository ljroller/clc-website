<?php
// clc-keycloak 1.0.0: the conference's profile, and the decisions behind accounts made at first sign-in (rules.php).
require_once dirname( __DIR__, 3 ) . '/plugins/clc-keycloak/includes/access-api.php';

$conf = kcsso_site_profile_for( 'clc-conference' );
$grp  = function ( $name, $attrs = array() ) {
	return array( 'name' => $name, 'path' => '/' . $name, 'attributes' => $attrs );
};

// The profile.
check( 'conference: key, attribute, prefix, site group, word', array( $conf['key'], $conf['attribute'], $conf['group_prefix'], $conf['site_group'], $conf['site_word'] ), array( 'conference', 'conference-access-role', 'Conference access: ', 'Conference site', 'conference' ) );
check( 'conference: one built-in role, Conference admin', kcsso_builtin_role_groups( $conf ), array( 'clc_conference-admin' => 'Conference admins' ) );
check( 'conference: role map (client role = WordPress role)', kcsso_default_role_map( $conf ), array( 'clc_conference-admin' => 'clc_conference-admin' ) );
check( 'conference: the profile survives the clean-up unchanged', kcsso_site_profile_clean( $conf, $conf ), $conf );
check( 'conference: the default (no client id) is the conference', array( kcsso_site_profile()['key'], KCSSO_ACCESS_ATTR, kcsso_access_attr(), kcsso_access_group_prefix(), kcsso_site_group_name() ), array( 'conference', 'conference-access-role', 'conference-access-role', 'Conference access: ', 'Conference site' ) );
check( 'unknown client ids get the conference, known ones their own', array( kcsso_site_profile_for( '' )['key'], kcsso_site_profile_for( 'stlukes-clc-2' )['key'], kcsso_site_profile_for( 'stlukes-clc' )['key'], kcsso_site_profile_for( 'partyatthepickle' )['key'], kcsso_site_profile_for( 'slushsoftball' )['key'] ), array( 'conference', 'conference', 'church', 'pickle', 'softball' ) );

// Which groups the conference's Access roles screen may change.
$conf_made = $grp( 'Conference access: Treasurers', array( 'conference-access-role' => array( 'conference_treasurers' ) ) );
check( 'conference: its built-in group', kcsso_access_group_kind( $grp( 'Conference admins' ), $conf ), 'builtin' );
check( 'conference: a group its screen made', kcsso_access_group_kind( $conf_made, $conf ), 'hub' );
check( 'conference: the default profile treats them the same', array( kcsso_access_group_kind( $grp( 'Conference admins' ) ), kcsso_access_group_kind( $conf_made ) ), array( 'builtin', 'hub' ) );
check( 'conference: "Church members" is never manageable', array( kcsso_access_group_kind( $grp( 'Church members' ), $conf ), kcsso_access_group_kind( $grp( 'Church members', array( 'conference-access-role' => array( 'conference_x' ) ) ), $conf ) ), array( '', '' ) );
check( 'conference: site groups are never manageable', array( kcsso_access_group_kind( $grp( 'Conference site' ), $conf ), kcsso_access_group_kind( $grp( 'Church site' ), $conf ), kcsso_access_group_kind( $grp( 'Pickle site' ), $conf ), kcsso_access_group_kind( $grp( 'Softball site' ), $conf ) ), array( '', '', '', '' ) );
check( 'conference: other sites\' built-in groups are refused', array( kcsso_access_group_kind( $grp( 'Church admins' ), $conf ), kcsso_access_group_kind( $grp( 'Church conference members' ), $conf ), kcsso_access_group_kind( $grp( 'Pickle hosts' ), $conf ), kcsso_access_group_kind( $grp( 'Softball players' ), $conf ) ), array( '', '', '', '' ) );
check( 'conference: groups the church\'s or pickle\'s screens made are refused', array( kcsso_access_group_kind( $grp( 'Church access: Greeters', array( 'church-access-role' => array( 'church_greeters' ) ) ), $conf ), kcsso_access_group_kind( $grp( 'Pickle access: Bar crew', array( 'pickle-access-role' => array( 'x' ) ) ), $conf ) ), array( '', '' ) );
check( 'conference: a conference-named group also marked for the church is refused', kcsso_access_group_kind( $grp( 'Conference access: Both', array( 'conference-access-role' => array( 'x' ), 'church-access-role' => array( 'x' ) ) ), $conf ), '' );
check( 'conference: a conference-named group without the attribute, or giving administrator, is refused', array( kcsso_access_group_kind( $grp( 'Conference access: Bare' ), $conf ), kcsso_access_group_kind( $grp( 'Conference access: Boss', array( 'conference-access-role' => array( 'administrator' ) ) ), $conf ) ), array( '', '' ) );
check( 'the church\'s screen may not touch conference groups', array( kcsso_access_group_kind( $grp( 'Conference admins' ), kcsso_site_profile_for( 'stlukes-clc' ) ), kcsso_access_group_kind( $conf_made, kcsso_site_profile_for( 'stlukes-clc' ) ) ), array( '', '' ) );
check( 'the church still manages "Church members" itself', kcsso_access_group_kind( $grp( 'Church members' ), kcsso_site_profile_for( 'stlukes-clc' ) ), 'builtin' );
check( 'conference may make "Conference access: Treasurers"', kcsso_access_new_group_allowed( 'Conference access: Treasurers', 'conference_treasurers', $conf ), true );
$e = kcsso_access_new_group_allowed( 'Church members', 'conference_members', $conf );
check( 'conference may not make "Church members"', is_wp_error( $e ) ? $e->get_error_code() : '', 'kcsso_access_refused' );
$e = kcsso_access_new_group_allowed( 'Conference admins', 'conference_admins', $conf );
check( 'conference: its built-in group name is taken', is_wp_error( $e ) ? $e->get_error_code() : '', 'kcsso_access_taken' );
check( 'site group names include the conference\'s', array( kcsso_is_site_group_name( 'Conference site' ), kcsso_is_site_group_name( 'Church site' ), kcsso_is_site_group_name( 'Church members' ), kcsso_is_site_group_name( 'Conference admins' ) ), array( true, true, false, false ) );
check( 'other sites\' built-in groups, seen from the conference', array( kcsso_is_other_site_builtin_group( 'Church members', 'conference' ), kcsso_is_other_site_builtin_group( 'Conference admins', 'conference' ), kcsso_is_other_site_builtin_group( 'Conference admins', 'church' ), kcsso_is_other_site_builtin_group( 'Conference access: X', 'conference' ) ), array( true, false, true, false ) );

// Role sync on the conference: Conference admin from "Conference admins"; roles made on the screen from their groups.
$cmap = kcsso_default_role_map( $conf ) + array( 'group:Conference access: Treasurers' => 'conference_treasurers' );
$ctok = function ( $roles, $groups = null ) {
	$t = array( 'email' => 'x@example.com', 'kcsso_roles' => $roles );
	if ( null !== $groups ) {
		$t['kcsso_groups'] = $groups;
	}
	return $t;
};
$p = kcsso_role_sync_plan( $ctok( array( 'access' ), array( 'Church members' ) ), array( 'subscriber' ), $cmap, false );
check( 'conference: a church member with no office matches as a subscriber', $p['status'], 'match' );
$p = kcsso_role_sync_plan( $ctok( array( 'access', 'clc_conference-admin' ), array( 'Conference admins' ) ), array( 'subscriber' ), $cmap, false );
check( 'conference: a Conference admin gets the role', array( $p['add'], $p['remove'] ), array( array( 'clc_conference-admin' ), array() ) );
$p = kcsso_role_sync_plan( $ctok( array( 'access', 'um_church-member', 'um_church-admin' ), array( 'Church members', 'Church admins', 'Conference access: Treasurers' ) ), array( 'subscriber' ), $cmap, false );
check( 'conference: church roles are ignored; a screen-made role comes from its group', array( $p['add'], $p['remove'] ), array( array( 'conference_treasurers' ), array() ) );
$p = kcsso_role_sync_plan( $ctok( array( 'access' ), array( 'Church members' ) ), array( 'clc_conference-admin', 'conference_treasurers' ), $cmap, false );
check( 'conference: leaving the groups takes the roles away and keeps the account usable', array( $p['add'], $p['remove'] ), array( array( 'subscriber' ), array( 'clc_conference-admin', 'conference_treasurers' ) ) );

// May a sign-in make an account? Needs KCSSO_CREATE_USERS, KCSSO_REQUIRE_ACCESS, a verified email and the access role, and no account yet.
$ok_claims = array( 'sub' => 'abc-123', 'email' => 'jo@example.com', 'email_verified' => true, 'kcsso_roles' => array( 'access' ) );
check( 'may create: everything in place', kcsso_may_create_local_user( true, true, $ok_claims, false ), true );
check( 'may create: never when an account exists', kcsso_may_create_local_user( true, true, $ok_claims, true ), false );
check( 'may create: not without KCSSO_CREATE_USERS', kcsso_may_create_local_user( false, true, $ok_claims, false ), false );
check( 'may create: never with KCSSO_REQUIRE_ACCESS off', kcsso_may_create_local_user( true, false, $ok_claims, false ), false );
check( 'may create: not without the access role', array( kcsso_may_create_local_user( true, true, array( 'kcsso_roles' => array( 'clc_conference-admin' ) ) + $ok_claims, false ), kcsso_may_create_local_user( true, true, array_diff_key( $ok_claims, array( 'kcsso_roles' => 1 ) ), false ) ), array( false, false ) );
check( 'may create: not with an unverified email', array( kcsso_may_create_local_user( true, true, array( 'email_verified' => false ) + $ok_claims, false ), kcsso_may_create_local_user( true, true, array( 'email_verified' => 'true' ) + $ok_claims, false ), kcsso_may_create_local_user( true, true, array_diff_key( $ok_claims, array( 'email_verified' => 1 ) ), false ) ), array( false, false, false ) );
check( 'may create: not without an email', array( kcsso_may_create_local_user( true, true, array( 'email' => '' ) + $ok_claims, false ), kcsso_may_create_local_user( true, true, array( 'email' => 'nobody' ) + $ok_claims, false ), kcsso_may_create_local_user( true, true, array( 'email' => array( 'x' ) ) + $ok_claims, false ) ), array( false, false, false ) );
check( 'may create: no claims at all', kcsso_may_create_local_user( true, true, null, false ), false );

// The person record made from the token.
check( 'person from claims', kcsso_person_from_claims( array( 'sub' => 'abc-123', 'email' => ' Jo@Example.com ', 'email_verified' => true, 'given_name' => 'Jo', 'family_name' => 'Smith', 'preferred_username' => 'jsmith' ) ), array( 'id' => 'abc-123', 'email' => 'Jo@Example.com', 'emailVerified' => true, 'firstName' => 'Jo', 'lastName' => 'Smith', 'username' => 'jsmith' ) );
check( 'person from claims: missing and odd fields', kcsso_person_from_claims( array( 'email_verified' => 'yes', 'given_name' => array( 'x' ) ) ), array( 'id' => '', 'email' => '', 'emailVerified' => false, 'firstName' => '', 'lastName' => '', 'username' => '' ) );

// The username a new account gets.
$none_taken = function ( $name ) {
	return false;
};
check( 'username: the Keycloak username', kcsso_local_username_choice( 'jsmith', 'jo@example.com', $none_taken ), 'jsmith' );
check( 'username: lower-cased, odd characters dropped, spaces kept single', kcsso_local_username_choice( '  Jo   Smith<b>! ', 'jo@example.com', $none_taken ), 'jo smithb' );
check( 'username: none in Keycloak: the email before the @', kcsso_local_username_choice( '', 'Jo.Smith+x@Example.com', $none_taken ), 'jo.smithx' );
check( 'username: a Keycloak username that is an email is not used as the login', kcsso_local_username_choice( 'jo@example.com', 'jo@example.com', $none_taken ), 'jo' );
check( 'username: nothing usable at all: member', kcsso_local_username_choice( '%%%', '%%@example.com', $none_taken ), 'member' );
$taken = array( 'jsmith', 'jsmith-2' );
check( 'username: taken names get -2, -3, ...', kcsso_local_username_choice( 'jsmith', 'jo@example.com', function ( $name ) use ( $taken ) {
	return in_array( $name, $taken, true );
} ), 'jsmith-3' );
check( 'username: gives up after the tries allowed', kcsso_local_username_choice( 'jsmith', 'jo@example.com', function () {
	return true;
}, 5 ), '' );
check( 'username: long names leave room for the number within 60 characters', strlen( kcsso_local_username_choice( str_repeat( 'a', 80 ), 'x@example.com', function ( $name ) {
	return strlen( $name ) <= 50;
} ) ) <= 60, true );

// Which role an account made from Keycloak may get.
check( 'role: subscriber is fine', kcsso_local_role_allowed( 'subscriber', array( 'read' => true, 'level_0' => true ) ), true );
check( 'role: administrator never', kcsso_local_role_allowed( 'administrator', array( 'read' => true ) ), false );
check( 'role: none never', kcsso_local_role_allowed( '', array() ), false );
check( 'role: any role with powers over users, options or code never', array( kcsso_local_role_allowed( 'boss', array( 'manage_options' => true ) ), kcsso_local_role_allowed( 'boss', array( 'promote_users' => true ) ), kcsso_local_role_allowed( 'boss', array( 'install_plugins' => true ) ) ), array( false, false, false ) );
check( 'role: a power that is switched off does not count', kcsso_local_role_allowed( 'helper', array( 'read' => true, 'manage_options' => false ) ), true );

// Reading the Admin API's role list.
check( 'role list: has access', kcsso_role_list_has( array( array( 'name' => 'clc_conference-admin' ), array( 'name' => 'access', 'clientRole' => true ) ) ), true );
check( 'role list: without access', kcsso_role_list_has( array( array( 'name' => 'clc_conference-admin' ) ) ), false );
check( 'role list: odd answers', array( kcsso_role_list_has( null ), kcsso_role_list_has( array( 'access' ) ), kcsso_role_list_has( array( array( 'name' => 'Access' ) ) ) ), array( false, false, false ) );
