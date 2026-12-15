<?php
/**
 * Who may open what, and keeping WordPress's dashboard for administrators only: no toolbar for anyone else, wp-admin
 * sends them to the Manage area (or home), Edit links on the site open the Manage area, and the theme's old
 * /new-devotion/ address opens the new devotion form here.
 *
 * @package CLC_Manage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The tabs the signed-in person may open.
 *
 * @return string[]
 */
function clc_manage_my_tabs() {
	if ( ! is_user_logged_in() ) {
		return array();
	}
	return clc_manage_tabs_for(
		array(
			'edit_posts'   => current_user_can( 'edit_posts' ),
			'upload_files' => current_user_can( 'upload_files' ),
			'edit_pages'   => current_user_can( 'edit_pages' ),
			'roles'        => function_exists( 'clc_access_can_manage' )
				&& ( current_user_can( 'clc_manage_access_roles' ) || current_user_can( 'clc_assign_officers' ) ),
		)
	);
}

/**
 * May the signed-in person open this tab?
 *
 * @param string $tab Tab key.
 * @return bool
 */
function clc_manage_can( $tab ) {
	return in_array( $tab, clc_manage_my_tabs(), true );
}

/**
 * An address in the Manage area.
 *
 * @param string     $tab  Tab key, '' for the Manage home.
 * @param string|int $item 'new', a post id, or ''.
 * @param array      $args Query arguments.
 * @return string
 */
function clc_manage_url( $tab = '', $item = '', $args = array() ) {
	if ( 'roles' === $tab ) {
		return home_url( '/manage/roles/' );
	}
	$path = 'manage/';
	if ( '' !== (string) $tab ) {
		$path .= $tab . '/';
		if ( '' !== (string) $item ) {
			$path .= rawurlencode( (string) $item ) . '/';
		}
	}
	$url = home_url( '/' . $path );
	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * The Manage editor for a post or page, by what it is.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function clc_manage_edit_url( $post ) {
	if ( 'page' === $post->post_type ) {
		return clc_manage_url( 'pages', $post->ID );
	}
	return clc_manage_url( has_category( CLC_MANAGE_DEVOTIONS_CAT, $post ) ? 'devotions' : 'posts', $post->ID );
}

add_filter( 'show_admin_bar', 'clc_manage_toolbar', 20 );
/**
 * The toolbar is for administrators only.
 *
 * @param bool $show Shown.
 * @return bool
 */
function clc_manage_toolbar( $show ) {
	if ( is_user_logged_in() && ! clc_manage_keeps_wp_admin( current_user_can( 'manage_options' ) ) ) {
		return false;
	}
	return $show;
}

add_action( 'admin_init', 'clc_manage_keep_out_of_admin', 0 );
/** wp-admin sends everyone but administrators to the Manage area, or home. AJAX, admin-post, uploads and cron go through. */
function clc_manage_keep_out_of_admin() {
	if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( (string) wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared only.
	if ( in_array( $script, array( 'admin-ajax.php', 'admin-post.php', 'async-upload.php' ), true ) ) {
		return;
	}
	if ( ! is_user_logged_in() || clc_manage_keeps_wp_admin( current_user_can( 'manage_options' ) ) ) {
		return;
	}
	wp_safe_redirect( clc_manage_admin_bounce( (bool) clc_manage_my_tabs(), clc_manage_url(), home_url( '/' ) ) );
	exit;
}

add_filter( 'get_edit_post_link', 'clc_manage_edit_link', 20, 2 );
/**
 * Edit links on the site open the Manage area for everyone but administrators.
 *
 * @param string|null $link    wp-admin link.
 * @param int         $post_id Post.
 * @return string|null
 */
function clc_manage_edit_link( $link, $post_id ) {
	if ( ! $link || current_user_can( 'manage_options' ) ) {
		return $link;
	}
	$post = get_post( $post_id );
	if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return $link;
	}
	return clc_manage_edit_url( $post );
}

add_action( 'template_redirect', 'clc_manage_old_devotion_address', -1 );
/** The theme's /new-devotion/ form now lives at /manage/devotions/new/. */
function clc_manage_old_devotion_address() {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( (string) wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared only.
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '' !== $home && 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	if ( 'new-devotion' === trim( $path, '/' ) ) {
		wp_safe_redirect( clc_manage_url( 'devotions', 'new' ), 301 );
		exit;
	}
}

/** On activation: the area's addresses. */
function clc_manage_activate() {
	clc_manage_add_rewrite_rules();
	flush_rewrite_rules( false );
	update_option( 'clc_manage_version', CLC_MANAGE_VERSION, false );
}

/** On deactivation the addresses go; WordPress's own screens work as before. */
function clc_manage_deactivate() {
	flush_rewrite_rules( false );
}

add_action( 'init', 'clc_manage_maybe_upgrade', 20 );
/** After an install or update through the installer (no activation hook then): the addresses again, once per version. */
function clc_manage_maybe_upgrade() {
	if ( CLC_MANAGE_VERSION === get_option( 'clc_manage_version' ) ) {
		return;
	}
	flush_rewrite_rules( false );
	update_option( 'clc_manage_version', CLC_MANAGE_VERSION, false );
}
