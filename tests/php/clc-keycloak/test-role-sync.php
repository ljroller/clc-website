<?php
// Role sync: what a sign-in would change in a person's church access roles (kcsso_role_sync_plan).
$map = array(
	'um_church-member'      => 'um_church-member',
	'um_conference-members' => 'um_conference-members',
	'um_church-admin'       => 'um_church-admin',
	'um_church-head-slug'   => 'um_church-head-slug',
	'um_church-head-scrub'  => 'um_church-head-scrub',
);
$tok = function ( $roles ) {
	return array( 'email' => 'x@example.com', 'kcsso_roles' => $roles );
};
$p = kcsso_role_sync_plan( $tok( array( 'access', 'um_church-member' ) ), array( 'um_church-member' ), $map, false );
check( 'a member who is in "Church members": nothing changes', $p, array( 'status' => 'match', 'add' => array(), 'remove' => array() ) );

$p = kcsso_role_sync_plan( $tok( array( 'access' ) ), array( 'um_church-member' ), $map, false );
check( 'a member not in "Church members": the role would go, and subscriber keeps the account usable', array( $p['status'], $p['add'], $p['remove'] ), array( 'change', array( 'subscriber' ), array( 'um_church-member' ) ) );

$p = kcsso_role_sync_plan( $tok( array( 'access', 'um_church-admin' ) ), array( 'subscriber', 'um_church-member' ), $map, false );
check( 'moved from member to church admin; subscriber is not ours to touch', array( $p['add'], $p['remove'] ), array( array( 'um_church-admin' ), array( 'um_church-member' ) ) );

$p = kcsso_role_sync_plan( $tok( array( 'access', 'um_conference-members' ) ), array( 'um_conference-members' ), $map, false );
check( 'a conference member matches', $p['status'], 'match' );

$p = kcsso_role_sync_plan( $tok( array( 'access' ) ), array( 'administrator', 'um_church-member' ), $map, true );
check( 'administrators are never touched', $p, array( 'status' => 'admin', 'add' => array(), 'remove' => array() ) );

$p = kcsso_role_sync_plan( array( 'email' => 'x@example.com' ), array( 'um_church-member' ), $map, false );
check( 'no kcsso_roles in the token: nothing is removed', array( $p['status'], $p['remove'] ), array( 'no_roles_in_token', array() ) );

$p = kcsso_role_sync_plan( $tok( array( 'access', 'um_church-member' ) ), array( 'um_church-member' ), array(), false );
check( 'a site with no managed roles (an empty map): inactive', $p['status'], 'inactive' );

$p = kcsso_role_sync_plan( $tok( array( 'access', 'um_church-member', 'um_church-head-slug', 'not-a-role', 7 ) ), array( 'editor', 'um_church-member' ), $map, false );
check( 'a crew head is added; editor and unknown token roles are ignored', array( $p['add'], $p['remove'] ), array( array( 'um_church-head-slug' ), array() ) );

$p = kcsso_role_sync_plan( $tok( array( 'access', 'um_church-member' ) ), array(), $map, false );
check( 'someone with no role at all gets the member role, and no fallback', array( $p['add'], $p['remove'] ), array( array( 'um_church-member' ), array() ) );

$p = kcsso_role_sync_plan( $tok( array( 'access' ) ), array( 'um_church-member', 'um_church-head-scrub' ), $map, false, 'um_church-visitor' );
check( 'the fallback is the site default role when one is given', $p['add'], array( 'um_church-visitor' ) );

$p = kcsso_role_sync_plan( $tok( 'um_church-member' ), array( 'um_church-member' ), $map, false );
check( 'a kcsso_roles that is not a list counts as missing', $p['status'], 'no_roles_in_token' );
