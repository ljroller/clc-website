<?php
/**
 * The screen's addresses, the sign-in gate and the forms.
 *
 *   /manage/roles/                  every access role
 *   /manage/roles/new/              make a role
 *   /manage/roles/<role>/           a role's powers and people
 *   /manage/roles/<role>/add/       give it to people
 *
 * A rewrite address matches no post, so WordPress would call it a 404 twice: WP::handle_404() sets is_404 again after
 * parse_query, so it is cleared on `wp` too with an explicit 200; and redirect_canonical() would send it home, so that
 * is switched off here. The main query's own post lookup is skipped (posts_pre_query).
 *
 * @package CLC_Access
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'clc_access_add_rewrite_rules' );
/** The screen's rewrite rules and query vars. */
function clc_access_add_rewrite_rules() {
	add_rewrite_rule( '^manage/roles/?$', 'index.php?clc_access=1', 'top' );
	add_rewrite_rule( '^manage/roles/([a-z0-9_-]+)/add/?$', 'index.php?clc_access=1&clc_access_role=$matches[1]&clc_access_add=1', 'top' );
	add_rewrite_rule( '^manage/roles/([a-z0-9_-]+)/?$', 'index.php?clc_access=1&clc_access_role=$matches[1]', 'top' );
}

add_filter( 'query_vars', 'clc_access_query_vars' );
/**
 * @param string[] $vars Public query vars.
 * @return string[]
 */
function clc_access_query_vars( $vars ) {
	return array_merge( $vars, array( 'clc_access', 'clc_access_role', 'clc_access_add' ) );
}

/**
 * Is this the screen? On parse_query and posts_pre_query, the query handed in; otherwise the main one.
 *
 * @param WP_Query|null $query Query.
 * @return bool
 */
function clc_access_is_screen( $query = null ) {
	if ( ! $query instanceof WP_Query ) {
		$query = isset( $GLOBALS['wp_query'] ) ? $GLOBALS['wp_query'] : null;
	}
	return $query instanceof WP_Query && $query->is_main_query() && '1' === (string) $query->get( 'clc_access' );
}

add_action( 'parse_query', 'clc_access_parse_query', 99 );
/**
 * Not the blog home, not a 404. Uses only the query it is handed.
 *
 * @param WP_Query $query Query being parsed.
 */
function clc_access_parse_query( $query ) {
	if ( ! clc_access_is_screen( $query ) ) {
		return;
	}
	$query->is_home    = false;
	$query->is_404     = false;
	$query->is_archive = false;
}

add_filter( 'posts_pre_query', 'clc_access_no_posts', 10, 2 );
/**
 * The screen needs no posts from the database.
 *
 * @param array|null $posts Posts, or null to query.
 * @param WP_Query   $query Query.
 * @return array|null
 */
function clc_access_no_posts( $posts, $query ) {
	return clc_access_is_screen( $query ) ? array() : $posts;
}

add_action( 'wp', 'clc_access_not_a_404', 1 );
/** WP::handle_404() set is_404 again after the (empty) main query: clear it with an explicit 200. */
function clc_access_not_a_404() {
	if ( ! clc_access_is_screen() ) {
		return;
	}
	$GLOBALS['wp_query']->is_404 = false;
	status_header( 200 );
}

add_filter( 'redirect_canonical', 'clc_access_no_canonical' );
/**
 * @param string|false $url Canonical address.
 * @return string|false
 */
function clc_access_no_canonical( $url ) {
	return clc_access_is_screen() ? false : $url;
}

/**
 * The screen's address.
 *
 * @param string $role A role, 'new', or '' for the list.
 * @param bool   $add  The role's "Give it to people" page.
 * @param array  $args Extra query arguments.
 * @return string
 */
function clc_access_url( $role = '', $add = false, $args = array() ) {
	$path = 'manage/roles/';
	if ( '' !== (string) $role ) {
		$path .= rawurlencode( (string) $role ) . '/';
		if ( $add ) {
			$path .= 'add/';
		}
	}
	$url = home_url( '/' . $path );
	return $args ? add_query_arg( array_map( 'rawurlencode', (array) $args ), $url ) : $url;
}

