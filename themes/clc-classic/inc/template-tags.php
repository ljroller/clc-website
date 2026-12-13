<?php
/**
 * Template helpers reproducing the Responsive 3.40 markup used on the old site.
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Breadcrumbs (port of responsive_breadcrumb_lists; not shown on the front page or search).
 */
function clc_classic_breadcrumbs() {
	if ( is_front_page() || is_search() ) {
		return;
	}

	$delimiter   = ' <span class="chevron">&#8250;</span> ';
	$before      = '<span class="breadcrumb-current">';
	$after       = '</span>';
	$before_link = '<span class="breadcrumb" typeof="v:Breadcrumb" vocab="https://schema.org/">';
	$after_link  = '</span>';
	$link_att    = ' rel="v:url" property="v:title"';
	$crumb       = static function ( $url, $label ) use ( $before_link, $after_link, $link_att ) {
		return $before_link . '<a' . $link_att . ' href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>' . $after_link;
	};
	$cat_chain   = static function ( $cat_id ) use ( $delimiter, $before_link, $after_link, $link_att ) {
		$cats = get_category_parents( $cat_id, true, $delimiter );
		if ( is_wp_error( $cats ) ) {
			return '';
		}
		$cats = str_replace( '<a', $before_link . '<a' . $link_att, $cats );
		return str_replace( '</a>', '</a>' . $after_link, $cats );
	};

	$queried   = get_queried_object();
	$parent_id = ( $queried instanceof WP_Post ) ? (int) $queried->post_parent : 0;

	$out = '<div class="breadcrumb-list" xmlns:v="http://rdf.data-vocabulary.org/#">' . $crumb( home_url( '/' ), __( 'Home', 'clc-classic' ) ) . $delimiter;

	if ( is_home() ) {
		$out .= $before . esc_html( get_the_title( (int) get_option( 'page_for_posts' ) ) ) . $after;
	} elseif ( is_category() ) {
		$this_cat = get_category( (int) get_query_var( 'cat' ) );
		if ( $this_cat && ! is_wp_error( $this_cat ) && $this_cat->parent ) {
			$out .= $cat_chain( $this_cat->parent );
		}
		/* translators: %s: category name. */
		$out .= $before . sprintf( esc_html__( 'Archive for %s', 'clc-classic' ), esc_html( single_cat_title( '', false ) ) ) . $after;
	} elseif ( is_day() ) {
		$out .= $crumb( get_year_link( (int) get_the_time( 'Y' ) ), get_the_time( 'Y' ) ) . $delimiter;
		$out .= $crumb( get_month_link( (int) get_the_time( 'Y' ), (int) get_the_time( 'm' ) ), get_the_time( 'F' ) ) . $delimiter;
		$out .= $before . esc_html( get_the_time( 'd' ) ) . $after;
	} elseif ( is_month() ) {
		$out .= $crumb( get_year_link( (int) get_the_time( 'Y' ) ), get_the_time( 'Y' ) ) . $delimiter;
		$out .= $before . esc_html( get_the_time( 'F' ) ) . $after;
	} elseif ( is_year() ) {
		$out .= $before . esc_html( get_the_time( 'Y' ) ) . $after;
	} elseif ( is_single() && ! is_attachment() ) {
		if ( 'post' !== get_post_type() ) {
			$pto  = get_post_type_object( get_post_type() );
			$out .= $crumb( (string) get_post_type_archive_link( $pto->name ), $pto->labels->singular_name );
			$out .= $delimiter . $before . esc_html( get_the_title() ) . $after;
		} else {
			$cats = get_the_category();
			if ( ! empty( $cats ) ) {
				$out .= $cat_chain( $cats[0]->term_id );
			}
			$out .= $before . esc_html( get_the_title() ) . $after;
		}
	} elseif ( is_attachment() ) {
		$parent = $parent_id ? get_post( $parent_id ) : null;
		if ( $parent ) {
			$cats = get_the_category( $parent->ID );
			if ( ! empty( $cats ) ) {
				$out .= $cat_chain( $cats[0]->term_id );
			}
			$out .= $crumb( get_permalink( $parent ), $parent->post_title ) . $delimiter;
		}
		$out .= $before . esc_html( get_the_title() ) . $after;
	} elseif ( is_page() ) {
		$trail = array();
		while ( $parent_id ) {
			$page      = get_post( $parent_id );
			$trail[]   = $crumb( get_permalink( $page->ID ), get_the_title( $page->ID ) );
			$parent_id = (int) $page->post_parent;
		}
		if ( $trail ) {
			$out .= implode( $delimiter, array_reverse( $trail ) ) . $delimiter;
		}
		$out .= $before . esc_html( get_the_title() ) . $after;
	} elseif ( is_tag() ) {
		/* translators: %s: tag name. */
		$out .= $before . sprintf( esc_html__( 'Posts tagged %s', 'clc-classic' ), esc_html( single_tag_title( '', false ) ) ) . $after;
	} elseif ( is_author() ) {
		/* translators: %s: author name. */
		$out .= $before . sprintf( esc_html__( 'View all posts by %s', 'clc-classic' ), esc_html( get_the_author_meta( 'display_name', (int) get_query_var( 'author' ) ) ) ) . $after;
	} elseif ( is_404() ) {
		$out .= $before . esc_html__( 'Error 404', 'clc-classic' ) . $after;
	}

	$page_num = get_query_var( 'page' ) ? get_query_var( 'page' ) : get_query_var( 'paged' );
	if ( $page_num ) {
		/* translators: %s: page number. */
		$out .= $delimiter . sprintf( esc_html__( 'Page %s', 'clc-classic' ), (int) $page_num );
	}

	echo $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
}

