<?php
/**
 * Template helpers.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The church-year service for the header, split into name and date.
 *
 * @return array{name:string,date:string}|null
 */
function clc_church_line() {
	$line = clc_next_service();
	if ( ! $line ) {
		return null;
	}
	$pos = strrpos( $line, ' - ' );
	if ( false === $pos ) {
		return array(
			'name' => $line,
			'date' => '',
		);
	}
	return array(
		'name' => substr( $line, 0, $pos ),
		'date' => substr( $line, $pos + 3 ),
	);
}

/**
 * Default main-menu items, used until a menu is assigned to the "Main menu" location.
 * Each item: label => URL (only items whose target exists are returned).
 *
 * @return array<string,string>
 */
function clc_default_menu_items() {
	$items = array( __( 'Home', 'clc' ) => home_url( '/' ) );

	$devotions = get_term( 16, 'category' );
	if ( $devotions instanceof WP_Term ) {
		$items[ __( 'Devotions', 'clc' ) ] = get_term_link( $devotions );
	}
	$pages = array(
		225 => __( 'Beliefs', 'clc' ),
		231 => __( 'Library', 'clc' ),
		227 => __( 'Congregations', 'clc' ),
		228 => __( 'Seminary', 'clc' ),
		229 => __( 'Publishing', 'clc' ),
		226 => __( 'About', 'clc' ),
	);
	foreach ( $pages as $id => $label ) {
		if ( 'publish' === get_post_status( $id ) ) {
			$items[ $label ] = get_permalink( $id );
		}
	}
	return array_filter( $items, 'is_string' );
}

/**
 * Print the main menu (assigned menu, or the defaults above with the account items at the end).
 *
 * @param string $id Element id for the list.
 */
