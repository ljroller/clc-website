<?php
/**
 * Site search results, using the CLC Core search index (posts, pages and PDF text).
 * Falls back to WordPress's own search when the plugin's clc_search() is not available.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the index-based search is available.
 *
 * @return bool
 */
function clc_search_ready() {
	return function_exists( 'clc_search' );
}

/**
 * The main query only needs to know that this is a search: keep it small.
 *
 * @param WP_Query $query Query.
 */
function clc_search_light_main_query( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_search() && clc_search_ready() ) {
		$query->set( 'posts_per_page', 1 );
		$query->set( 'no_found_rows', true );
		$query->set( 'paged', 1 );
	}
}
add_action( 'pre_get_posts', 'clc_search_light_main_query' );

/**
 * Current results page (own parameter, so WordPress's paging never answers 404).
 *
 * @return int
 */
function clc_search_page() {
	return isset( $_GET['sp'] ) ? max( 1, absint( wp_unslash( $_GET['sp'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search.
}

/**
 * Current results filter: '' (all), 'post' or 'pdf'.
 *
 * @return string
 */
function clc_search_kind() {
	$kind = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search.
	return in_array( $kind, array( 'post', 'pdf' ), true ) ? $kind : '';
}

/**
 * Address of a results page.
 *
 * @param string $kind Filter.
 * @param int    $page Page.
 * @return string
 */
function clc_search_url( $kind = '', $page = 1 ) {
	$args = array( 's' => get_search_query( false ) );
	if ( $kind ) {
		$args['kind'] = $kind;
	}
	if ( $page > 1 ) {
		$args['sp'] = $page;
	}
	return add_query_arg( array_map( 'rawurlencode', $args ), home_url( '/' ) );
}

/**
 * Issue of The Concordia Lutheran that a PDF file is, keyed by its path under uploads/.
 *
 * @return array<string,array{label:string,year:int}>
 */
function clc_search_issue_map() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = array();
	if ( ! function_exists( 'clc_cl_issues' ) ) {
		return $map;
	}
	foreach ( clc_cl_issues() as $year => $issues ) {
		foreach ( $issues as $issue ) {
			$path = (string) wp_parse_url( $issue['url'], PHP_URL_PATH );
			$at   = strpos( $path, '/uploads/' );
			if ( false !== $at && ! isset( $map[ substr( $path, $at + 9 ) ] ) ) {
				$map[ substr( $path, $at + 9 ) ] = array(
					'label' => $issue['label'],
					'year'  => (int) $year,
				);
			}
		}
	}
	return $map;
}

/**
 * How to show one PDF result: title, file address, and where it is listed.
 *
 * @param array $item Result from clc_search().
 * @return array{title:string,url:string,home_label:string,home_url:string}
 */
function clc_search_pdf_display( $item ) {
	$url      = (string) wp_get_attachment_url( $item['id'] );
	$relative = (string) get_post_meta( $item['id'], '_wp_attached_file', true );
	$issues   = clc_search_issue_map();
	if ( isset( $issues[ $relative ] ) ) {
		$issue = $issues[ $relative ];
		return array(
			/* translators: %s: issue month(s) and year. */
			'title'      => sprintf( __( 'The Concordia Lutheran, %s', 'clc' ), $issue['label'] ),
			'url'        => $url,
			/* translators: %d: year. */
			'home_label' => sprintf( __( 'The Concordia Lutheran, %d', 'clc' ), $issue['year'] ),
			'home_url'   => function_exists( 'clc_cl_url' ) ? clc_cl_url( $issue['year'] ) : '',
		);
	}
	$home = $item['link_post'] ? get_post( $item['link_post'] ) : null;
	return array(
		'title'      => '' !== trim( $item['title'] ) ? $item['title'] : wp_basename( $url ),
		'url'        => $url,
		'home_label' => $home ? html_entity_decode( get_the_title( $home ), ENT_QUOTES, 'UTF-8' ) : '',
		'home_url'   => $home ? (string) get_permalink( $home ) : '',
	);
}
