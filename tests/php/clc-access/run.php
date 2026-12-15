<?php
/**
 * CLC Access: the screen's pure decisions (plugins/clc-access/includes/rules.php), with no WordPress.
 *   php tests/php/clc-access/run.php
 */

define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__, 3 ) . '/plugins/clc-access/includes/rules.php';

$pass = 0;
$fail = array();
function check( $name, $got, $want ) {
	global $pass, $fail;
	if ( $got === $want ) {
		++$pass;
	} else {
		$fail[] = "$name\n  got:  " . var_export( $got, true ) . "\n  want: " . var_export( $want, true );
	}
}

$made = array( 'conference_secretary', 'conference_devotion-writers' );

/* ---- who may give or take which role ---- */
// Conference admin (manage).
check( 'manage gives Conference admin', clc_access_may_change_holder( true, true, 'clc_conference-admin', $made ), true );
check( 'manage takes Conference admin', clc_access_may_change_holder( true, true, 'clc_conference-admin', $made, false, false ), true );
check( 'manage gives a made role', clc_access_may_change_holder( true, false, 'conference_secretary', $made ), true );
check( 'manage gives self a made role', clc_access_may_change_holder( true, true, 'conference_secretary', $made, true, true ), true );
check( 'manage never gives administrator', clc_access_may_change_holder( true, true, 'administrator', $made ), false );
check( 'manage never gives an outside role', clc_access_may_change_holder( true, true, 'editor', $made ), false );
check( 'manage never gives an unlisted conference_ role', clc_access_may_change_holder( true, true, 'conference_ghost', $made ), false );
check( 'a listed role without the prefix is refused', clc_access_may_change_holder( true, true, 'editor', array( 'editor' ) ), false );
// Assign officers alone.
check( 'assign gives a made role', clc_access_may_change_holder( false, true, 'conference_secretary', $made ), true );
check( 'assign takes a made role', clc_access_may_change_holder( false, true, 'conference_secretary', $made, false, false ), true );
check( 'assign never gives Conference admin', clc_access_may_change_holder( false, true, 'clc_conference-admin', $made ), false );
check( 'assign never takes Conference admin', clc_access_may_change_holder( false, true, 'clc_conference-admin', $made, false, false ), false );
check( 'assign never gives administrator', clc_access_may_change_holder( false, true, 'administrator', $made ), false );
check( 'assign cannot give self a role', clc_access_may_change_holder( false, true, 'conference_secretary', $made, true, true ), false );
check( 'assign may take own role (lockout checked apart)', clc_access_may_change_holder( false, true, 'conference_secretary', $made, true, false ), true );
// Neither.
check( 'nobody without a power', clc_access_may_change_holder( false, false, 'conference_secretary', $made ), false );
check( 'open with manage', clc_access_may_open( true, false ), true );
check( 'open with assign', clc_access_may_open( false, true ), true );
check( 'not open without', clc_access_may_open( false, false ), false );
check( 'shape roles needs manage', array( clc_access_may_shape_roles( true ), clc_access_may_shape_roles( false ) ), array( true, false ) );
check( 'administrators protected', clc_access_target_protected( array( 'subscriber', 'administrator' ) ), true );
check( 'super admin protected', clc_access_target_protected( array( 'subscriber' ), true ), true );
check( 'members not protected', clc_access_target_protected( array( 'subscriber', 'conference_secretary' ) ), false );

