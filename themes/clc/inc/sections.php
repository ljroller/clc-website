<?php
/**
 * Section pages (task 3.6): The Lutheran Hymnal by hymn number, and the document sections
 * Doctrine & Confession, History & Conventions, Seminary and Congregations.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLC_HYMNAL_CAT = 362;

/**
 * Sections that have their own home elsewhere. A post filed in one of these and also in a
 * document section is listed under "Also in this section" rather than with the section's own papers.
 */
const CLC_OTHER_HOMES = array( 16, 338, 342 );

/**
 * Short introduction for a section page. The category description wins when it is set.
 *
 * @param WP_Term $term Section.
 * @return string Plain text.
 */
function clc_section_intro( $term ) {
	$intros = array(
		'doctrine'               => __( 'The constitution, doctrinal statements and essays of the Concordia Lutheran Conference: what we believe, teach and confess.', 'clc' ),
		'history'                => __( 'The story of the Orthodox Lutheran Conference and the Concordia Lutheran Conference, with convention proceedings and essays.', 'clc' ),
		'seminary'               => __( 'The Concordia Lutheran Conference Seminary and the training of faithful pastors.', 'clc' ),
		'directory'              => __( 'Congregations of the Concordia Lutheran Conference.', 'clc' ),
		'the-lutheran-hymnal-tlh' => __( 'Hymns from The Lutheran Hymnal (1941), listed by hymn number.', 'clc' ),
	);
	$intro = isset( $intros[ $term->slug ] ) ? $intros[ $term->slug ] : '';
	return (string) apply_filters( 'clc_section_intro', $intro, $term );
}

/**
 * Reading time in minutes for a word count (about 200 words a minute).
 *
 * @param int $words Word count.
 * @return int
 */
function clc_reading_minutes( $words ) {
	return max( 1, (int) round( $words / 200 ) );
}

/**
 * Sort key for a title: no leading quotes, section marks or "The/A/An".
 *
 * @param string $title Title.
 * @return string
 */
function clc_sort_title( $title ) {
	$t = trim( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' ) );
	$t = preg_replace( '/^[\s"“”\'‘’§]+/u', '', $t );
	$t = preg_replace( '/^(the|a|an)\s+/i', '', $t );
	return strtolower( $t );
}

/**
 * The papers of a document section, split into the section's own and those whose home is elsewhere.
 * Cached until a post changes.
 *
 * @param int $cat_id Section category id.
 * @return array{own:array,related:array}
 */
function clc_section_entries( $cat_id ) {
	$key    = 'clc_section_' . (int) $cat_id;
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$posts   = get_posts(
		array(
			'cat'              => (int) $cat_id,
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'orderby'          => 'date',
			'order'            => 'ASC',
			'suppress_filters' => false,
		)
	);
	$own     = array();
	$related = array();
	foreach ( $posts as $p ) {
		$text  = trim( wp_strip_all_tags( strip_shortcodes( $p->post_content ) ) );
		$words = str_word_count( $text );
		$item  = array(
			'id'      => (int) $p->ID,
			'title'   => get_the_title( $p ),
			'sort'    => clc_sort_title( $p->post_title ),
			'words'   => $words,
			'summary' => $words ? wp_trim_words( $text, 28, '&hellip;' ) : '',
			'home'    => 0,
		);
		$cats  = wp_get_post_categories( $p->ID );
		foreach ( CLC_OTHER_HOMES as $home ) {
			if ( (int) $home !== (int) $cat_id && in_array( (int) $home, array_map( 'intval', $cats ), true ) ) {
				$item['home'] = (int) $home;
				break;
			}
		}
		if ( $item['home'] ) {
			$related[] = $item;
		} else {
			$own[] = $item;
		}
	}
	$by_title = static function ( $a, $b ) {
		return strnatcmp( $a['sort'], $b['sort'] );
	};
	usort( $own, $by_title );
	usort( $related, $by_title );
	$entries = array(
		'own'     => $own,
		'related' => $related,
	);
	set_transient( $key, $entries, DAY_IN_SECONDS );
	return $entries;
}

/**
 * Parse a hymn title such as '#11 - "Safely through Another Week"'.
 *
 * @param string $title Post title (raw).
 * @return array{num:int|null,title:string}
 */
function clc_hymn_parse_title( $title ) {
	$t = trim( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) );
	if ( preg_match( '/^#\s*(\d+)\s*[–—-]\s*(.+)$/u', $t, $m ) ) {
		$name = trim( $m[2] );
		$name = preg_replace( '/^["“”]+|["“”]+$/u', '', $name );
		return array(
			'num'   => (int) $m[1],
			'title' => trim( $name ),
		);
	}
	return array(
		'num'   => null,
		'title' => $t,
	);
}

/**
 * All published hymns: numbered hymns in number order, then any other posts (introductions).
 * Cached until a post changes.
 *
 * @return array{hymns:array,other:array}
 */
