<?php
/**
 * "Outlines of Doctrinal Theology" as a book: ordered contents, parts, chapter navigation.
 *
 * Chapters are posts in category 338. Titles look like "12 – Inspiration", "96 – CHRISTOLOGY"
 * (a part opener) or "ANTHROPOLOGY – 68 – Creation of Man". Front matter has no number.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLC_OUTLINES_CAT = 338;

/**
 * Parse one chapter title.
 *
 * @param string $title Post title (raw).
 * @return array{num:int|null,part:string,title:string}
 */
function clc_outline_parse_title( $title ) {
	$t    = trim( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) );
	$num  = null;
	$part = '';
	$rest = $t;
	if ( preg_match( '/^(\d+)\s*[–—-]\s*(.+)$/u', $t, $m ) ) {
		$num  = (int) $m[1];
		$rest = $m[2];
	} elseif ( preg_match( '/^([A-Z][A-Z ]{3,}?)\s*[–—-]\s*(\d+)\s*[–—-]\s*(.+)$/u', $t, $m ) ) {
		$part = trim( $m[1] );
		$num  = (int) $m[2];
		$rest = $m[3];
	}
	if ( null !== $num && preg_match( '/^([A-Z][A-Z ]{3,}?)(?:\s*[–—-]\s*(.+))?$/u', $rest, $m ) ) {
		$part = trim( $m[1] );
		$rest = isset( $m[2] ) && '' !== $m[2] ? $m[2] : __( 'Introduction', 'clc' );
	}
	return array(
		'num'   => $num,
		'part'  => $part,
		'title' => $rest,
	);
}

/**
 * Title-case a part name: "THEOLOGY PROPER" -> "Theology Proper", "PNEUMATOLOGY OR ANGELOLOGY" -> "Pneumatology or Angelology".
 *
 * @param string $part Part name in capitals.
 * @return string
 */
function clc_outline_part_name( $part ) {
	$words = explode( ' ', strtolower( $part ) );
	foreach ( $words as $i => $w ) {
		if ( 0 === $i || ! in_array( $w, array( 'or', 'and', 'of', 'the' ), true ) ) {
			$words[ $i ] = ucfirst( $w );
		}
	}
	return implode( ' ', $words );
}

/**
 * All published chapters in book order, with parts carried forward. Cached until a post changes.
 *
 * @return array<int,array{id:int,num:int|null,part:string,title:string,front:bool}>
 */
function clc_outline_items() {
	$cached = get_transient( 'clc_outline_items' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$posts = get_posts(
		array(
			'cat'              => CLC_OUTLINES_CAT,
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'orderby'          => 'date',
			'order'            => 'ASC',
			'suppress_filters' => false,
		)
	);
	$front_order = array( 'title page', 'about the author', 'preface to the 1898', 'preface to the 2006' );
	$front       = array();
	$chapters    = array();
	foreach ( $posts as $p ) {
		$info = clc_outline_parse_title( $p->post_title );
		$item = array(
			'id'    => (int) $p->ID,
			'num'   => $info['num'],
			'part'  => $info['part'],
			'title' => $info['title'],
			'front' => null === $info['num'],
		);
		if ( null === $info['num'] ) {
			$rank = 99;
			foreach ( $front_order as $i => $needle ) {
				if ( false !== stripos( $p->post_title, $needle ) ) {
					$rank = $i;
					break;
				}
			}
			$item['title'] = preg_replace( '/^Outlines of Doctrinal Theology\s*[–—-]\s*/u', '', $item['title'] );
			$front[]       = array( $rank, $item );
		} else {
			$chapters[] = $item;
		}
	}
	usort(
		$front,
		static function ( $a, $b ) {
			return $a[0] <=> $b[0];
		}
	);
	usort(
		$chapters,
		static function ( $a, $b ) {
			return $a['num'] <=> $b['num'];
		}
	);
	$current_part = '';
	foreach ( $chapters as $i => $c ) {
		if ( '' !== $c['part'] ) {
			$current_part = $c['part'];
		}
		$chapters[ $i ]['part'] = $current_part;
	}
	$items = array_merge( array_column( $front, 1 ), $chapters );
	set_transient( 'clc_outline_items', $items, DAY_IN_SECONDS );
	return $items;
}

add_action( 'save_post_post', 'clc_outline_flush' );
add_action( 'deleted_post', 'clc_outline_flush' );
add_action( 'set_object_terms', 'clc_outline_flush' );
/**
 * Rebuild the contents after any post change.
 */
function clc_outline_flush() {
	delete_transient( 'clc_outline_items' );
}

/**
 * Is this post a chapter of the Outlines?
 *
 * @param int|null $post_id Post id.
 * @return bool
 */
function clc_is_outline( $post_id = null ) {
	return in_category( CLC_OUTLINES_CAT, $post_id ? $post_id : get_the_ID() );
}

/**
 * Position of a post in the book: item, previous, next.
 *
 * @param int $post_id Post id.
 * @return array{item:array|null,prev:array|null,next:array|null,index:int,total:int}
 */
function clc_outline_position( $post_id ) {
	$items = clc_outline_items();
	$ids   = array_column( $items, 'id' );
	$i     = array_search( (int) $post_id, $ids, true );
	if ( false === $i ) {
		return array(
			'item'  => null,
			'prev'  => null,
			'next'  => null,
			'index' => 0,
			'total' => count( $items ),
		);
	}
	return array(
		'item'  => $items[ $i ],
		'prev'  => $i > 0 ? $items[ $i - 1 ] : null,
		'next'  => $i < count( $items ) - 1 ? $items[ $i + 1 ] : null,
		'index' => $i,
		'total' => count( $items ),
	);
}

/**
 * Label for an item: "Chapter 12: Inspiration" or the front-matter title.
 *
 * @param array $item Item.
 * @return string
 */
function clc_outline_label( $item ) {
	if ( $item['front'] ) {
		return $item['title'];
	}
	/* translators: 1: chapter number, 2: chapter title. */
	return sprintf( __( '%1$d. %2$s', 'clc' ), $item['num'], $item['title'] );
}

/**
 * Book navigation under a chapter: previous, contents, next.
 *
 * @param int $post_id Post id.
 */
function clc_outline_nav( $post_id ) {
	$pos = clc_outline_position( $post_id );
	echo '<nav class="book-nav" aria-label="' . esc_attr__( 'Chapters', 'clc' ) . '">';
	echo '<div class="prev">';
	if ( $pos['prev'] ) {
		echo '<a href="' . esc_url( get_permalink( $pos['prev']['id'] ) ) . '" rel="prev"><span class="label">' . esc_html__( 'Previous', 'clc' ) . '</span> ' . esc_html( clc_outline_label( $pos['prev'] ) ) . '</a>';
	}
	echo '</div><div class="toc"><a href="' . esc_url( get_term_link( CLC_OUTLINES_CAT, 'category' ) ) . '">' . esc_html__( 'Contents', 'clc' ) . '</a></div><div class="next">';
	if ( $pos['next'] ) {
		echo '<a href="' . esc_url( get_permalink( $pos['next']['id'] ) ) . '" rel="next"><span class="label">' . esc_html__( 'Next', 'clc' ) . '</span> ' . esc_html( clc_outline_label( $pos['next'] ) ) . '</a>';
	}
	echo '</div></nav>';
}
