<?php
// Site profiles (keycloak-sso 0.7.0; softball's built-in roles from 0.8.0): each site's built-in access roles and its own access
// role groups, chosen by KCSSO_CLIENT_ID.
require_once dirname( __DIR__, 3 ) . '/plugins/clc-keycloak/includes/access-api.php';

$church   = kcsso_site_profile_for( 'stlukes-clc' );
$pickle   = kcsso_site_profile_for( 'partyatthepickle' );
$softball = kcsso_site_profile_for( 'slushsoftball' );

// In this copy (clc-keycloak) the conference is the default: no client id or an unknown one gets the conference profile.
$conference = kcsso_site_profile_for( 'clc-conference' );
check( 'no client id set: the conference profile', kcsso_site_profile(), $conference );
check( 'an unknown client id gets the conference profile, not the church\'s', kcsso_site_profile_for( 'someone-else' ), $conference );

// The church: exactly as 0.6.0, when its client id is named.
$church_06 = array( 'um_church-member', 'um_conference-members', 'um_church-admin', 'um_church-head-slug', 'um_church-head-scrub' );
check( 'church: role map as in 0.6.0', kcsso_default_role_map( $church ), array_combine( $church_06, $church_06 ) );
check( 'church: the role map in 0.6.0 order', array_keys( kcsso_default_role_map( $church ) ), $church_06 );
check( 'church: attribute, prefix and site group', array( kcsso_access_attr( $church ), kcsso_access_group_prefix( $church ), kcsso_site_group_name( $church ) ), array( 'church-access-role', 'Church access: ', 'Church site' ) );
check( 'church: site word', $church['site_word'], 'church' );

// The pickle.
check( 'pickle: built-in groups', kcsso_builtin_role_groups( $pickle ), array( 'pap_host' => 'Pickle hosts', 'um_brewer' => 'Pickle brewers' ) );
check( 'pickle: role map (client role = WordPress role)', kcsso_default_role_map( $pickle ), array( 'pap_host' => 'pap_host', 'um_brewer' => 'um_brewer' ) );
check( 'pickle: attribute, prefix, site group, word', array( kcsso_access_attr( $pickle ), kcsso_access_group_prefix( $pickle ), kcsso_site_group_name( $pickle ), $pickle['site_word'] ), array( 'pickle-access-role', 'Pickle access: ', 'Pickle site', 'pickle' ) );

// Softball (0.8.0): four built-in roles (deploy/keycloak/softball_roles.py). Administrators, subscriber and every other role
// (sp_player, left over from SportsPress) are never managed.
$sball_groups = array(
	'sball_league_manager' => 'Softball league managers',
	'sball_team_manager'   => 'Softball team managers',
	'sball_scorekeeper'    => 'Softball scorekeepers',
	'sball_player_role'    => 'Softball players',
);
check( 'softball: built-in groups', kcsso_builtin_role_groups( $softball ), $sball_groups );
check( 'softball: role map (client role = WordPress role)', kcsso_default_role_map( $softball ), array_combine( array_keys( $sball_groups ), array_keys( $sball_groups ) ) );
check( 'softball: the profile survives the clean-up unchanged', kcsso_site_profile_clean( $softball, $softball ), $softball );
check( 'softball: attribute, prefix, site group, word', array( kcsso_access_attr( $softball ), kcsso_access_group_prefix( $softball ), kcsso_site_group_name( $softball ), $softball['site_word'] ), array( 'softball-access-role', 'Softball access: ', 'Softball site', 'softball' ) );
check( 'softball: neither administrator, subscriber nor sp_player is managed', array_intersect( array( 'administrator', 'subscriber', 'sp_player' ), array_values( kcsso_default_role_map( $softball ) ) ), array() );
check( 'pickle and church are unchanged by softball\'s roles', array( kcsso_default_role_map( $pickle ), array_keys( kcsso_default_role_map( $church ) ) ), array( array( 'pap_host' => 'pap_host', 'um_brewer' => 'um_brewer' ), $church_06 ) );

