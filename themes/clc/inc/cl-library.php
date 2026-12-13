<?php
/**
 * The Concordia Lutheran library: issues and articles by decade and year (category 342).
 *
 * Two sources, both read at display time and cached until a post changes:
 * - Articles: posts in category 342. Their issue year and first month are saved in the custom fields
 *   clc_cl_year and clc_cl_month (copied from the old CLyyyy sub-categories on 2026-12-13, so they
 *   survive when those categories are removed). Posts without the fields fall back to a year in the
 *   title ("CL Sept-Oct 2006") and then to the post date.
 * - Full issues (PDF): the PDF links on the six decade contents posts (custom field
 *   clc_cl_kind = decade-index) and on the page "The Concordia Lutheran" (id 231). The year comes from
 *   the link text, or else from the file name.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLC_CL_CAT  = 342;
const CLC_CL_PAGE = 231;

/**
 * Month numbers named in a piece of text, in order ("March / June 1995" -> [3, 6]).
 *
 * @param string $text Text.
 * @return int[]
 */
function clc_cl_months_in( $text ) {
	$map = array(
		'jan' => 1,
		'feb' => 2,
		'mar' => 3,
		'apr' => 4,
		'may' => 5,
		'jun' => 6,
		'jul' => 7,
		'aug' => 8,
		'sep' => 9,
		'oct' => 10,
		'nov' => 11,
		'dec' => 12,
	);
	$out = array();
	if ( preg_match_all( '/(?<![a-z])(jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)[a-z]*/i', $text, $m ) ) {
		foreach ( $m[1] as $abbr ) {
			$out[] = $map[ strtolower( $abbr ) ];
		}
	}
	if ( ! $out ) {
		// "First Quarter 1968", "Third & Fourth Quarter 1969".
		$quarters = array(
			'first'  => 1,
			'1st'    => 1,
			'second' => 2,
			'2nd'    => 2,
			'third'  => 3,
			'3rd'    => 3,
			'fourth' => 4,
			'4th'    => 4,
		);
		if ( preg_match( '/quarter|\bqt\b/i', $text ) && preg_match_all( '/\b(first|1st|second|2nd|third|3rd|fourth|4th)\b/i', $text, $q ) ) {
			foreach ( $q[1] as $word ) {
				$n     = $quarters[ strtolower( $word ) ];
				$out[] = $n * 3 - 2;
				$out[] = $n * 3;
			}
			sort( $out );
		}
	}
	return $out;
}

/**
 * Name of a month (1-12) in the site language.
 *
 * @param int $month Month number.
 * @return string
 */
function clc_cl_month_name( $month ) {
	return date_i18n( 'F', mktime( 0, 0, 0, (int) $month, 1, 2000 ) );
}

/**
 * A four-digit year (1950-2099) in a piece of text, or 0.
 *
 * @param string $text Text.
 * @return int
 */
function clc_cl_year_in( $text ) {
	return preg_match( '/(?<!\d)(19[5-9]\d|20\d\d)(?!\d)/', $text, $m ) ? (int) $m[1] : 0;
}

/**
 * Full issues as PDF, grouped by year.
 *
 * @return array<int,array<int,array{label:string,url:string,start:int,end:int}>>
 */
function clc_cl_issues() {
	$cached = get_transient( 'clc_cl_issues' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$sources = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'meta_key'         => 'clc_cl_kind', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => 'decade-index', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'suppress_filters' => false,
		)
	);
	$page = get_post( CLC_CL_PAGE );
	if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
		$sources[] = $page;
	}

	$seen   = array();
	$issues = array();
	foreach ( $sources as $source ) {
		if ( ! preg_match_all( '/<a\s[^>]*href=["\']([^"\']+\.pdf)["\'][^>]*>(.*?)<\/a>/is', $source->post_content, $links, PREG_SET_ORDER ) ) {
			continue;
		}
		foreach ( $links as $link ) {
			$url  = $link[1];
			$path = (string) wp_parse_url( $url, PHP_URL_PATH );
			if ( '' === $path ) {
				continue;
			}
			$label = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $link[2] ), ENT_QUOTES, 'UTF-8' ) ) );
			$year  = clc_cl_year_in( $label );
			if ( ! $year ) {
				$year = clc_cl_year_in( basename( $path ) );
			}
			$months = clc_cl_months_in( $label );
			if ( ! $year || ! $months ) {
				continue;
			}
			$start = $months[0];
			$end   = $months[ count( $months ) - 1 ];
			// The same file can stand for two issues ("August 1955" and "September 1955"); keep each issue once.
			$key = $path . '|' . $year . '|' . $start . '|' . $end;
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;

			// "July - Aug 2016", "Decembe 1952", "Third & Fourth Quarter 1969" -> "July – August 2016" etc.
			$label = clc_cl_month_name( $start ) . ( $end !== $start ? ' – ' . clc_cl_month_name( $end ) : '' ) . ' ' . $year;

			$issues[ $year ][] = array(
				'label' => $label,
				'url'   => str_starts_with( $url, '/' ) ? home_url( $url ) : $url,
				'start' => $start,
				'end'   => $end,
			);
		}
	}
	foreach ( $issues as $year => $list ) {
		usort(
			$list,
			static function ( $a, $b ) {
				return array( $a['start'], $a['end'] ) <=> array( $b['start'], $b['end'] );
			}
		);
		$issues[ $year ] = $list;
	}
	ksort( $issues );
	set_transient( 'clc_cl_issues', $issues, DAY_IN_SECONDS );
	return $issues;
}