/** @return string This request's address, for the sign-in's way back. */
function clc_access_current_url() {
	$role = sanitize_key( (string) get_query_var( 'clc_access_role' ) );
	return clc_access_url( $role, (bool) get_query_var( 'clc_access_add' ) );
}

add_action( 'template_redirect', 'clc_access_gate', 1 );
/** Visitors go to the sign-in; people without either power go home; forms are carried out, then shown again. */
function clc_access_gate() {
	if ( ! clc_access_is_screen() ) {
		return;
	}
	nocache_headers();
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( clc_access_current_url() ) );
		exit;
	}
	if ( ! clc_access_can_open() ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) && ! empty( $_POST['clc_access_action'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- compared only; nonce checked in clc_access_post().
		clc_access_post();
	}
}

/** @return string[] The forms the screen has. */
function clc_access_actions() {
	return array( 'create_role', 'save_powers', 'delete_role', 'add_people', 'add_email', 'remove_person', 'fix_person' );
}

/**
 * Carry out one of the screen's forms (nonce checked here, powers checked here and again in each change), store any
 * error for the next page, and redirect.
 */
function clc_access_post() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified below before anything changes.
	$uid    = get_current_user_id();
	$post   = wp_unslash( $_POST );
	$action = sanitize_key( (string) ( $post['clc_access_action'] ?? '' ) );
	$role   = sanitize_key( (string) ( $post['clc_access_role'] ?? '' ) );
	// phpcs:enable
	$back_role = 'create_role' === $action ? 'new' : $role;
	$back_add  = in_array( $action, array( 'add_people', 'add_email' ), true ) && empty( $post['clc_access_fix'] );

	if ( ! in_array( $action, clc_access_actions(), true ) ) {
		$next = new WP_Error( 'clc_access_unknown', 'That action is not available.' );
	} elseif ( ! wp_verify_nonce( sanitize_key( (string) ( $post['clc_access_nonce'] ?? '' ) ), 'clc_access_' . $action ) ) {
		$next = new WP_Error( 'clc_access_nonce', 'That form had expired. Please try again.' );
	} elseif ( ! clc_access_can_open() ) {
		$next = new WP_Error( 'clc_access_denied', 'You cannot change access roles.' );
	} else {
		$next = clc_access_handle( $action, $role, $post );
	}

	if ( is_wp_error( $next ) ) {
		set_transient( 'clc_access_err_' . $uid, $next->get_error_message(), 120 );
		set_transient(
			'clc_access_keep_' . $uid,
			array(
				'name'   => sanitize_text_field( (string) ( $post['clc_access_name'] ?? '' ) ),
				'powers' => array_map( 'sanitize_key', (array) ( $post['clc_access_powers'] ?? array() ) ),
				'users'  => array_map( 'absint', (array) ( $post['clc_access_users'] ?? array() ) ),
				'email'  => sanitize_email( (string) ( $post['clc_access_email'] ?? '' ) ),
			),
			120
		);
		$next = clc_access_url( $back_role, $back_add );
	}
	wp_safe_redirect( $next );
	exit;
}

/**
 * One form's change. Returns the address to go to next, or a WP_Error.
 *
 * @param string $action Form.
 * @param string $role   WordPress role it is about.
 * @param array  $post   Unslashed form fields.
 * @return string|WP_Error
 */
