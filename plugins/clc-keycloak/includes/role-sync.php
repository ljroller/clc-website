<?php
/**
 * Role sync (0.4.0): at each sign-in, the person's access roles on this site are set to match Keycloak, where a group per role
 * decides them (on the conference: clc_conference-admin, from the "Conference admins" group). Administrators are never
 * touched. Roles outside the map are never touched.
 *
 * wp-config.php:
 *     define( 'KCSSO_ROLE_SYNC', 'report' );   // report (default): change nothing, record what would change
 *                                              // on: change the roles at sign-in      off: do nothing at all
 *     define( 'KCSSO_ROLE_MAP', array( 'clc_conference-admin' => 'clc_conference-admin' ) );   // optional: Keycloak role => WordPress role
 *
 * From 0.7.0 the built-in roles come from the site's profile (profile.php, chosen by KCSSO_CLIENT_ID): the church's five roles,
 * the pickle's pap_host and um_brewer, and (from 0.8.0) softball's sball_league_manager, sball_team_manager, sball_scorekeeper and
 * sball_player_role (none on softball before 0.8.0); in this copy also the conference's clc_conference-admin. From 0.6.0
 * roles made on a site's Access roles screen (church-members on the church, clc-access on the conference) join the map through
 * the kcsso_role_map filter as 'group:<Keycloak group name>' => WordPress role, read from the token's kcsso_groups field.
 *
 * Only WordPress roles that exist on the site are managed, so a site with none of its profile's roles (and no roles from its
 * screen) does nothing. Nothing here can stop a sign-in: an error is logged and the person is signed in as before.
 * The result of each person's last sign-in is kept in their user meta kcsso_role_sync and shown under Users > Role sync.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function kcsso_role_sync_mode() {
	$mode = defined( 'KCSSO_ROLE_SYNC' ) ? strtolower( (string) KCSSO_ROLE_SYNC ) : 'report';
	return in_array( $mode, array( 'off', 'report', 'on' ), true ) ? $mode : 'report';
}

/** Keycloak role => WordPress role, keeping only WordPress roles that exist here. */
function kcsso_role_map() {
	$map = ( defined( 'KCSSO_ROLE_MAP' ) && is_array( KCSSO_ROLE_MAP ) ) ? KCSSO_ROLE_MAP : kcsso_default_role_map();
	$map = (array) apply_filters( 'kcsso_role_map', $map );
	$out = array();
	foreach ( $map as $kc_role => $wp_role ) {
		if ( is_string( $kc_role ) && is_string( $wp_role ) && 'administrator' !== $wp_role && get_role( $wp_role ) ) {
			$out[ $kc_role ] = $wp_role;
		}
	}
	return $out;
}

function kcsso_user_is_admin( $user ) {
	return in_array( 'administrator', (array) $user->roles, true ) || is_super_admin( $user->ID );
}

/** Called by the sign-in step with the verified token's claims, before the person is logged in. */
function kcsso_sync_roles( $user, $claims ) {
	$mode = kcsso_role_sync_mode();
	if ( 'off' === $mode ) {
		return;
	}
	try {
		$fallback = (string) get_option( 'default_role', 'subscriber' );
		if ( ! get_role( $fallback ) || 'administrator' === $fallback ) {
			$fallback = 'subscriber';
		}
		$plan = kcsso_role_sync_plan( $claims, (array) $user->roles, kcsso_role_map(), kcsso_user_is_admin( $user ), $fallback );
		if ( 'inactive' === $plan['status'] ) {
			return;
		}
		$applied = false;
		if ( 'change' === $plan['status'] ) {
			if ( 'on' === $mode ) {
				foreach ( $plan['add'] as $role ) { // add first, so the account is never left with no role
					$user->add_role( $role );
				}
				foreach ( $plan['remove'] as $role ) {
					$user->remove_role( $role );
				}
				$applied = true;
			}
			kcsso_log(
				sprintf(
					'role sync (%s): user %d %s add [%s] remove [%s]',
					$mode,
					$user->ID,
					$applied ? 'changed:' : 'would',
					implode( ', ', $plan['add'] ),
					implode( ', ', $plan['remove'] )
				)
			);
		}
		update_user_meta(
			$user->ID,
			'kcsso_role_sync',
			array(
				'time'    => time(),
				'mode'    => $mode,
				'status'  => $plan['status'],
				'add'     => $plan['add'],
				'remove'  => $plan['remove'],
				'applied' => $applied,
			)
		);
	} catch ( Throwable $e ) {
		kcsso_log( 'role sync failed for user ' . $user->ID . ': ' . get_class( $e ) );
	}
}