/* ---- self-lockout ---- */
$caps = array(
	'administrator'               => array( 'manage_options' => true, 'clc_manage_access_roles' => true, 'clc_assign_officers' => true ),
	'clc_conference-admin'        => array( 'read' => true, 'clc_manage_access_roles' => true, 'clc_assign_officers' => true ),
	'conference_secretary'        => array( 'read' => true, 'clc_assign_officers' => true ),
	'conference_devotion-writers' => array( 'read' => true, 'edit_posts' => true, 'upload_files' => true ),
	'subscriber'                  => array( 'read' => true ),
);
check( 'own last screen role: self', clc_access_removal_blocked( array( 'subscriber', 'clc_conference-admin' ), 'clc_conference-admin', $caps, true, 5 ), 'self' );
check( 'own role, another still opens it', clc_access_removal_blocked( array( 'clc_conference-admin', 'conference_secretary' ), 'clc_conference-admin', $caps, true, 0 ), '' );
check( 'own role that never opened it', clc_access_removal_blocked( array( 'clc_conference-admin', 'conference_devotion-writers' ), 'conference_devotion-writers', $caps, true, 0 ), '' );
check( 'last person who can run it: last', clc_access_removal_blocked( array( 'subscriber', 'clc_conference-admin' ), 'clc_conference-admin', $caps, false, 0 ), 'last' );
check( 'last assigner, nobody else: last', clc_access_removal_blocked( array( 'conference_secretary' ), 'conference_secretary', $caps, false, 0 ), 'last' );
check( 'someone else remains', clc_access_removal_blocked( array( 'subscriber', 'clc_conference-admin' ), 'clc_conference-admin', $caps, false, 1 ), '' );
check( 'role they do not hold', clc_access_removal_blocked( array( 'subscriber' ), 'clc_conference-admin', $caps, true, 0 ), '' );
check( 'roles open screen', clc_access_roles_open_screen( array( 'subscriber', 'conference_secretary' ), $caps ), true );
check( 'roles do not open screen', clc_access_roles_open_screen( array( 'subscriber', 'conference_devotion-writers' ), $caps ), false );
check( 'unknown role opens nothing', clc_access_roles_open_screen( array( 'ghost' ), $caps ), false );

/* ---- naming ---- */
check( 'slug', clc_access_slug( 'Devotion Writers' ), 'devotion-writers' );
check( 'slug punctuation', clc_access_slug( "Pastors' Conference (East) & Co." ), 'pastors-conference-east-co' );
check( 'slug accents', clc_access_slug( 'Évangélisation Söhne' ), 'evangelisation-sohne' );
check( 'slug empty', clc_access_slug( '---' ), 'role' );
check( 'slug length', strlen( clc_access_slug( str_repeat( 'abcdefghij ', 8 ) ) ) <= 40, true );
check( 'slug no edge hyphen', clc_access_slug( str_repeat( 'abcdefghi ', 8 ) ), 'abcdefghi-abcdefghi-abcdefghi-abcdefghi' );
check( 'role name', clc_access_role_name_for( 'Secretary', array( 'subscriber' ) ), 'conference_secretary' );
check( 'role name taken', clc_access_role_name_for( 'Secretary', array( 'conference_secretary', 'conference_secretary-2' ) ), 'conference_secretary-3' );
check( 'group name', clc_access_group_name_for( 'Secretary' ), 'Conference access: Secretary' );
check( 'made role name ok', clc_access_is_made_role_name( 'conference_secretary-2' ), true );
check( 'made role name not admin', clc_access_is_made_role_name( 'clc_conference-admin' ), false );
check( 'made role name no bare prefix', clc_access_is_made_role_name( 'conference_' ), false );
check( 'label ok', clc_access_check_label( '  Devotion   writers ', array( 'Subscriber' ) ), array( 'label' => 'Devotion writers', 'error' => '' ) );
check( 'label taken any case', clc_access_check_label( 'conference ADMIN', array( 'Conference admin' ) )['error'] !== '', true );
check( 'label empty', clc_access_check_label( '' )['error'], 'Please give the role a name.' );
check( 'label short', clc_access_check_label( 'A' )['error'], 'A role name needs 2 to 40 characters.' );
check( 'label long', clc_access_check_label( str_repeat( 'a', 41 ) )['error'], 'A role name needs 2 to 40 characters.' );
check( 'label bad chars', clc_access_check_label( 'Admins <b>' )['error'] !== '', true );
check( 'label slash refused', clc_access_check_label( 'A/B' )['error'] !== '', true );
check( 'label administrator refused', clc_access_check_label( 'Administrator' )['error'] !== '', true );
check( 'label unicode ok', clc_access_check_label( 'Kirchenrat Süd' )['error'], '' );