/**
 * Archive and search byline: "Posted on DATE by AVATAR AUTHOR | Posted in CATS".
 */
function clc_classic_post_meta_archive() {
	printf(
		'<i class="fa fa-calendar" aria-hidden="true"></i><span class="meta-prep meta-prep-author posted">%1$s</span><a href="%2$s" title="%3$s" rel="bookmark"><time class="timestamp updated" datetime="%4$s">%5$s</time></a><span class="byline"> %6$s </span><span class="author vcard"><a class="url fn n" href="%7$s" title="%8$s"><span class="author-gravtar">%9$s</span>%10$s</a></span>',
		esc_html__( 'Posted on ', 'clc-classic' ),
		esc_url( get_permalink() ),
		esc_attr( get_the_title() ),
		esc_attr( get_the_date( 'c' ) ),
		esc_html( get_the_date() ),
		esc_html__( 'by', 'clc-classic' ),
		esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ),
		/* translators: %s: author name. */
		esc_attr( sprintf( __( 'View all posts by %s', 'clc-classic' ), get_the_author() ) ),
		get_avatar( (int) get_the_author_meta( 'ID' ), 32 ),
		esc_html( get_the_author() )
	);
	clc_classic_posted_in();
}

/**
 * Single post byline: "AVATAR AUTHOR | Posted on DATE | Posted in CATS".
 */
function clc_classic_post_meta_single() {
	printf(
		'<span class="author vcard"><a class="url fn n" href="%1$s" title="%2$s"><span class="author-gravtar">%3$s</span><span>%4$s</span></a></span><i class="fa fa-calendar" aria-hidden="true"></i><span>%5$s</span><span class="meta-prep meta-prep-author posted"><a href="%6$s" title="%7$s" rel="bookmark"><time class="timestamp updated" datetime="%8$s">%9$s</time></a></span>',
		esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ),
		/* translators: %s: author name. */
		esc_attr( sprintf( __( 'View all posts by %s', 'clc-classic' ), get_the_author() ) ),
		get_avatar( (int) get_the_author_meta( 'ID' ), 32 ),
		esc_html( get_the_author() ),
		esc_html__( 'Posted on ', 'clc-classic' ),
		esc_url( get_permalink() ),
		esc_attr( get_the_title() ),
		esc_attr( get_the_date( 'c' ) ),
		esc_html( get_the_date() )
	);
	clc_classic_posted_in();
}

/**
 * "Posted in" category list.
 */
function clc_classic_posted_in() {
	$cats = get_the_category_list( ', ' );
	if ( $cats ) {
		/* translators: %s: category links. */
		echo "\n\t\t<span class='posted-in'>\n\t\t" . sprintf( esc_html__( 'Posted in %s', 'clc-classic' ), $cats ) . "\n\t\t</span>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core link markup.
	}
}

/**
 * "Tagged with:" line under posts.
 */
function clc_classic_post_data() {
	echo '<div class="post-data">';
	$tags = get_the_tag_list( esc_html__( 'Tagged with:', 'clc-classic' ) . ' ', ', ', '<br />' );
	if ( $tags && ! is_wp_error( $tags ) ) {
		echo $tags; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core link markup.
	}
	echo '</div><!-- end of .post-data -->';
}

/**
 * Relative date like the old widget: "8 hours ago", "1 day ago".
 *
 * @param int|WP_Post $post Post.
 * @return string
 */
function clc_classic_time_ago( $post ) {
	/* translators: %s: human-readable time difference. */
	return sprintf( __( '%s ago', 'clc-classic' ), human_time_diff( (int) get_post_time( 'U', true, $post ), time() ) );
}