// Role sync on softball.
$smap = kcsso_default_role_map( $softball );
$stok = function ( $roles, $groups = null ) {
	$t = array( 'email' => 'x@example.com', 'kcsso_roles' => $roles );
	if ( null !== $groups ) {
		$t['kcsso_groups'] = $groups;
	}
	return $t;
};
foreach ( $sball_groups as $role => $group ) {
	$p = kcsso_role_sync_plan( $stok( array( 'access', $role ), array( 'Softball site', $group ) ), array( $role ), $smap, false );
	check( "softball: someone with $role in \"$group\" matches", $p['status'], 'match' );
	$p = kcsso_role_sync_plan( $stok( array( 'access', $role ) ), array( 'subscriber' ), $smap, false );
	check( "softball: $role is added from the group; subscriber stays", array( $p['add'], $p['remove'] ), array( array( $role ), array() ) );
}
$p = kcsso_role_sync_plan( $stok( array( 'access' ) ), array( 'subscriber' ), $smap, false );
check( 'softball: an ordinary member matches', $p['status'], 'match' );
$p = kcsso_role_sync_plan( $stok( array( 'access' ) ), array( 'subscriber', 'sp_player' ), $smap, false );
check( 'softball: a member who also holds sp_player matches; sp_player is left alone', $p, array( 'status' => 'match', 'add' => array(), 'remove' => array() ) );
$p = kcsso_role_sync_plan( $stok( array( 'access', 'sball_player_role' ) ), array( 'sball_player_role', 'sp_player' ), $smap, false );
check( 'softball: a player in "Softball players" who also holds sp_player matches', $p['status'], 'match' );
$p = kcsso_role_sync_plan( $stok( array( 'access', 'sball_player_role', 'sp_player' ) ), array( 'sball_player_role' ), $smap, false );
check( 'softball: sp_player in the token is ignored, never added', $p['status'], 'match' );
$p = kcsso_role_sync_plan( $stok( array( 'access' ) ), array( 'sball_player_role' ), $smap, false );
check( 'softball: a player not in the group would lose Softball Player and keep subscriber', array( $p['add'], $p['remove'] ), array( array( 'subscriber' ), array( 'sball_player_role' ) ) );
$p = kcsso_role_sync_plan( $stok( array( 'access' ) ), array( 'sball_player_role', 'sp_player' ), $smap, false );
check( 'softball: taking Softball Player away never touches sp_player', array( $p['add'], $p['remove'] ), array( array(), array( 'sball_player_role' ) ) );
$p = kcsso_role_sync_plan( $stok( array( 'access', 'sball_player_role' ) ), array( 'subscriber', 'sball_player_role', 'sball_team_manager' ), $smap, false );
check( 'softball: a Team Manager given on the Manage screen but not in "Softball team managers" shows as Differs', array( $p['status'], $p['add'], $p['remove'] ), array( 'change', array(), array( 'sball_team_manager' ) ) );
$p = kcsso_role_sync_plan( $stok( array( 'access', 'sball_league_manager', 'pap_host', 'um_church-member' ) ), array( 'subscriber' ), $smap, false );
check( 'softball: pickle and church roles in the token are ignored', array( $p['add'], $p['remove'] ), array( array( 'sball_league_manager' ), array() ) );
$p = kcsso_role_sync_plan( $stok( array( 'access' ) ), array( 'administrator', 'sball_league_manager', 'sp_player' ), $smap, true );
check( 'softball: administrators are never touched', $p, array( 'status' => 'admin', 'add' => array(), 'remove' => array() ) );
$p = kcsso_role_sync_plan( array( 'email' => 'x@example.com' ), array( 'sball_team_manager' ), $smap, false );
check( 'softball: no kcsso_roles in the token: nothing is removed', array( $p['status'], $p['remove'] ), array( 'no_roles_in_token', array() ) );
$p = kcsso_role_sync_plan( $stok( array( 'access' ), array( 'Softball site' ) ), array( 'sball_scorekeeper', 'editor' ), $smap, false );
check( 'softball: other roles (editor) are never touched', array( $p['add'], $p['remove'] ), array( array(), array( 'sball_scorekeeper' ) ) );