function clc_primary_menu( $id = 'primary-menu' ) {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_id'        => $id,
				'menu_class'     => 'menu',
				'depth'          => 1,
				'fallback_cb'    => false,
			)
		);
		return;
	}
	$current = trailingslashit( home_url( add_query_arg( array() ) ) );
	echo '<ul id="' . esc_attr( $id ) . '" class="menu">';
	foreach ( clc_default_menu_items() as $label => $url ) {
		$is_home    = trailingslashit( $url ) === trailingslashit( home_url( '/' ) );
		$is_current = $is_home ? is_front_page() : str_starts_with( $current, trailingslashit( $url ) );
		echo '<li><a href="' . esc_url( $url ) . '"' . ( $is_current ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a></li>';
	}
	$first = true;
	foreach ( clc_account_menu_items() as $item ) {
		$class = 'menu-account' . ( $first ? ' menu-account-first' : '' );
		echo '<li class="' . esc_attr( $class ) . '"><a href="' . esc_url( $item['url'] ) . '"' . ( $item['current'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $item['label'] ) . '</a></li>';
		$first = false;
	}
	echo '</ul>';
}

/**
 * The account items at the end of the built-in menu: Sign in for visitors; Manage (for those who may manage
 * something) and Sign out once signed in.
 *
 * @return array<int, array{label: string, url: string, current: bool}>
 */
function clc_account_menu_items() {
	if ( ! is_user_logged_in() ) {
		return array(
			array(
				'label'   => __( 'Sign in', 'clc' ),
				'url'     => wp_login_url( home_url( add_query_arg( array() ) ) ),
				'current' => false,
			),
		);
	}
	$items  = array();
	$manage = clc_manage_link();
	if ( $manage ) {
		$items[] = array(
			'label'   => __( 'Manage', 'clc' ),
			'url'     => $manage,
			'current' => ( function_exists( 'clc_manage_is_screen' ) && clc_manage_is_screen() )
				|| ( function_exists( 'clc_access_is_screen' ) && clc_access_is_screen() ),
		);
	}
	$items[] = array(
		'label'   => __( 'Sign out', 'clc' ),
		'url'     => wp_logout_url( home_url( '/' ) ),
		'current' => false,
	);
	return $items;
}

/**
 * The top-level ("section") category of a post.
 *
 * @param int|WP_Post|null $post Post.
 * @return WP_Term|null
 */
function clc_post_section( $post = null ) {
	$cats = get_the_category( $post ? ( $post instanceof WP_Post ? $post->ID : (int) $post ) : get_the_ID() );
	foreach ( $cats as $cat ) {
		if ( 1 === (int) $cat->term_id ) {
			continue;
		}
		$top = $cat;
		while ( $top->parent ) {
			$parent = get_term( $top->parent, 'category' );
			if ( ! $parent instanceof WP_Term ) {
				break;
			}
			$top = $parent;
		}
		return $top;
	}
	return null;
}

/**
 * Friendly section name: strips the old sorting prefixes such as "1 " or "3 ".
 *
 * @param WP_Term $term Term.
 * @return string
 */
function clc_section_name( $term ) {
	return trim( preg_replace( '/^\d+\s+/', '', $term->name ) );
}

/**
 * Eyebrow line above a post title: the post's section, linked.
 */
function clc_post_eyebrow() {
	$section = clc_post_section();
	if ( $section ) {
		echo '<p class="eyebrow"><a href="' . esc_url( get_term_link( $section ) ) . '">' . esc_html( clc_section_name( $section ) ) . '</a></p>';
	}
}

/**
 * Byline: date and author. Devotions show the date only.
 */
function clc_post_meta() {
	if ( clc_is_devotion() ) {
		printf(
			'<p class="post-meta"><time datetime="%1$s">%2$s</time></p>',
			esc_attr( get_the_date( 'c' ) ),
			esc_html( get_the_date( 'l, F j, Y' ) )
		);
		return;
	}
	printf(
		'<p class="post-meta"><time datetime="%1$s">%2$s</time><span class="sep" aria-hidden="true">&middot;</span><span class="author">%3$s</span></p>',
		esc_attr( get_the_date( 'c' ) ),
		esc_html( get_the_date( 'l, F j, Y' ) ),
		esc_html( get_the_author() )
	);
}

/**
 * Breadcrumb trail: Home > Section > (parents) > Current.
 */
function clc_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}
	$crumbs = array( '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'clc' ) . '</a>' );

	if ( ! empty( $GLOBALS['clc_cy_browse'] ) ) {
		$crumbs[] = '<span aria-current="page">' . esc_html__( 'The Church Year', 'clc' ) . '</span>';
	} elseif ( is_singular( 'post' ) ) {
		$section = clc_post_section();
		if ( $section ) {
			$crumbs[] = '<a href="' . esc_url( get_term_link( $section ) ) . '">' . esc_html( clc_section_name( $section ) ) . '</a>';
		}
		$crumbs[] = '<span aria-current="page">' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $ancestor ) {
			$crumbs[] = '<a href="' . esc_url( get_permalink( $ancestor ) ) . '">' . esc_html( get_the_title( $ancestor ) ) . '</a>';
		}
		$crumbs[] = '<span aria-current="page">' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( is_tax( 'church_year' ) ) {
			$crumbs[] = '<a href="' . esc_url( home_url( '/church-year/' ) ) . '">' . esc_html__( 'The Church Year', 'clc' ) . '</a>';
		}
		if ( $term instanceof WP_Term ) {
			foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
				$ancestor = get_term( $ancestor_id, $term->taxonomy );
				if ( $ancestor instanceof WP_Term ) {
					$crumbs[] = '<a href="' . esc_url( get_term_link( $ancestor ) ) . '">' . esc_html( clc_section_name( $ancestor ) ) . '</a>';
				}
			}
			$crumbs[] = '<span aria-current="page">' . esc_html( clc_section_name( $term ) ) . '</span>';
		}
	} elseif ( is_search() ) {
		$crumbs[] = '<span aria-current="page">' . esc_html__( 'Search', 'clc' ) . '</span>';
	} elseif ( is_404() ) {
		$crumbs[] = '<span aria-current="page">' . esc_html__( 'Not found', 'clc' ) . '</span>';
	} elseif ( is_archive() ) {
		$crumbs[] = '<span aria-current="page">' . wp_kses_post( get_the_archive_title() ) . '</span>';
	}

	echo '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'clc' ) . '">' . implode( ' <span class="sep" aria-hidden="true">&rsaquo;</span> ', $crumbs ) . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped above.
}

/**
 * The emblem: custom logo if set, otherwise the conference lamp from the media library.
 */
function clc_emblem() {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		echo wp_get_attachment_image( $logo_id, array( 64, 64 ), false, array( 'class' => 'emblem', 'alt' => '' ) );
		return;
	}
	// The lamp's smaller saved copies (100, 150 and 200px) instead of the 512px original.
	$base = esc_url( content_url( '/uploads/2015/10/cropped-lge_conf_logo1' ) );
	printf(
		'<img class="emblem" src="%1$s-150x150.png" srcset="%1$s-100x100.png 100w, %1$s-150x150.png 150w, %1$s-200x200.png 200w" sizes="64px" alt="" width="64" height="64">',
		$base // Already escaped above.
	);
}

/**
 * Tagline, with the conference motto as the default.
 *
 * @return string
 */