/* ---- powers -> caps ---- */
check( 'no powers: read only', clc_access_caps_for_powers( array() ), array( 'read' ) );
check( 'assign', clc_access_caps_for_powers( array( 'assign' ) ), array( 'read', 'clc_assign_officers' ) );
check( 'write', clc_access_caps_for_powers( array( 'write' ) ), array( 'read', 'edit_posts', 'upload_files' ) );
check( 'publish brings write', clc_access_caps_for_powers( array( 'publish' ) ), array( 'read', 'edit_posts', 'upload_files', 'publish_posts', 'edit_published_posts', 'edit_others_posts' ) );
check( 'pages', clc_access_caps_for_powers( array( 'pages' ) ), array( 'read', 'edit_pages', 'edit_published_pages', 'edit_others_pages', 'edit_private_pages', 'read_private_pages', 'upload_files' ) );
check( 'pages never publish or delete pages', array_values( array_intersect( clc_access_caps_for_powers( array( 'pages' ) ), array( 'publish_pages', 'delete_pages', 'delete_others_pages', 'delete_published_pages' ) ) ), array() );
check( 'unknown keys dropped', clc_access_caps_for_powers( array( 'admin', 'manage_options', 'write' ) ), array( 'read', 'edit_posts', 'upload_files' ) );
check( 'not an array', clc_access_caps_for_powers( 'publish' ), array( 'read' ) );
check( 'clean order and once', clc_access_clean_powers( array( 'publish', 'assign', 'assign' ) ), array( 'assign', 'write', 'publish' ) );
$all_caps = clc_access_caps_for_powers( array_keys( clc_access_power_list() ) );
$never    = array( 'manage_options', 'edit_users', 'promote_users', 'publish_pages', 'delete_pages', 'delete_others_posts', 'create_users', 'delete_users', 'list_users', 'clc_manage_access_roles', 'activate_plugins', 'unfiltered_html' );
check( 'no admin power ever', array_values( array_intersect( $all_caps, $never ) ), array() );
foreach ( clc_access_power_list() as $key => $power ) {
	check( "power $key has no denied cap", array_values( array_intersect( $power['caps'], clc_access_denied_caps() ) ), array() );
}
check( 'powers offered', array_keys( clc_access_power_list() ), array( 'assign', 'write', 'publish', 'pages' ) );
check( 'powers from caps', clc_access_powers_from_caps( array( 'read' => true, 'clc_assign_officers' => true, 'edit_posts' => true ) ), array( 'assign' ) );
check( 'powers from caps all', clc_access_powers_from_caps( array_fill_keys( $all_caps, true ) ), array( 'assign', 'write', 'publish', 'pages' ) );
check( 'powers from false caps', clc_access_powers_from_caps( array( 'edit_posts' => false, 'upload_files' => true ) ), array() );
check( 'Conference admin powers', clc_access_powers_from_caps( $caps['clc_conference-admin'] ), array( 'assign' ) );

/* ---- wp-admin and landing ---- */
check( 'member: no wp-admin', clc_access_keeps_wp_admin( array( 'edit_posts' => false, 'edit_pages' => false, 'manage_options' => false ) ), false );
check( 'writer has no wp-admin', clc_access_keeps_wp_admin( array( 'edit_posts' => true ) ), false );
check( 'page editor has no wp-admin', clc_access_keeps_wp_admin( array( 'edit_pages' => true, 'edit_posts' => true ) ), false );
check( 'admin keeps wp-admin', clc_access_keeps_wp_admin( array( 'manage_options' => true ) ), true );
check( 'landing: page came from', clc_access_landing( 'https://example.org/2016/05/02/x/', 'https://example.org/' ), 'https://example.org/2016/05/02/x/' );
check( 'landing: else home', clc_access_landing( '', 'https://example.org/' ), 'https://example.org/' );

echo "clc-access: {$pass} passed, " . count( $fail ) . " failed.\n";
if ( $fail ) {
	echo implode( "\n", $fail ), "\n";
	exit( 1 );
}
exit( 0 );
