<?php
/**
 * The Manage area's addresses, the sign-in gate, the forms and the page template.
 *
 *   /manage/                        the Manage home: one tile per tab the person may open
 *   /manage/devotions/              devotions coming up and published;   /new/ and /<id>/ the devotion form
 *   /manage/posts/                  every other post;                      /new/ and /<id>/ the post form
 *   /manage/files/                  upload files and copy their links
 *   /manage/pages/                  the site's pages;                      /<id>/ change a page
 *   /manage/roles/                  the CLC Access plugin's screen
 *
 * Like CLC Access: the rewrite address matches no post, so the main query is skipped, is_404 is cleared with an
 * explicit 200, and redirect_canonical is switched off.
 *
 * @package CLC_Manage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'clc_manage_add_rewrite_rules' );
/** The area's rewrite rules. */
function clc_manage_add_rewrite_rules() {
	add_rewrite_rule( '^manage/?$', 'index.php?clc_manage=home', 'top' );
	add_rewrite_rule( '^manage/(devotions|posts|files|pages)/?$', 'index.php?clc_manage=$matches[1]', 'top' );
	add_rewrite_rule( '^manage/(devotions|posts|pages)/(new|[0-9]+)/?$', 'index.php?clc_manage=$matches[1]&clc_manage_item=$matches[2]', 'top' );
}

add_filter( 'query_vars', 'clc_manage_query_vars' );
/**
 * @param string[] $vars Public query vars.
 * @return string[]
 */
function clc_manage_query_vars( $vars ) {
	return array_merge( $vars, array( 'clc_manage', 'clc_manage_item' ) );
}

/**
 * Is this a Manage page? For the query handed in, else the main one.
 *
 * @param WP_Query|null $query Query.
 * @return bool
 */
function clc_manage_is_screen( $query = null ) {
	if ( ! $query instanceof WP_Query ) {
		$query = isset( $GLOBALS['wp_query'] ) ? $GLOBALS['wp_query'] : null;
	}
	return $query instanceof WP_Query && $query->is_main_query() && '' !== (string) $query->get( 'clc_manage' );
}

/** @return string The tab asked for: home, devotions, posts, files or pages. */
function clc_manage_current_tab() {
	$tab = sanitize_key( (string) get_query_var( 'clc_manage' ) );
	return in_array( $tab, array( 'home', 'devotions', 'posts', 'files', 'pages' ), true ) ? $tab : 'home';
}

/** @return string The item asked for: 'new', a post id as text, or ''. */
function clc_manage_current_item() {
	$item = (string) get_query_var( 'clc_manage_item' );
	return ( 'new' === $item || ctype_digit( $item ) ) ? $item : '';
}

add_action( 'parse_query', 'clc_manage_parse_query', 99 );
/**
 * Not the blog home, not a 404.
 *
 * @param WP_Query $query Query being parsed.
 */
function clc_manage_parse_query( $query ) {
	if ( ! clc_manage_is_screen( $query ) ) {
		return;
	}
	$query->is_home    = false;
	$query->is_404     = false;
	$query->is_archive = false;
}

add_filter( 'posts_pre_query', 'clc_manage_no_posts', 10, 2 );
/**
 * The area needs no posts from the main query.
 *
 * @param array|null $posts Posts, or null to query.
 * @param WP_Query   $query Query.
 * @return array|null
 */
function clc_manage_no_posts( $posts, $query ) {
	return clc_manage_is_screen( $query ) ? array() : $posts;
}

add_action( 'wp', 'clc_manage_not_a_404', 1 );
/** Clear the 404 that WP::handle_404() set after the empty main query. */
function clc_manage_not_a_404() {
	if ( ! clc_manage_is_screen() ) {
		return;
	}
	$GLOBALS['wp_query']->is_404 = false;
	status_header( 200 );
}

add_filter( 'redirect_canonical', 'clc_manage_no_canonical' );
/**
 * @param string|false $url Canonical address.
 * @return string|false
 */
function clc_manage_no_canonical( $url ) {
	return clc_manage_is_screen() ? false : $url;
}