function clc_tagline() {
	$tagline = get_bloginfo( 'description' );
	return $tagline ? $tagline : __( 'Orthodox in doctrine and practice', 'clc' );
}

/**
 * Resolve a list of link specs to label/url/note, dropping any whose target is missing.
 * Spec keys: label, note (optional), and one of path (site path), page (page id), term (category id).
 *
 * @param array $specs Link specs.
 * @return array<int,array{label:string,url:string,note:string}>
 */
function clc_links( $specs ) {
	$out = array();
	foreach ( $specs as $spec ) {
		$url = '';
		if ( ! empty( $spec['path'] ) ) {
			$id  = url_to_postid( home_url( $spec['path'] ) );
			$url = $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : '';
		} elseif ( ! empty( $spec['page'] ) ) {
			$url = 'publish' === get_post_status( (int) $spec['page'] ) ? get_permalink( (int) $spec['page'] ) : '';
		} elseif ( ! empty( $spec['term'] ) ) {
			$link = get_term_link( (int) $spec['term'], 'category' );
			$url  = is_wp_error( $link ) ? '' : $link;
		}
		if ( $url ) {
			$out[] = array(
				'label' => (string) $spec['label'],
				'url'   => (string) $url,
				'note'  => isset( $spec['note'] ) ? (string) $spec['note'] : '',
			);
		}
	}
	return $out;
}

/**
 * One home-page door panel with a list of links.
 *
 * @param string $num        Roman numeral.
 * @param string $title      Heading.
 * @param string $intro      Short description.
 * @param array  $links      From clc_links().
 * @param string $more_url   Button link.
 * @param string $more_label Button text.
 */
function clc_door( $num, $title, $intro, $links, $more_url, $more_label ) {
	echo '<article class="panel"><span class="num" aria-hidden="true">' . esc_html( $num ) . '</span>';
	echo '<h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $intro ) . '</p>';
	if ( $links ) {
		echo '<ul>';
		foreach ( $links as $link ) {
			echo '<li><a href="' . esc_url( $link['url'] ) . '">' . esc_html( $link['label'] ) . '</a>';
			if ( $link['note'] ) {
				echo '<span class="note">, ' . esc_html( $link['note'] ) . '</span>';
			}
			echo '</li>';
		}
		echo '</ul>';
	}
	if ( $more_url ) {
		echo '<div class="foot"><a class="button ghost" href="' . esc_url( $more_url ) . '">' . esc_html( $more_label ) . '</a></div>';
	}
	echo '</article>';
}

/**
 * The opening Bible verse of a devotion, e.g. "Surely, I come quickly..." and "Revelation 22:20".
 * Devotions start with the verse, then an en dash and the reference.
 *
 * @param WP_Post $post Devotion.
 * @return array{text:string,ref:string}|null
 */
function clc_devotion_verse( $post ) {
	$text = trim( html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), ENT_QUOTES, 'UTF-8' ) );
	$text = preg_replace( '/\s+/u', ' ', $text );
	if ( ! preg_match( '/^(.{10,300}?)\s+[–—-]\s+((?:[1-3I]{1,3}\s)?[A-Z][A-Za-z.]+(?:\s[A-Z][a-z]+)*\s\d+:\d+(?:[-–,]\s?\d+(?::\d+)?)*)\.?/u', $text, $m ) ) {
		return null;
	}
	return array(
		'text' => trim( $m[1], " \t\n\r\0\x0B\"“”" ),
		'ref'  => $m[2],
	);
}

/**
 * A short description of the current page for search engines and link previews.
 * Home: the conference's own sentence. Posts and pages: the excerpt or the opening words.
 * Sections: the section's description, or a plain line naming it. Search, 404 and later list pages get none.
 *
 * @return string Plain text, at most 155 characters, or ''.
 */
function clc_get_meta_description() {
	if ( is_search() || is_404() || is_paged() ) {
		return '';
	}
	$desc = '';
	if ( is_front_page() ) {
		$desc = __( 'The Concordia Lutheran Conference: an organization of local congregations bound together in God-pleasing fellowship, in complete unity of faith and confession.', 'clc' );
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$desc = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$year = absint( get_query_var( 'cl_year' ) );
		if ( $year && is_category( 'cl-issues' ) ) {
			/* translators: %d: year */
			$desc = sprintf( __( 'Issues of The Concordia Lutheran from %d, from the Concordia Lutheran Conference library.', 'clc' ), $year );
		} else {
			$desc = term_description();
			if ( '' === trim( wp_strip_all_tags( $desc ) ) ) {
				/* translators: %s: section name */
				$desc = sprintf( __( '%s from the Concordia Lutheran Conference.', 'clc' ), single_term_title( '', false ) );
			}
		}
	}
	$desc = strip_shortcodes( (string) $desc );
	$desc = preg_replace( '/\[[^\]]*\]/', ' ', $desc ); // Leftover shortcodes from old plugins.
	$desc = html_entity_decode( wp_strip_all_tags( $desc, true ), ENT_QUOTES, 'UTF-8' );
	$desc = trim( preg_replace( '/\s+/u', ' ', $desc ) );
	return '' === $desc ? '' : wp_html_excerpt( $desc, 155, '…' );
}