/* ---- Users > Role sync: what the last sign-in of each person found. Administrators only. ---- */

add_action(
	'admin_menu',
	function () {
		if ( ! kcsso_role_map() ) {
			return;
		}
		add_users_page( 'Keycloak role sync', 'Role sync', 'manage_options', 'kcsso-role-sync', 'kcsso_role_sync_page' );
	}
);

function kcsso_role_sync_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$mode    = kcsso_role_sync_mode();
	$profile = kcsso_site_profile();
	$words   = array(
		'report' => 'Report only: nobody\'s roles are changed. This page shows what each person\'s last sign-in would have changed.',
		'on'     => sprintf( 'On: each person\'s %s access roles are set to match Keycloak when they sign in.', $profile['site_word'] ),
		'off'    => 'Off: sign-ins do not look at roles.',
	);
	$status  = array(
		'match'             => 'Matches Keycloak',
		'change'            => 'Differs',
		'admin'             => 'Administrator, not synced',
		'no_roles_in_token' => 'No roles from Keycloak (no sign-in access to this site there), left as is',
	);
	$users   = get_users( array( 'meta_key' => 'kcsso_role_sync', 'fields' => array( 'ID', 'display_name', 'user_email' ) ) );
	$rows    = array();
	foreach ( $users as $u ) {
		$r = get_user_meta( $u->ID, 'kcsso_role_sync', true );
		if ( is_array( $r ) ) {
			$rows[] = array( $u, $r );
		}
	}
	usort(
		$rows,
		function ( $a, $b ) {
			return array( 'change' === $b[1]['status'], $b[1]['time'] ) <=> array( 'change' === $a[1]['status'], $a[1]['time'] );
		}
	);
	$names = wp_roles()->get_names();
	$label = function ( $roles ) use ( $names ) {
		return implode( ', ', array_map( function ( $r ) use ( $names ) { return translate_user_role( $names[ $r ] ?? $r ); }, (array) $roles ) );
	};
	echo '<div class="wrap"><h1>Keycloak role sync</h1>';
	echo '<p>' . esc_html( $words[ $mode ] ) . '</p>';
	echo '<p>Access roles from Keycloak: ' . esc_html( $label( array_values( kcsso_role_map() ) ) ) . '. To change someone\'s role, change their group in Keycloak; it takes effect at their next sign-in.</p>';
	if ( ! $rows ) {
		echo '<p>Nobody has signed in since role sync was installed.</p></div>';
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th>Person</th><th>Last sign-in</th><th>Result</th><th>Would add / added</th><th>Would remove / removed</th></tr></thead><tbody>';
	foreach ( $rows as list( $u, $r ) ) {
		printf(
			'<tr><td>%s<br><small>%s</small></td><td>%s</td><td>%s%s</td><td>%s</td><td>%s</td></tr>',
			esc_html( $u->display_name ),
			esc_html( $u->user_email ),
			esc_html( wp_date( 'M j, Y g:i a', (int) $r['time'] ) ),
			esc_html( $status[ $r['status'] ] ?? $r['status'] ),
			! empty( $r['applied'] ) ? ' (changed)' : '',
			esc_html( $label( $r['add'] ?? array() ) ),
			esc_html( $label( $r['remove'] ?? array() ) )
		);
	}
	echo '</tbody></table></div>';
}