// Role sync on the pickle.
$pmap = kcsso_default_role_map( $pickle );
$ptok = function ( $roles, $groups = null ) {
	$t = array( 'email' => 'x@example.com', 'kcsso_roles' => $roles );
	if ( null !== $groups ) {
		$t['kcsso_groups'] = $groups;
	}
	return $t;
};
$p = kcsso_role_sync_plan( $ptok( array( 'access', 'pap_host' ) ), array( 'pap_host' ), $pmap, false );
check( 'pickle: a host in "Pickle hosts" matches', $p['status'], 'match' );
$p = kcsso_role_sync_plan( $ptok( array( 'access' ) ), array( 'subscriber' ), $pmap, false );
check( 'pickle: an ordinary member matches', $p['status'], 'match' );
$p = kcsso_role_sync_plan( $ptok( array( 'access' ) ), array( 'pap_host' ), $pmap, false );
check( 'pickle: a host not in the group would lose Host and keep subscriber', array( $p['add'], $p['remove'] ), array( array( 'subscriber' ), array( 'pap_host' ) ) );
$p = kcsso_role_sync_plan( $ptok( array( 'access', 'um_brewer', 'um_church-admin' ) ), array( 'subscriber' ), $pmap, false );
check( 'pickle: a brewer is added; a church role in the token is ignored', array( $p['add'], $p['remove'] ), array( array( 'um_brewer' ), array() ) );
$p = kcsso_role_sync_plan( $ptok( array( 'access' ) ), array( 'administrator', 'pap_host' ), $pmap, true );
check( 'pickle: administrators are never touched', $p['status'], 'admin' );
$pmap2 = $pmap + array( 'group:Pickle access: Bar crew' => 'pickle_bar-crew' );
$p = kcsso_role_sync_plan( $ptok( array( 'access' ), array( 'Pickle site', 'Pickle access: Bar crew' ) ), array( 'subscriber' ), $pmap2, false );
check( 'pickle: a role made on its screen comes from its group', $p['add'], array( 'pickle_bar-crew' ) );

// Which groups each site may touch. Pickle's provisioning client can change any group in the realm, so this is the guard.
$g = function ( $name, $attrs = array() ) {
	return array( 'name' => $name, 'path' => '/' . $name, 'attributes' => $attrs );
};
$church_made = $g( 'Church access: Greeters', array( 'church-access-role' => array( 'church_greeters' ) ) );
$pickle_made = $g( 'Pickle access: Bar crew', array( 'pickle-access-role' => array( 'pickle_bar-crew' ) ) );
check( 'pickle: its built-in group', kcsso_access_group_kind( $g( 'Pickle hosts' ), $pickle ), 'builtin' );
check( 'pickle: a group its screen made', kcsso_access_group_kind( $pickle_made, $pickle ), 'hub' );
check( 'pickle: a church built-in group is refused', kcsso_access_group_kind( $g( 'Church members' ), $pickle ), '' );
check( 'pickle: a group the church screen made is refused', kcsso_access_group_kind( $church_made, $pickle ), '' );
check( 'pickle: a church-named group with the pickle attribute is refused', kcsso_access_group_kind( $g( 'Church access: Greeters', array( 'pickle-access-role' => array( 'x' ) ) ), $pickle ), '' );
check( 'pickle: a pickle-named group with only the church attribute is refused', kcsso_access_group_kind( $g( 'Pickle access: Sneaky', array( 'church-access-role' => array( 'x' ) ) ), $pickle ), '' );
check( 'pickle: a group marked for both sites is refused', kcsso_access_group_kind( $g( 'Pickle access: Both', array( 'pickle-access-role' => array( 'x' ), 'church-access-role' => array( 'x' ) ) ), $pickle ), '' );
check( 'pickle: a pickle-named group without the attribute is refused', kcsso_access_group_kind( $g( 'Pickle access: Bare' ), $pickle ), '' );
check( 'pickle: the prefix alone is refused', kcsso_access_group_kind( $g( 'Pickle access: ', array( 'pickle-access-role' => array( 'x' ) ) ), $pickle ), '' );
check( 'pickle: a group giving administrator is refused', kcsso_access_group_kind( $g( 'Pickle access: Boss', array( 'pickle-access-role' => array( 'administrator' ) ) ), $pickle ), '' );
check( 'pickle: a subgroup is refused', kcsso_access_group_kind( array( 'name' => 'Pickle hosts', 'path' => '/Church site/Pickle hosts' ), $pickle ), '' );
check( 'pickle: site groups are refused', array( kcsso_access_group_kind( $g( 'Pickle site' ), $pickle ), kcsso_access_group_kind( $g( 'Church site' ), $pickle ), kcsso_access_group_kind( $g( 'Softball site' ), $pickle ) ), array( '', '', '' ) );
check( 'church: a pickle built-in group is refused', kcsso_access_group_kind( $g( 'Pickle hosts' ), $church ), '' );
check( 'church: a group the pickle screen made is refused', kcsso_access_group_kind( $pickle_made, $church ), '' );
check( 'church: its own groups as in 0.6.0', array( kcsso_access_group_kind( $g( 'Church admins' ), $church ), kcsso_access_group_kind( $church_made, $church ) ), array( 'builtin', 'hub' ) );
check( 'church: a church-named group with the pickle attribute too is refused', kcsso_access_group_kind( $g( 'Church access: Mixed', array( 'church-access-role' => array( 'x' ), 'pickle-access-role' => array( 'x' ) ) ), $church ), '' );
check( 'softball: its own group, and none of the others', array( kcsso_access_group_kind( $g( 'Softball access: Umps', array( 'softball-access-role' => array( 'softball_umps' ) ) ), $softball ), kcsso_access_group_kind( $church_made, $softball ), kcsso_access_group_kind( $pickle_made, $softball ), kcsso_access_group_kind( $g( 'Church members' ), $softball ) ), array( 'hub', '', '', '' ) );
check( 'softball: its built-in groups', array_map( function ( $name ) use ( $g, $softball ) { return kcsso_access_group_kind( $g( $name ), $softball ); }, array_values( $sball_groups ) ), array( 'builtin', 'builtin', 'builtin', 'builtin' ) );
check( 'softball: a pickle built-in group and site groups are refused', array( kcsso_access_group_kind( $g( 'Pickle hosts' ), $softball ), kcsso_access_group_kind( $g( 'Softball site' ), $softball ), kcsso_access_group_kind( $g( 'Pickle site' ), $softball ) ), array( '', '', '' ) );
check( 'pickle and church: softball built-in groups are refused', array( kcsso_access_group_kind( $g( 'Softball players' ), $pickle ), kcsso_access_group_kind( $g( 'Softball league managers' ), $church ) ), array( '', '' ) );
$e = kcsso_access_new_group_allowed( 'Softball players', 'softball_players', $softball );
check( 'softball: a built-in group name is taken', is_wp_error( $e ) ? $e->get_error_code() : '', 'kcsso_access_taken' );