function clc_hymn_items() {
	$cached = get_transient( 'clc_hymn_items' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$posts = get_posts(
		array(
			'cat'              => CLC_HYMNAL_CAT,
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'orderby'          => 'date',
			'order'            => 'ASC',
			'suppress_filters' => false,
		)
	);
	$hymns = array();
	$other = array();
	foreach ( $posts as $p ) {
		$info = clc_hymn_parse_title( $p->post_title );
		$item = array(
			'id'    => (int) $p->ID,
			'num'   => $info['num'],
			'title' => $info['title'],
		);
		if ( null === $info['num'] ) {
			$other[] = $item;
		} else {
			$hymns[] = $item;
		}
	}
	usort(
		$hymns,
		static function ( $a, $b ) {
			return $a['num'] <=> $b['num'];
		}
	);
	$items = array(
		'hymns' => $hymns,
		'other' => $other,
	);
	set_transient( 'clc_hymn_items', $items, DAY_IN_SECONDS );
	return $items;
}

add_action( 'save_post_post', 'clc_sections_flush' );
add_action( 'deleted_post', 'clc_sections_flush' );
add_action( 'set_object_terms', 'clc_sections_flush' );
/**
 * Rebuild the section lists after any post change.
 */
function clc_sections_flush() {
	delete_transient( 'clc_hymn_items' );
	foreach ( array( 2, 8, 20, 95 ) as $cat_id ) {
		delete_transient( 'clc_section_' . $cat_id );
	}
}

/**
 * Is this post a numbered hymn?
 *
 * @param int|null $post_id Post id.
 * @return bool
 */
function clc_is_hymn( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	return in_category( CLC_HYMNAL_CAT, $post_id ) && null !== clc_hymn_parse_title( get_post_field( 'post_title', $post_id ) )['num'];
}

/**
 * Previous and next hymn by number.
 *
 * @param int $post_id Post id.
 * @return array{item:array|null,prev:array|null,next:array|null}
 */
function clc_hymn_position( $post_id ) {
	$hymns = clc_hymn_items()['hymns'];
	$ids   = array_column( $hymns, 'id' );
	$i     = array_search( (int) $post_id, $ids, true );
	if ( false === $i ) {
		return array(
			'item' => null,
			'prev' => null,
			'next' => null,
		);
	}
	return array(
		'item' => $hymns[ $i ],
		'prev' => $i > 0 ? $hymns[ $i - 1 ] : null,
		'next' => $i < count( $hymns ) - 1 ? $hymns[ $i + 1 ] : null,
	);
}

/**
 * Hymn label: "11. Safely through Another Week".
 *
 * @param array $item Hymn.
 * @return string
 */
function clc_hymn_label( $item ) {
	/* translators: 1: hymn number, 2: hymn title. */
	return sprintf( __( '%1$d. %2$s', 'clc' ), $item['num'], $item['title'] );
}

/**
 * Navigation under a hymn: previous, all hymns, next.
 *
 * @param int $post_id Post id.
 */
function clc_hymn_nav( $post_id ) {
	$pos = clc_hymn_position( $post_id );
	echo '<nav class="book-nav" aria-label="' . esc_attr__( 'Hymns', 'clc' ) . '">';
	echo '<div class="prev">';
	if ( $pos['prev'] ) {
		echo '<a href="' . esc_url( get_permalink( $pos['prev']['id'] ) ) . '" rel="prev"><span class="label">' . esc_html__( 'Previous hymn', 'clc' ) . '</span> ' . esc_html( clc_hymn_label( $pos['prev'] ) ) . '</a>';
	}
	echo '</div><div class="toc"><a href="' . esc_url( get_term_link( CLC_HYMNAL_CAT, 'category' ) ) . '">' . esc_html__( 'All hymns', 'clc' ) . '</a></div><div class="next">';
	if ( $pos['next'] ) {
		echo '<a href="' . esc_url( get_permalink( $pos['next']['id'] ) ) . '" rel="next"><span class="label">' . esc_html__( 'Next hymn', 'clc' ) . '</span> ' . esc_html( clc_hymn_label( $pos['next'] ) ) . '</a>';
	}
	echo '</div></nav>';
}

/**
 * One line in a section list.
 *
 * @param array $item       Entry.
 * @param bool  $show_home  Name the section the paper belongs to.
 */
function clc_section_entry( $item, $show_home = false ) {
	echo '<li class="paper"><h3><a href="' . esc_url( get_permalink( $item['id'] ) ) . '">' . esc_html( $item['title'] ) . '</a></h3>';
	$bits = array();
	if ( $show_home && $item['home'] ) {
		$home = get_term( $item['home'], 'category' );
		if ( $home instanceof WP_Term ) {
			$bits[] = '<a href="' . esc_url( get_term_link( $home ) ) . '">' . esc_html( clc_section_name( $home ) ) . '</a>';
		}
	}
	if ( $item['words'] >= 150 ) {
		/* translators: %d: minutes. */
		$bits[] = esc_html( sprintf( _n( '%d minute read', '%d minutes read', clc_reading_minutes( $item['words'] ), 'clc' ), clc_reading_minutes( $item['words'] ) ) );
	}
	if ( $bits ) {
		echo '<p class="paper-meta">' . implode( ' <span class="sep" aria-hidden="true">&middot;</span> ', $bits ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped above.
	}
	if ( ! $show_home && $item['summary'] ) {
		echo '<p class="paper-summary">' . esc_html( html_entity_decode( $item['summary'], ENT_QUOTES, 'UTF-8' ) ) . '</p>';
	}
	echo '</li>';
}