/**
 * Title, address and picture for link previews (Open Graph), or null where the page gets none.
 *
 * @return array{title:string,url:string,type:string,image:string}|null
 */
function clc_share_details() {
	if ( is_search() || is_404() || is_paged() ) {
		return null;
	}
	$image = '';
	if ( is_front_page() ) {
		$title = get_bloginfo( 'name' );
		$url   = home_url( '/' );
		$type  = 'website';
	} elseif ( is_singular() ) {
		$post  = get_queried_object();
		$title = wp_strip_all_tags( get_the_title( $post ) );
		$url   = (string) wp_get_canonical_url( $post );
		$type  = 'article';
		if ( has_post_thumbnail( $post ) ) {
			$image = (string) get_the_post_thumbnail_url( $post, 'large' );
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term  = get_queried_object();
		$title = single_term_title( '', false );
		$url   = $term instanceof WP_Term ? get_term_link( $term ) : '';
		$type  = 'website';
		$year  = absint( get_query_var( 'cl_year' ) );
		if ( $year && is_category( 'cl-issues' ) && is_string( $url ) ) {
			/* translators: 1: The Concordia Lutheran, 2: year */
			$title = sprintf( __( '%1$s, %2$d', 'clc' ), $title, $year );
			$url   = add_query_arg( 'cl_year', $year, $url );
		}
	} else {
		return null;
	}
	if ( ! is_string( $url ) || '' === $url || '' === $title ) {
		return null;
	}
	if ( '' === $image ) {
		// The conference lamp, at a size link previews accept.
		$image = content_url( '/uploads/2015/10/cropped-lge_conf_logo1-450x450.png' );
	}
	return array(
		'title' => $title,
		'url'   => $url,
		'type'  => $type,
		'image' => $image,
	);
}

add_action( 'wp_head', 'clc_meta_description', 2 );
/**
 * Meta description plus Open Graph tags, so shared links show a title, a line of text and the lamp.
 */
function clc_meta_description() {
	$desc = clc_get_meta_description();
	if ( '' !== $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	$share = clc_share_details();
	if ( ! $share ) {
		return;
	}
	$tags = array(
		'og:site_name' => get_bloginfo( 'name' ),
		'og:type'      => $share['type'],
		'og:title'     => $share['title'],
		'og:url'       => $share['url'],
		'og:image'     => $share['image'],
	);
	if ( '' !== $desc ) {
		$tags['og:description'] = $desc;
	}
	foreach ( $tags as $property => $content ) {
		$value = in_array( $property, array( 'og:url', 'og:image' ), true ) ? esc_url( $content ) : esc_attr( $content );
		echo '<meta property="' . esc_attr( $property ) . '" content="' . $value . '">' . "\n"; // Escaped above.
	}
	echo '<meta name="twitter:card" content="summary">' . "\n";
}

add_action( 'wp_head', 'clc_icon_fallback', 3 );
/**
 * Browser tab and home-screen icons from the conference lamp, until a Site Icon is chosen in the Customizer.
 */
function clc_icon_fallback() {
	if ( has_site_icon() ) {
		return;
	}
	$base = content_url( '/uploads/2015/10/cropped-lge_conf_logo1' );
	printf( '<link rel="icon" href="%s" sizes="32x32">' . "\n", esc_url( $base . '-32x32.png' ) );
	printf( '<link rel="icon" href="%s" sizes="192x192">' . "\n", esc_url( $base . '-192x192.png' ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $base . '-180x180.png' ) );
}

/**
 * Tidy leftover empty lines in post text.
 *
 * Old posts often hold several empty paragraphs in a row, used as spacers.
 * Keep one where there were several, so a single blank line (such as the
 * break between hymn stanzas) stays, and drop empty lines at the very start
 * and end. The stored text is not changed.
 *
 * @param string $html Post text after formatting.
 * @return string
 */
function clc_tidy_empty_paragraphs( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<p' ) ) {
		return $html;
	}
	$blank = '(?:\s|&nbsp;|&#160;|\x{00A0}|<br\s*/?>|<!--.*?-->)';
	$empty = '<p[^>]*>(?:' . $blank . '|<(?:strong|em|b|i|span)[^>]*>' . $blank . '*</(?:strong|em|b|i|span)>)*</p>';
	$out   = preg_replace_callback(
		'~(' . $empty . ')(?:\s*' . $empty . ')+~iu',
		static function ( $m ) {
			return $m[1];
		},
		$html
	);
	if ( null === $out ) {
		return $html;
	}
	$out = preg_replace( '~^(?:\s*' . $empty . ')+~iu', '', $out );
	$out = preg_replace( '~(?:' . $empty . '\s*)+$~iu', '', (string) $out );
	return null === $out ? $html : $out;
}
add_filter( 'the_content', 'clc_tidy_empty_paragraphs', 20 );

/**
 * Put the headings inside post text in order under the page title.
 *
 * The page title is the one main heading (h1). Old posts often start their own
 * headings at h3, h5 or even h1, used for size rather than structure, which
 * leaves gaps a screen reader announces. When the text's highest heading is not
 * h2, every heading is moved up or down by the same number of levels so the
 * highest becomes h2, and keeps its old size through a `clc-look-hN` class. The
 * stored text is not changed.
 *
 * @param string $html Post text after formatting.
 * @return string
 */
function clc_fix_heading_levels( $html ) {
	if ( ! is_string( $html ) || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
		return $html;
	}
	if ( ! preg_match_all( '~<h([1-6])(?=[\s>])~i', $html, $m ) ) {
		return $html;
	}
	$shift = min( array_map( 'intval', $m[1] ) ) - 2;
	if ( 0 === $shift ) {
		return $html;
	}
	$out = preg_replace_callback(
		'~<(/?)h([1-6])(\s[^>]*)?>~i',
		static function ( $t ) use ( $shift ) {
			$old = (int) $t[2];
			$new = max( 2, min( 6, $old - $shift ) );
			if ( '/' === $t[1] ) {
				return '</h' . $new . '>';
			}
			$attr = isset( $t[3] ) ? $t[3] : '';
			$look = 'clc-look-h' . $old;
			if ( preg_match( '~\sclass=(["\'])~i', $attr ) ) {
				$attr = preg_replace( '~(\sclass=(["\']))~i', '$1' . $look . ' ', $attr, 1 );
			} else {
				$attr .= ' class="' . $look . '"';
			}
			return '<h' . $new . $attr . '>';
		},
		$html
	);
	return null === $out ? $html : $out;
}
add_filter( 'the_content', 'clc_fix_heading_levels', 25 );

/**
 * Pictures in post text.
 *
 * A picture from another website gets referrerpolicy="no-referrer", because
 * some sites refuse pictures shown on other sites when told where they are
 * shown. A picture with no alt attribute at all gets alt="", so screen
 * readers skip it instead of reading out its file name. Stored text is not
 * changed, and an existing alt text is left as it is.
 *
 * @param string $tag     The img tag.
 * @param string $context Where it is shown.
 * @return string
 */
function clc_content_img_tag( $tag, $context = '' ) {
	if ( ! preg_match( '/\\balt\s*=/i', $tag ) ) {
		$tag = preg_replace( '/^<img\b/i', '<img alt=""', $tag, 1 );
	}
	if ( preg_match( '/\\bsrc\s*=\s*["\']https?:\/\/([^\/"\']+)/i', $tag, $m ) ) {
		$own = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( strtolower( $m[1] ) !== strtolower( (string) $own ) && ! preg_match( '/\\breferrerpolicy\s*=/i', $tag ) ) {
			$tag = preg_replace( '/^<img\b/i', '<img referrerpolicy="no-referrer"', $tag, 1 );
		}
	}
	return $tag;
}
add_filter( 'wp_content_img_tag', 'clc_content_img_tag', 10, 2 );

/**
 * Where the menu's Manage item goes for the signed-in person, or '' when they may manage nothing.
 * The Manage area (CLC Manage) decides who may open which tab; without it, officers who give roles
 * (CLC Access) still get a way to their screen.
 *
 * @return string
 */
function clc_manage_link() {
	if ( ! is_user_logged_in() ) {
		return '';
	}
	if ( function_exists( 'clc_manage_my_tabs' ) && function_exists( 'clc_manage_url' ) ) {
		return clc_manage_my_tabs() ? clc_manage_url() : '';
	}
	if ( current_user_can( 'clc_manage_access_roles' ) || current_user_can( 'clc_assign_officers' ) ) {
		return home_url( '/manage/roles/' );
	}
	return '';
}