// Making a group: only a name with this site's prefix, for a role that is not administrator.
check( 'pickle may make "Pickle access: Bar crew"', kcsso_access_new_group_allowed( 'Pickle access: Bar crew', 'pickle_bar-crew', $pickle ), true );
$e = kcsso_access_new_group_allowed( 'Church access: Bar crew', 'pickle_bar-crew', $pickle );
check( 'pickle may not make a church-named group', array( is_wp_error( $e ), is_wp_error( $e ) ? $e->get_error_code() : '' ), array( true, 'kcsso_access_refused' ) );
check( 'the refusal names the prefix', is_wp_error( $e ) && false !== strpos( $e->get_error_message(), '"Pickle access: "' ), true );
$e = kcsso_access_new_group_allowed( 'Pickle hosts', 'pickle_hosts', $pickle );
check( 'a built-in group name is taken', is_wp_error( $e ) ? $e->get_error_code() : '', 'kcsso_access_taken' );
check( 'nor a site group, an administrator group, a path or an empty role', array(
	is_wp_error( kcsso_access_new_group_allowed( 'Pickle site', 'x', $pickle ) ),
	is_wp_error( kcsso_access_new_group_allowed( 'Pickle access: Boss', 'administrator', $pickle ) ),
	is_wp_error( kcsso_access_new_group_allowed( 'Pickle access: a/b', 'x', $pickle ) ),
	is_wp_error( kcsso_access_new_group_allowed( 'Pickle access: Empty', '', $pickle ) ),
), array( true, true, true, true ) );
check( 'church may make "Church access: Greeters" as before', kcsso_access_new_group_allowed( 'Church access: Greeters', 'church_greeters', $church ), true );

// Site access group names are never access roles.
check( 'site group names', array( kcsso_is_site_group_name( 'Church site' ), kcsso_is_site_group_name( 'pickle site' ), kcsso_is_site_group_name( 'Other site' ) ), array( true, true, true ) );
check( 'names that are not site groups', array( kcsso_is_site_group_name( 'Website team' ), kcsso_is_site_group_name( 'Pickle access: Web site' ), kcsso_is_site_group_name( 'Church members' ) ), array( false, false, false ) );