add_filter( 'wp_robots', 'clc_manage_robots' );
/**
 * Search engines stay out.
 *
 * @param array $robots Directives.
 * @return array
 */
function clc_manage_robots( $robots ) {
	if ( clc_manage_is_screen() ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}

add_filter( 'document_title_parts', 'clc_manage_title' );
/**
 * The browser tab's title.
 *
 * @param array $parts Title parts.
 * @return array
 */
function clc_manage_title( $parts ) {
	if ( clc_manage_is_screen() ) {
		$tabs          = clc_manage_tabs();
		$tab           = clc_manage_current_tab();
		$parts['title'] = 'home' === $tab ? 'Manage' : 'Manage: ' . $tabs[ $tab ];
	}
	return $parts;
}

/** @return string This request's address, for the sign-in's way back. */
function clc_manage_current_url() {
	$tab = clc_manage_current_tab();
	return clc_manage_url( 'home' === $tab ? '' : $tab, clc_manage_current_item() );
}

add_action( 'template_redirect', 'clc_manage_gate', 1 );
/** Visitors go to the sign-in; people without the tab go to the Manage home (or home); forms are carried out. */
function clc_manage_gate() {
	if ( ! clc_manage_is_screen() ) {
		return;
	}
	nocache_headers();
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( clc_manage_current_url() ) );
		exit;
	}
	$tabs = clc_manage_my_tabs();
	if ( ! $tabs ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	$tab = clc_manage_current_tab();
	if ( 'home' !== $tab && ! in_array( $tab, $tabs, true ) ) {
		wp_safe_redirect( clc_manage_url() );
		exit;
	}
	if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) && ! empty( $_POST['clc_m_action'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- compared only; nonce checked in clc_manage_post().
		clc_manage_post( $tab );
	}
}

add_filter( 'template_include', 'clc_manage_template', 30 );
/**
 * The area's page, inside the theme's header and footer.
 *
 * @param string $template Template.
 * @return string
 */
function clc_manage_template( $template ) {
	return clc_manage_is_screen() ? CLC_MANAGE_DIR . 'templates/screen.php' : $template;
}

add_action( 'wp_enqueue_scripts', 'clc_manage_assets' );
/** Styles and the small script, on the area's pages only; the CLC Access screen gets the styles for the tab row it shows. */
function clc_manage_assets() {
	if ( ! clc_manage_is_screen() ) {
		if ( function_exists( 'clc_access_is_screen' ) && clc_access_is_screen() ) {
			wp_enqueue_style( 'clc-manage', CLC_MANAGE_URL . 'assets/manage.css', array(), CLC_MANAGE_VERSION );
		}
		return;
	}
	wp_enqueue_style( 'clc-manage', CLC_MANAGE_URL . 'assets/manage.css', array(), CLC_MANAGE_VERSION );
	wp_enqueue_script( 'clc-manage', CLC_MANAGE_URL . 'assets/manage.js', array(), CLC_MANAGE_VERSION, true );
}

add_action( 'clc_manage_nav', 'clc_manage_render_nav' );
/**
 * The row of tabs at the top of every Manage page. The CLC Access screen calls this action too.
 *
 * @param string $current The tab being shown.
 */
function clc_manage_render_nav( $current = '' ) {
	$tabs = clc_manage_my_tabs();
	if ( ! $tabs ) {
		return;
	}
	$labels = clc_manage_tabs();
	echo '<nav class="clc-m-nav" aria-label="Manage"><div class="clc-m-nav-in">';
	echo '<a class="clc-m-nav-home' . ( 'home' === $current ? ' is-on' : '' ) . '" href="' . esc_url( clc_manage_url() ) . '"' . ( 'home' === $current ? ' aria-current="page"' : '' ) . '>Manage</a>';
	foreach ( $tabs as $tab ) {
		$on = $tab === $current;
		echo '<a class="clc-m-tab' . ( $on ? ' is-on' : '' ) . '" href="' . esc_url( clc_manage_url( $tab ) ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>' . esc_html( $labels[ $tab ] ) . '</a>';
	}
	echo '</div></nav>';
}