/**
 * Issue year and first month of one article.
 *
 * @param WP_Post $post Post.
 * @return array{year:int,month:int}
 */
function clc_cl_article_date( $post ) {
	$year  = (int) get_post_meta( $post->ID, 'clc_cl_year', true );
	$month = (int) get_post_meta( $post->ID, 'clc_cl_month', true );
	if ( $year ) {
		return array(
			'year'  => $year,
			'month' => $month,
		);
	}
	$title = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '/\bCL\b(.{0,30}?)((?:19|20)\d{2})/u', $title, $m ) ) {
		$months = clc_cl_months_in( $m[1] );
		return array(
			'year'  => (int) $m[2],
			'month' => $months ? $months[0] : 0,
		);
	}
	return array(
		'year'  => (int) get_the_date( 'Y', $post ),
		'month' => (int) get_the_date( 'n', $post ),
	);
}

/**
 * Published articles grouped by issue year, oldest first.
 *
 * @return array<int,array<int,array{id:int,title:string,month:int}>>
 */
function clc_cl_articles() {
	$cached = get_transient( 'clc_cl_articles' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$posts = get_posts(
		array(
			'cat'              => CLC_CL_CAT,
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'orderby'          => 'date',
			'order'            => 'ASC',
			'suppress_filters' => false,
		)
	);
	$out = array();
	foreach ( $posts as $post ) {
		$kind = (string) get_post_meta( $post->ID, 'clc_cl_kind', true );
		if ( 'decade-index' === $kind || 'about' === $kind ) {
			continue;
		}
		$date                  = clc_cl_article_date( $post );
		$out[ $date['year'] ][] = array(
			'id'    => (int) $post->ID,
			'title' => get_the_title( $post ),
			'month' => $date['month'],
		);
	}
	ksort( $out );
	set_transient( 'clc_cl_articles', $out, DAY_IN_SECONDS );
	return $out;
}

/**
 * Every year with something to read, grouped by decade: decade => year => counts.
 *
 * @return array<int,array<int,array{issues:int,articles:int}>>
 */
function clc_cl_decades() {
	$issues   = clc_cl_issues();
	$articles = clc_cl_articles();
	$years    = array_unique( array_merge( array_keys( $issues ), array_keys( $articles ) ) );
	sort( $years );
	$out = array();
	foreach ( $years as $year ) {
		$out[ intdiv( $year, 10 ) * 10 ][ $year ] = array(
			'issues'   => isset( $issues[ $year ] ) ? count( $issues[ $year ] ) : 0,
			'articles' => isset( $articles[ $year ] ) ? count( $articles[ $year ] ) : 0,
		);
	}
	return $out;
}

/**
 * One year's contents: each issue with its PDF and the articles from it, then any articles not matched.
 *
 * @param int $year Year.
 * @return array<int,array{label:string,url:string,articles:array}>
 */
function clc_cl_year_contents( $year ) {
	$issues   = clc_cl_issues();
	$articles = clc_cl_articles();
	$groups   = array();
	foreach ( isset( $issues[ $year ] ) ? $issues[ $year ] : array() as $issue ) {
		$groups[] = array(
			'label'    => $issue['label'],
			'url'      => $issue['url'],
			'start'    => $issue['start'],
			'end'      => $issue['end'],
			'articles' => array(),
		);
	}
	$loose = array();
	foreach ( isset( $articles[ $year ] ) ? $articles[ $year ] : array() as $article ) {
		$placed = false;
		foreach ( $groups as $i => $group ) {
			if ( $article['month'] && $article['month'] >= $group['start'] && $article['month'] <= $group['end'] ) {
				$groups[ $i ]['articles'][] = $article;
				$placed                     = true;
				break;
			}
		}
		if ( ! $placed ) {
			$loose[ $article['month'] ][] = $article;
		}
	}
	ksort( $loose );
	foreach ( $loose as $month => $list ) {
		$groups[] = array(
			/* translators: 1: month name, 2: year. */
			'label'    => $month ? sprintf( __( '%1$s %2$d', 'clc' ), clc_cl_month_name( $month ), $year ) : (string) $year,
			'url'      => '',
			'start'    => $month ? $month : 13,
			'end'      => $month ? $month : 13,
			'articles' => $list,
		);
	}
	usort(
		$groups,
		static function ( $a, $b ) {
			return array( $a['start'], $a['end'] ) <=> array( $b['start'], $b['end'] );
		}
	);
	return $groups;
}

/**
 * Address of the library, optionally for one year.
 *
 * @param int $year Year, or 0 for the overview.
 * @return string
 */
function clc_cl_url( $year = 0 ) {
	$base = get_term_link( CLC_CL_CAT, 'category' );
	if ( is_wp_error( $base ) ) {
		return home_url( '/' );
	}
	return $year ? add_query_arg( 'cl_year', (int) $year, $base ) : $base;
}

/**
 * The year being shown on the library page (0 for the overview).
 *
 * @return int
 */
function clc_cl_current_year() {
	if ( ! is_category( CLC_CL_CAT ) ) {
		return 0;
	}
	$year = absint( get_query_var( 'cl_year' ) );
	$all  = clc_cl_decades();
	return ( $year && isset( $all[ intdiv( $year, 10 ) * 10 ][ $year ] ) ) ? $year : 0;
}

add_filter( 'query_vars', 'clc_cl_query_vars' );
/**
 * Allow ?cl_year=1994 on the library page.
 *
 * @param string[] $vars Public query variables.
 * @return string[]
 */
function clc_cl_query_vars( $vars ) {
	$vars[] = 'cl_year';
	return $vars;
}

add_filter( 'document_title_parts', 'clc_cl_title_parts' );
/**
 * "The Concordia Lutheran, 1994" as the browser title of a year page.
 *
 * @param array $parts Title parts.
 * @return array
 */
function clc_cl_title_parts( $parts ) {
	$year = clc_cl_current_year();
	if ( $year ) {
		/* translators: %d: year. */
		$parts['title'] = sprintf( __( 'The Concordia Lutheran, %d', 'clc' ), $year );
	}
	return $parts;
}

add_action( 'save_post', 'clc_cl_flush' );
add_action( 'deleted_post', 'clc_cl_flush' );
add_action( 'set_object_terms', 'clc_cl_flush' );
add_action( 'updated_post_meta', 'clc_cl_flush' );
add_action( 'added_post_meta', 'clc_cl_flush' );
add_action( 'deleted_post_meta', 'clc_cl_flush' );
/**
 * Rebuild the library lists after any change to posts or their fields.
 */
function clc_cl_flush() {
	delete_transient( 'clc_cl_issues' );
	delete_transient( 'clc_cl_articles' );
}

/**
 * Is this post an article of The Concordia Lutheran?
 *
 * @param int|null $post_id Post id.
 * @return bool
 */
function clc_is_cl_article( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	if ( ! in_category( CLC_CL_CAT, $post_id ) ) {
		return false;
	}
	$kind = (string) get_post_meta( $post_id, 'clc_cl_kind', true );
	return 'decade-index' !== $kind && 'about' !== $kind;
}

/**
 * Line under an article's title: "From The Concordia Lutheran, March – April 2012", linked to that year.
 *
 * @param int|null $post_id Post id.
 */
function clc_cl_from_line( $post_id = null ) {
	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post || ! clc_is_cl_article( $post->ID ) ) {
		return;
	}
	$date  = clc_cl_article_date( $post );
	$label = (string) $date['year'];
	foreach ( clc_cl_year_contents( $date['year'] ) as $group ) {
		foreach ( $group['articles'] as $article ) {
			if ( $article['id'] === (int) $post->ID && $group['url'] ) {
				$label = $group['label'];
				break 2;
			}
		}
	}
	echo '<p class="cl-from">' . esc_html__( 'From', 'clc' ) . ' <a href="' . esc_url( clc_cl_url( $date['year'] ) ) . '"><em>' . esc_html__( 'The Concordia Lutheran', 'clc' ) . '</em>, ' . esc_html( $label ) . '</a></p>';
}
