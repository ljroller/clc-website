<?php
/**
 * Only administrators see WordPress's back office. Everyone else gets no toolbar, and /wp-admin/ sends them to the
 * Manage area when they may use it (plugin clc-manage), else home (AJAX and admin-post still work, the site's own
 * forms use them). After signing in,
 * everyone goes back to the page they came from, or home.
 *
 * @package CLC_Access
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Does the signed-in person keep wp-admin and the toolbar?
 *
 * @param int $user_id User id, 0 for the current one.
 * @return bool
 */
function clc_access_user_keeps_wp_admin( $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	return clc_access_keeps_wp_admin(
		array(
			'edit_posts'     => user_can( $user_id, 'edit_posts' ),
			'edit_pages'     => user_can( $user_id, 'edit_pages' ),
			'manage_options' => user_can( $user_id, 'manage_options' ),
		)
	);
}

add_filter( 'show_admin_bar', 'clc_access_toolbar' );
/**
 * No toolbar for anyone but administrators.
 *
 * @param bool $show Shown.
 * @return bool
 */
function clc_access_toolbar( $show ) {
	if ( is_user_logged_in() && ! clc_access_user_keeps_wp_admin() ) {
		return false;
	}
	return $show;
}

add_action( 'admin_init', 'clc_access_keep_out_of_admin', 1 );
/** /wp-admin/ sends everyone but administrators to the Manage area or home. AJAX, admin-post and cron go through. */
function clc_access_keep_out_of_admin() {
	if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( (string) wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared only.
	if ( in_array( $script, array( 'admin-ajax.php', 'admin-post.php', 'async-upload.php' ), true ) ) {
		return;
	}
	if ( ! is_user_logged_in() || clc_access_user_keeps_wp_admin() ) {
		return;
	}
	$to = ( function_exists( 'clc_manage_my_tabs' ) && clc_manage_my_tabs() ) ? home_url( '/manage/' ) : home_url( '/' );
	wp_safe_redirect( $to );
	exit;
}

add_filter( 'login_redirect', 'clc_access_login_landing', 50, 3 );
/**
 * After signing in (WordPress's form, or the Keycloak sign-in, which applies this same filter): the page asked for,
 * else home. Never the dashboard by default.
 *
 * @param string $redirect_to Where WordPress would go.
 * @param string $requested   The address asked for, '' when none.
 * @param mixed  $user        The user, or an error.
 * @return string
 */
function clc_access_login_landing( $redirect_to, $requested = '', $user = null ) {
	if ( ! $user instanceof WP_User ) {
		return $redirect_to;
	}
	$home      = home_url( '/' );
	$requested = (string) $requested;
	// WordPress's own sign-in form fills in the dashboard when nothing was asked for: that is no request.
	if ( untrailingslashit( $requested ) === untrailingslashit( admin_url() ) ) {
		$requested = '';
	}
	$url = clc_access_landing( $requested, $home );
	return wp_validate_redirect( $url, $home );
}
