<?php
/**
 * Permanent (301) redirects for retired addresses, e.g. old child categories after the
 * category reorganisation. Only used when WordPress would otherwise show "not found",
 * so a redirect can never hide a real page.
 *
 * The map is the option "clc_core_redirects": array of old path => new path or full URL.
 * Paths are site-relative, without the domain, e.g. "/category/cl2012/" => "/category/cl-issues/?cl_year=2012".
 * Matching ignores a trailing slash, letter case, and a trailing "page/N/" (which is dropped).
 *
 * @package CLC_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', 'clc_core_maybe_redirect', 1 );

/**
 * Redirect a not-found request whose path is in the map.
 */
function clc_core_maybe_redirect() {
	if ( ! is_404() ) {
		return;
	}
	$target = clc_core_redirect_target( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only parsed and compared.
	if ( ! $target ) {
		$target = clc_core_dated_post_target();
	}
	if ( $target ) {
		wp_safe_redirect( $target, 301, 'CLC Core' );
		exit;
	}
}

/**
 * Normalise a path for comparison: lower case, no query, no "page/N/", single trailing slash.
 *
 * @param string $path Path or URI.
 * @return string
 */
function clc_core_normalise_path( $path ) {
	$path = (string) wp_parse_url( $path, PHP_URL_PATH );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '/' !== $home && str_starts_with( $path, rtrim( $home, '/' ) ) ) {
		$path = substr( $path, strlen( rtrim( $home, '/' ) ) );
	}
	$path = strtolower( rawurldecode( $path ) );
	$path = preg_replace( '#/page/\d+/?$#', '/', $path );
	return '/' . trim( $path, '/' ) . '/';
}

/**
 * Look up the redirect target for a request URI.
 *
 * @param string $uri Request URI.
 * @return string Absolute URL, or '' when there is none.
 */
function clc_core_redirect_target( $uri ) {
	$map = get_option( 'clc_core_redirects', array() );
	if ( ! is_array( $map ) || ! $map ) {
		return '';
	}
	$want = clc_core_normalise_path( $uri );
	foreach ( $map as $from => $to ) {
		if ( clc_core_normalise_path( (string) $from ) !== $want ) {
			continue;
		}
		$to = (string) $to;
		return preg_match( '#^https?://#i', $to ) ? $to : home_url( '/' . ltrim( $to, '/' ) );
	}
	return '';
}

/**
 * A post address whose date part is wrong, e.g. /2010/02/20/the-brief-statement-of-1932/ for a post
 * now dated 2022. Old links inside articles were written that way when posts were re-dated, and
 * WordPress's own guess only looks within the date in the address. Send such a request to the one
 * published post with exactly that slug; do nothing when there is none or more than one.
 *
 * @return string Permalink, or ''.
 */
function clc_core_dated_post_target() {
	$name = (string) get_query_var( 'name' );
	if ( '' === $name || ! get_query_var( 'year' ) ) {
		return '';
	}
	$ids = get_posts(
		array(
			'name'             => $name,
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'posts_per_page'   => 2,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	if ( 1 !== count( $ids ) ) {
		return '';
	}
	return (string) get_permalink( $ids[0] );
}
