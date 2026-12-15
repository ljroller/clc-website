<?php
/**
 * The Conference admin role and the two powers, kept in place on activation and after every update (an update through
 * the installer does not run the activation hook, so a stored version number decides).
 *
 * @package CLC_Access
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Make sure the Conference admin role exists with exactly its powers, and administrators hold both powers.
 * The role is clc-keycloak's built-in conference role, so role sync manages who holds it.
 */
function clc_access_ensure_roles() {
	$caps = array(
		'read'                => true,
		CLC_ACCESS_CAP_MANAGE => true,
		CLC_ACCESS_CAP_ASSIGN => true,
	);
	$role = get_role( CLC_ACCESS_ADMIN_ROLE );
	if ( ! $role ) {
		add_role( CLC_ACCESS_ADMIN_ROLE, 'Conference admin', $caps );
	} else {
		foreach ( $caps as $cap => $grant ) {
			if ( empty( $role->capabilities[ $cap ] ) ) {
				$role->add_cap( $cap, $grant );
			}
		}
	}
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( array( CLC_ACCESS_CAP_MANAGE, CLC_ACCESS_CAP_ASSIGN ) as $cap ) {
			if ( empty( $admin->capabilities[ $cap ] ) ) {
				$admin->add_cap( $cap );
			}
		}
	}
}

/** On activation: roles, the screen's address. */
function clc_access_activate() {
	clc_access_ensure_roles();
	clc_access_add_rewrite_rules();
	flush_rewrite_rules( false );
	update_option( 'clc_access_version', CLC_ACCESS_VERSION, false );
}

/**
 * On deactivation the screen's address goes. Roles stay: the people holding them keep their access and role sync keeps
 * Conference admin in step.
 */
function clc_access_deactivate() {
	flush_rewrite_rules( false );
}

add_action( 'init', 'clc_access_maybe_upgrade', 20 );
/** After an install or update: the same as activation, once per version. */
function clc_access_maybe_upgrade() {
	if ( CLC_ACCESS_VERSION === get_option( 'clc_access_version' ) ) {
		return;
	}
	clc_access_ensure_roles();
	flush_rewrite_rules( false );
	update_option( 'clc_access_version', CLC_ACCESS_VERSION, false );
}