// The kcsso_site_profile filter can change the profile; what it returns is checked.
$GLOBALS['kcsso_test_filters']['kcsso_site_profile'] = function ( $p, $client_id ) {
	$p['builtin_groups'] = array( 'conference_greeters' => 'Conference greeters', 'administrator' => 'Conference site admins', 7 => 'x' );
	$p['group_prefix']   = 'Conference role: ';
	$p['attribute']      = array( 'not a string' );
	return $p;
};
$f = kcsso_site_profile();
check( 'filter: built-in groups changed, administrator and odd entries dropped', $f['builtin_groups'], array( 'conference_greeters' => 'Conference greeters' ) );
check( 'filter: prefix changed, a broken attribute falls back', array( $f['group_prefix'], $f['attribute'] ), array( 'Conference role: ', 'conference-access-role' ) );
check( 'filter: used by the defaults', array( kcsso_default_role_map(), kcsso_access_group_prefix() ), array( array( 'conference_greeters' => 'conference_greeters' ), 'Conference role: ' ) );
$GLOBALS['kcsso_test_filters']['kcsso_site_profile'] = function () {
	return 'nonsense';
};
check( 'filter: nonsense gives the client id\'s own profile (the conference\'s)', kcsso_site_profile(), $conference );
$GLOBALS['kcsso_test_filters']['kcsso_site_profile'] = function ( $p ) {
	$p['builtin_groups']['um_church-member'] = 'Church members';
	return $p;
};
check( 'filter: even a filter cannot make "Church members" a conference group', kcsso_access_group_kind( $g( 'Church members' ) ), '' );
$GLOBALS['kcsso_test_filters'] = array();

// kcsso_role_map(): the profile's roles (or KCSSO_ROLE_MAP), then the kcsso_role_map filter, keeping roles that exist here.
if ( ! function_exists( 'add_action' ) ) {
	function add_action() {}
}
if ( ! function_exists( 'get_role' ) ) {
	function get_role( $role ) {
		return in_array( $role, $GLOBALS['kcsso_test_roles'], true ) ? (object) array( 'name' => $role ) : null;
	}
}
require_once dirname( __DIR__, 3 ) . '/plugins/clc-keycloak/includes/role-sync.php';
$GLOBALS['kcsso_test_filters'] = array(
	'kcsso_site_profile' => function () {
		return kcsso_site_profile_for( 'stlukes-clc' );
	},
);
$GLOBALS['kcsso_test_roles'] = array_merge( array( 'subscriber', 'administrator', 'church_greeters' ), $church_06 );
check( 'church: kcsso_role_map as in 0.6.0', kcsso_role_map(), array_combine( $church_06, $church_06 ) );
$GLOBALS['kcsso_test_filters']['kcsso_role_map'] = function ( $map ) {
	$map['group:Church access: Greeters'] = 'church_greeters';
	$map['group:Church access: Gone']     = 'church_gone';
	$map['sneaky']                        = 'administrator';
	return $map;
};
check( 'church: the kcsso_role_map filter still adds roles made on the screen', kcsso_role_map(), array_combine( $church_06, $church_06 ) + array( 'group:Church access: Greeters' => 'church_greeters' ) );
$GLOBALS['kcsso_test_filters'] = array(
	'kcsso_site_profile' => function () {
		return kcsso_site_profile_for( 'partyatthepickle' );
	},
);
$GLOBALS['kcsso_test_roles'] = array( 'subscriber', 'administrator', 'pap_host', 'um_brewer', 'um_church-member' );
check( 'pickle: kcsso_role_map has Host and Brewer only', kcsso_role_map(), array( 'pap_host' => 'pap_host', 'um_brewer' => 'um_brewer' ) );
check( 'pickle: the site group name for wording', kcsso_site_group_name(), 'Pickle site' );
$GLOBALS['kcsso_test_roles'] = array( 'subscriber', 'administrator' );
check( 'pickle without its roles: role sync is not used', kcsso_role_map(), array() );
$GLOBALS['kcsso_test_filters'] = array(
	'kcsso_site_profile' => function () {
		return kcsso_site_profile_for( 'slushsoftball' );
	},
);
$GLOBALS['kcsso_test_roles'] = array( 'subscriber', 'administrator', 'sp_player', 'sball_league_manager', 'sball_team_manager', 'sball_scorekeeper', 'sball_player_role', 'pap_host' );
check( 'softball: kcsso_role_map has its four roles only (not sp_player, subscriber or administrator)', kcsso_role_map(), array_combine( array_keys( $sball_groups ), array_keys( $sball_groups ) ) );
check( 'softball: the site group name for wording', kcsso_site_group_name(), 'Softball site' );
$GLOBALS['kcsso_test_roles'] = array( 'subscriber', 'administrator', 'sball_player_role' );
check( 'softball: only roles that exist on the site are managed', kcsso_role_map(), array( 'sball_player_role' => 'sball_player_role' ) );
$GLOBALS['kcsso_test_roles'] = array( 'subscriber', 'administrator', 'sp_player' );
check( 'softball without the church-softball roles: role sync is not used', kcsso_role_map(), array() );
$GLOBALS['kcsso_test_filters'] = array();