/**
 * Recent-posts list in the markup of the old "Recent Posts Widget Extended" plugin.
 *
 * @param array $args {
 *     @type string $title         Widget title.
 *     @type string $id            Wrapper id (old widget id, kept for styling).
 *     @type string $classes       Extra wrapper classes.
 *     @type array  $query         WP_Query args.
 *     @type bool   $excerpt       Show excerpt.
 *     @type int    $length        Excerpt length in words.
 *     @type bool   $date_relative Show "x ago" date.
 *     @type bool   $readmore      Show "Read More »".
 *     @type bool   $footer        Footer layout (grid column wrapper).
 * }
 */
function clc_classic_recent_posts( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'title'         => '',
			'id'            => '',
			'classes'       => '',
			'query'         => array(),
			'excerpt'       => false,
			'length'        => 10,
			'date_relative' => false,
			'readmore'      => false,
			'footer'        => false,
		)
	);

	$query = new WP_Query(
		wp_parse_args(
			$args['query'],
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		)
	);

	if ( $args['footer'] ) {
		echo '<div id="' . esc_attr( $args['id'] ) . '" class="grid col-300 rpwe_widget recent-posts-extended ' . esc_attr( $args['classes'] ) . '"><div class="widget-wrapper">';
	} else {
		echo '<div id="' . esc_attr( $args['id'] ) . '" class="widget-wrapper rpwe_widget recent-posts-extended ' . esc_attr( $args['classes'] ) . '">';
	}
	if ( $args['title'] ) {
		echo '<div class="widget-title"><h3>' . esc_html( $args['title'] ) . '</h3></div>';
	}
	echo '<div class="rpwe-block"><ul class="rpwe-ul">';
	foreach ( $query->posts as $p ) {
		$link = get_permalink( $p );
		echo '<li class="rpwe-li rpwe-clearfix"><h3 class="rpwe-title"><a href="' . esc_url( $link ) . '" target="_self">' . esc_html( get_the_title( $p ) ) . '</a></h3>';
		if ( $args['date_relative'] ) {
			echo '<time class="rpwe-time published" datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( clc_classic_time_ago( $p ) ) . '</time>';
		}
		if ( $args['excerpt'] ) {
			$text = has_excerpt( $p ) ? $p->post_excerpt : strip_shortcodes( $p->post_content );
			echo '<div class="rpwe-summary">' . esc_html( wp_trim_words( wp_strip_all_tags( $text ), (int) $args['length'], '' ) ) . ' &hellip;';
			if ( $args['readmore'] ) {
				echo '<a href="' . esc_url( $link ) . '" class="more-link">' . esc_html__( 'Read More', 'clc-classic' ) . ' &raquo;</a>';
			}
			echo '</div>';
		}
		echo '</li>';
	}
	echo '</ul></div>';
	echo $args['footer'] ? '</div></div>' : '</div>';
}

/**
 * The "Site Updates" monthly archive dropdown.
 */
function clc_classic_archive_dropdown() {
	?>
	<div id="archives-11" class="widget-wrapper widget_archive"><div class="widget-title"><h3><?php esc_html_e( 'Site Updates', 'clc-classic' ); ?></h3></div>
		<label class="screen-reader-text" for="archives-dropdown-11"><?php esc_html_e( 'Site Updates', 'clc-classic' ); ?></label>
		<select id="archives-dropdown-11" name="archive-dropdown" onchange="if(this.value){document.location.href=this.value;}">
			<option value=""><?php esc_html_e( 'Select Month', 'clc-classic' ); ?></option>
			<?php
			wp_get_archives(
				array(
					'type'            => 'monthly',
					'format'          => 'option',
					'show_post_count' => true,
				)
			);
			?>
		</select>
	</div>
	<?php
}

/**
 * Main navigation: Home + published top-level pages, like the old theme's fallback menu.
 * Uses a menu assigned to "Header Menu" instead, if one is set later.
 */
function clc_classic_main_nav() {
	if ( has_nav_menu( 'header-menu' ) ) {
		wp_nav_menu(
			array(
				'theme_location'  => 'header-menu',
				'container'       => 'nav',
				'container_id'    => 'main-nav',
				'container_class' => 'main-nav',
				'menu_class'      => 'menu',
				'fallback_cb'     => false,
			)
		);
		return;
	}
	$home_class = is_front_page() ? 'current_page_item' : '';
	echo '<nav id="main-nav" class="main-nav"><ul class="menu">';
	echo '<li class="' . esc_attr( $home_class ) . '"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'clc-classic' ) . '</a></li>';
	wp_list_pages(
		array(
			'title_li'    => '',
			'exclude'     => (string) get_option( 'page_on_front' ),
			'sort_column' => 'menu_order, post_title',
			'depth'       => 0,
		)
	);
	echo '</ul></nav>';
}