function clc_access_handle( $action, $role, $post ) {
	if ( 'create_role' === $action ) {
		if ( ! clc_access_can_manage() ) {
			return new WP_Error( 'clc_access_denied', 'Only a Conference admin can make roles.' );
		}
		$made = clc_access_create( sanitize_text_field( (string) ( $post['clc_access_name'] ?? '' ) ), array_map( 'sanitize_key', (array) ( $post['clc_access_powers'] ?? array() ) ) );
		return is_wp_error( $made ) ? $made : clc_access_url( $made, false, array( 'done' => 'made' ) );
	}

	$info = clc_access_role( $role );
	if ( ! $info ) {
		return new WP_Error( 'clc_access_none', 'That role could not be found. It may have been deleted.' );
	}

	switch ( $action ) {
		case 'save_powers':
			$done = clc_access_set_powers( $role, array_map( 'sanitize_key', (array) ( $post['clc_access_powers'] ?? array() ) ) );
			return is_wp_error( $done ) ? $done : clc_access_url( $role, false, array( 'done' => 'powers' ) );

		case 'delete_role':
			$done = clc_access_delete( $role );
			return is_wp_error( $done ) ? $done : clc_access_url( '', false, array( 'done' => 'deleted', 'name' => $info['label'] ) );

		case 'add_people':
		case 'fix_person':
			$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $post['clc_access_users'] ?? array() ) ) ) ) );
			if ( ! $ids ) {
				return new WP_Error( 'clc_access_nobody', 'Please tick at least one person.' );
			}
			$n = 0;
			foreach ( $ids as $user_id ) {
				$done = clc_access_add_person( $role, $user_id );
				if ( is_wp_error( $done ) ) {
					return $n ? new WP_Error( $done->get_error_code(), 'Gave the role to ' . clc_access_plural( $n ) . ', then stopped: ' . $done->get_error_message() ) : $done;
				}
				++$n;
			}
			return clc_access_url( $role, false, array( 'done' => 'fix_person' === $action ? 'fixed' : 'added', 'n' => $n ) );

		case 'add_email':
			$done = clc_access_add_by_email( $role, (string) ( $post['clc_access_email'] ?? '' ) );
			return is_wp_error( $done ) ? $done : clc_access_url( $role, false, array( 'done' => empty( $post['clc_access_fix'] ) ? 'added' : 'fixed', 'n' => 1 ) );

		case 'remove_person':
			$done = clc_access_remove_person( $role, (string) ( $post['clc_access_email'] ?? '' ) );
			return is_wp_error( $done ) ? $done : clc_access_url( $role, false, array( 'done' => 'removed' ) );
	}
	return new WP_Error( 'clc_access_unknown', 'That action is not available.' );
}

/**
 * "1 person", "3 people".
 *
 * @param int $n Number.
 * @return string
 */
function clc_access_plural( $n ) {
	return (int) $n . ( 1 === (int) $n ? ' person' : ' people' );
}

add_filter( 'template_include', 'clc_access_template', 99 );
/**
 * The screen's own template, which draws the theme's header and footer.
 *
 * @param string $template Template.
 * @return string
 */
function clc_access_template( $template ) {
	return clc_access_is_screen() ? CLC_ACCESS_DIR . 'templates/screen.php' : $template;
}

add_filter( 'document_title_parts', 'clc_access_title' );
/**
 * @param array $parts Title parts.
 * @return array
 */
function clc_access_title( $parts ) {
	if ( clc_access_is_screen() ) {
		$parts['title'] = 'Access roles';
	}
	return $parts;
}

add_filter( 'wp_robots', 'clc_access_robots' );
/**
 * @param array $robots Directives.
 * @return array
 */
function clc_access_robots( $robots ) {
	if ( clc_access_is_screen() ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}

add_filter( 'body_class', 'clc_access_body_class' );
/**
 * @param string[] $classes Body classes.
 * @return string[]
 */
function clc_access_body_class( $classes ) {
	if ( clc_access_is_screen() ) {
		$classes   = array_values( array_diff( $classes, array( 'home', 'blog', 'error404' ) ) );
		$classes[] = 'clc-access-screen';
	}
	return $classes;
}

add_action( 'wp_enqueue_scripts', 'clc_access_assets' );
/** The screen's stylesheet and its name filter. */
function clc_access_assets() {
	if ( ! clc_access_is_screen() ) {
		return;
	}
	wp_enqueue_style( 'clc-access', CLC_ACCESS_URL . 'assets/access.css', array(), CLC_ACCESS_VERSION );
	wp_enqueue_script( 'clc-access', CLC_ACCESS_URL . 'assets/access.js', array(), CLC_ACCESS_VERSION, true );
}
