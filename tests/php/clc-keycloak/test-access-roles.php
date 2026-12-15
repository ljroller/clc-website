<?php
// Access roles (keycloak-sso 0.6.0): roles made on the Church admin hub come from a Keycloak group, through kcsso_groups.
// In this copy an unknown client id is the conference, so the church's checks name the church profile.
require_once dirname( __DIR__, 3 ) . '/plugins/clc-keycloak/includes/access-api.php';
$church_p = kcsso_site_profile_for( 'stlukes-clc' );

$map = array(
	'um_church-member'         => 'um_church-member',
	'um_church-admin'          => 'um_church-admin',
	'group:Church access: Greeters' => 'church_greeters',
);
$tok = function ( $roles, $groups = null ) {
	$t = array( 'email' => 'x@example.com', 'kcsso_roles' => $roles );
	if ( null !== $groups ) {
		$t['kcsso_groups'] = $groups;
	}
	return $t;
};

$p = kcsso_role_sync_plan( $tok( array( 'access', 'um_church-member' ), array( 'Church site', 'Church members', 'Church access: Greeters' ) ), array( 'um_church-member' ), $map, false );
check( 'a hub-made group in kcsso_groups gives its role', array( $p['add'], $p['remove'] ), array( array( 'church_greeters' ), array() ) );

$p = kcsso_role_sync_plan( $tok( array( 'access', 'um_church-member' ), array( '/Church access: Greeters' ) ), array( 'um_church-member', 'church_greeters' ), $map, false );
check( 'a full group path is matched too', $p['status'], 'match' );

$p = kcsso_role_sync_plan( $tok( array( 'access', 'um_church-member' ), array( 'Church site', 'Church members' ) ), array( 'um_church-member', 'church_greeters' ), $map, false );
check( 'leaving the group takes the role away', array( $p['add'], $p['remove'] ), array( array(), array( 'church_greeters' ) ) );

$p = kcsso_role_sync_plan( $tok( array( 'access', 'um_church-member' ) ), array( 'um_church-member', 'church_greeters' ), $map, false );
check( 'with no kcsso_groups in the token, hub-made roles are left alone', $p['status'], 'match' );

$p = kcsso_role_sync_plan( $tok( array( 'access' ) ), array( 'um_church-member', 'church_greeters' ), $map, false );
check( 'with no kcsso_groups, built-in roles still sync', array( $p['add'], $p['remove'] ), array( array(), array( 'um_church-member' ) ) );

$p = kcsso_role_sync_plan( $tok( array( 'access' ), array( 'Church access: Greeters', 7, array( 'x' ) ) ), array(), $map, false );
check( 'odd entries in kcsso_groups are ignored', $p['add'], array( 'church_greeters' ) );

$p = kcsso_role_sync_plan( $tok( array( 'access', 'group:Church access: Greeters' ), array() ), array(), $map, false );
check( 'a client role cannot pose as a group', $p['status'], 'match' );

// The church's built-in groups are as in keycloak-sso 0.8.0 (the realm's church_roles.py lives in the church's private repo).
check( 'church built-in role groups unchanged', kcsso_builtin_role_groups( $church_p ), array(
	'um_church-member'      => 'Church members',
	'um_conference-members' => 'Church conference members',
	'um_church-admin'       => 'Church admins',
	'um_church-head-slug'   => 'Church head slug',
	'um_church-head-scrub'  => 'Church head scrub',
) );

// Only the built-in groups and hub-made groups (top level, carrying the attribute) may be touched.
check( 'built-in group', kcsso_access_group_kind( array( 'name' => 'Church admins', 'path' => '/Church admins' ), $church_p ), 'builtin' );
check( 'hub-made group', kcsso_access_group_kind( array( 'name' => 'Church access: Greeters', 'path' => '/Church access: Greeters', 'attributes' => array( 'church-access-role' => array( 'church_greeters' ) ) ), $church_p ), 'hub' );
check( 'the site access group is refused', kcsso_access_group_kind( array( 'name' => 'Church site', 'path' => '/Church site' ) ), '' );
check( 'a group with an empty attribute is refused', kcsso_access_group_kind( array( 'name' => 'X', 'path' => '/X', 'attributes' => array( 'church-access-role' => array( '' ) ) ) ), '' );
check( 'a subgroup is refused even with the attribute', kcsso_access_group_kind( array( 'name' => 'Church admins', 'path' => '/Admins/Church admins', 'attributes' => array( 'church-access-role' => array( 'x' ) ) ) ), '' );
check( 'nothing is refused', kcsso_access_group_kind( null ), '' );
