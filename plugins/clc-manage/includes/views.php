<?php
/**
 * What the Manage area draws: the page head, notices, the Manage home and the lists. The forms are in views-forms.php.
 *
 * @package CLC_Manage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Draw the page for this address. */
function clc_manage_render() {
	$uid   = get_current_user_id();
	$error = get_transient( 'clc_m_err_' . $uid );
	$keep  = get_transient( 'clc_m_keep_' . $uid );
	delete_transient( 'clc_m_err_' . $uid );
	delete_transient( 'clc_m_keep_' . $uid );
	$keep    = ( $error && is_array( $keep ) ) ? $keep : array();
	$notices = clc_manage_notice_html();
	if ( $error ) {
		$notices .= '<div class="clc-m-notice is-bad" role="alert"><p>' . esc_html( (string) $error ) . ' Nothing was saved.</p></div>';
	}

	$tab  = clc_manage_current_tab();
	$item = clc_manage_current_item();
	if ( 'home' === $tab ) {
		clc_manage_view_home( $notices );
		return;
	}
	if ( 'files' === $tab ) {
		clc_manage_view_files( $notices );
		return;
	}
	if ( '' === $item ) {
		if ( 'devotions' === $tab ) {
			clc_manage_view_devotions( $notices );
		} elseif ( 'posts' === $tab ) {
			clc_manage_view_posts( $notices );
		} else {
			clc_manage_view_pages( $notices );
		}
		return;
	}
	$post = 'new' === $item ? null : get_post( (int) $item );
	if ( 'new' !== $item && ( ! $post || ! current_user_can( 'edit_post', $post->ID ) || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) ) {
		clc_manage_head( 'Not found', '', clc_manage_url( $tab ), clc_manage_tabs()[ $tab ] );
		echo '<div class="wrap narrow clc-m-body"><p>That could not be found, or your account cannot change it.</p></div>';
		return;
	}
	if ( 'pages' === $tab ) {
		clc_manage_view_page_form( $post, $notices, $keep );
		return;
	}
	if ( $post && 'post' === $post->post_type ) {
		$is_devotion = has_category( CLC_MANAGE_DEVOTIONS_CAT, $post );
		if ( $is_devotion !== ( 'devotions' === $tab ) ) {
			// The other form owns it: say where, rather than open the wrong one.
			clc_manage_head( get_the_title( $post ), '', clc_manage_url( $tab ), clc_manage_tabs()[ $tab ] );
			echo '<div class="wrap narrow clc-m-body"><p><a class="button" href="' . esc_url( clc_manage_edit_url( $post ) ) . '">Open it in ' . esc_html( $is_devotion ? 'Devotions' : 'Posts' ) . '</a></p></div>';
			return;
		}
	}
	clc_manage_view_entry_form( 'devotions' === $tab, $post, $notices, $keep );
}

/**
 * The page head.
 *
 * @param string $title      Heading.
 * @param string $lede       Line under it.
 * @param string $back_url   Where the eyebrow link goes ('' for none).
 * @param string $back_label Eyebrow link text.
 * @param string $pill       A small label after the heading.
 */
function clc_manage_head( $title, $lede, $back_url = '', $back_label = '', $pill = '' ) {
	echo '<header class="listing-head clc-m-head"><div class="wrap narrow">';
	if ( '' !== $back_url ) {
		echo '<p class="eyebrow"><a href="' . esc_url( $back_url ) . '">&larr; ' . esc_html( $back_label ) . '</a></p>';
	} else {
		echo '<p class="eyebrow">Manage</p>';
	}
	echo '<h1>' . esc_html( $title ) . ( '' !== $pill ? ' <span class="clc-m-pill">' . esc_html( $pill ) . '</span>' : '' ) . '</h1>';
	if ( '' !== $lede ) {
		echo '<p class="lede">' . esc_html( $lede ) . '</p>';
	}
	echo '</div></header>';
}

/** @return string The message after a change, as HTML. */
function clc_manage_notice_html() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	$done     = isset( $_GET['done'] ) ? sanitize_key( (string) wp_unslash( $_GET['done'] ) ) : '';
	$uploaded = isset( $_GET['uploaded'] ) ? absint( $_GET['uploaded'] ) : 0;
	// phpcs:enable
	$messages = array(
		'publish' => 'Published. It is on the site now.',
		'future'  => 'Scheduled. It will appear on the site on its date.',
		'draft'   => 'Saved as a draft. Only people who can manage posts can see it.',
		'pending' => 'Saved and waiting for someone who can publish to look it over.',
		'private' => 'Saved.',
		'saved'   => 'Saved. The page shows the new text now.',
	);
	if ( $uploaded && current_user_can( 'edit_post', $uploaded ) ) {
		return '<div class="clc-m-notice" role="status"><p>Uploaded "' . esc_html( get_the_title( $uploaded ) ) . '". Its link is at the top of the list below.</p></div>';
	}
	if ( isset( $messages[ $done ] ) ) {
		return '<div class="clc-m-notice" role="status"><p>' . esc_html( $messages[ $done ] ) . '</p></div>';
	}
	return '';
}

/** The Manage home: one tile per tab. */
function clc_manage_view_home( $notices ) {
	$user = wp_get_current_user();
	clc_manage_head( 'Manage', 'Hello, ' . $user->display_name . '. Everything you look after on the conference site is here.' );
	echo '<div class="wrap narrow clc-m-body">' . $notices . '<ul class="clc-m-tiles">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped.
	$about = array(
		'devotions' => 'Write the daily devotions, schedule them for their date and change ones already posted.',
		'posts'     => 'Sermons, news, Concordia Lutheran articles, papers: everything that is not a daily devotion.',
		'files'     => 'Upload PDFs, sermon audio and pictures, and copy their links.',
		'pages'     => 'Change the text of the site\'s pages, such as the Directory or Doctrine and Documents.',
		'roles'     => 'Make officer roles and give them to people.',
	);
	$labels = clc_manage_tabs();
	foreach ( clc_manage_my_tabs() as $tab ) {
		$extra = '';
		if ( 'devotions' === $tab ) {
			$n     = count( clc_manage_devotions_upcoming() );
			$extra = $n ? sprintf( _n( '%d coming up', '%d coming up', $n, 'clc-manage' ), $n ) : '';
		}
		echo '<li><a class="clc-m-tile" href="' . esc_url( clc_manage_url( $tab ) ) . '"><span class="clc-m-tile-title">' . esc_html( $labels[ $tab ] ) . '</span><span class="clc-m-tile-text">' . esc_html( $about[ $tab ] ) . '</span>' . ( '' !== $extra ? '<span class="clc-m-pill">' . esc_html( $extra ) . '</span>' : '' ) . '</a></li>';
	}
	echo '</ul></div>';
}

/**
 * Devotions not yet on the site, soonest first.
 *
 * @return WP_Post[]
 */
function clc_manage_devotions_upcoming() {
	return get_posts(
		array(
			'cat'              => CLC_MANAGE_DEVOTIONS_CAT,
			'post_status'      => array( 'future', 'draft', 'pending' ),
			'posts_per_page'   => 60,
			'orderby'          => 'date',
			'order'            => 'ASC',
			'suppress_filters' => false,
			'author'           => current_user_can( 'edit_others_posts' ) ? '' : get_current_user_id(),
		)
	);
}

/**
 * One row of a post list.
 *
 * @param WP_Post $post Post.
 * @param string  $meta Line under the title (plain text).
 */
function clc_manage_row( $post, $meta ) {
	$title = get_the_title( $post );
	echo '<li class="clc-m-item"><a class="clc-m-item-link" href="' . esc_url( clc_manage_edit_url( $post ) ) . '"><span class="clc-m-item-title">' . esc_html( '' !== $title ? $title : '(no title)' ) . '</span><span class="clc-m-item-meta">' . esc_html( $meta ) . '</span></a></li>';
}

/**
 * A search box with optional selects, sent by GET.
 *
 * @param string $action  Address.
 * @param string $q       Current search.
 * @param array  $selects name => array( label, options value => label, current ).
 */
function clc_manage_filter_form( $action, $q, $selects = array() ) {
	echo '<form class="clc-m-filter" method="get" action="' . esc_url( $action ) . '" role="search">';
	echo '<p class="clc-m-field"><label for="clc-m-q">Search</label><input type="search" id="clc-m-q" name="q" value="' . esc_attr( $q ) . '" placeholder="Words in the title or text"></p>';
	foreach ( $selects as $name => $sel ) {
		echo '<p class="clc-m-field"><label for="clc-m-' . esc_attr( $name ) . '">' . esc_html( $sel[0] ) . '</label><select id="clc-m-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $sel[1] as $value => $label ) {
			echo '<option value="' . esc_attr( (string) $value ) . '"' . selected( (string) $sel[2], (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';
	}
	echo '<p class="clc-m-field clc-m-filter-go"><button class="button ghost" type="submit">Show</button></p></form>';
}

/**
 * Page numbers.
 *
 * @param int    $page  Current page.
 * @param int    $pages Number of pages.
 * @param string $base  Address without the page argument.
 */
function clc_manage_pager( $page, $pages, $base ) {
	if ( $pages < 2 ) {
		return;
	}
	echo '<nav class="clc-m-pager" aria-label="More">';
	if ( $page > 1 ) {
		echo '<a class="button ghost" href="' . esc_url( add_query_arg( 'pg', $page - 1, $base ) ) . '">Newer</a>';
	}
	echo '<span class="clc-m-dim">Page ' . (int) $page . ' of ' . (int) $pages . '</span>';
	if ( $page < $pages ) {
		echo '<a class="button ghost" href="' . esc_url( add_query_arg( 'pg', $page + 1, $base ) ) . '">Older</a>';
	}
	echo '</nav>';
}

/** @return array{q:string,pg:int} The list's search and page number. */
function clc_manage_list_args() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a read-only list.
	return array(
		'q'  => isset( $_GET['q'] ) ? sanitize_text_field( (string) wp_unslash( $_GET['q'] ) ) : '',
		'pg' => isset( $_GET['pg'] ) ? max( 1, absint( $_GET['pg'] ) ) : 1,
	);
	// phpcs:enable
}

/**
 * The church-year day of a devotion, as text.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function clc_manage_day_name( $post ) {
	$terms = get_the_terms( $post, 'church_year' );
	return ( $terms && ! is_wp_error( $terms ) ) ? html_entity_decode( $terms[0]->name, ENT_QUOTES, 'UTF-8' ) : '';
}

/** The Devotions list. */
function clc_manage_view_devotions( $notices ) {
	clc_manage_head( 'Devotions', 'Daily devotions: the ones coming up first, then the ones already on the site.' );
	$args = clc_manage_list_args();
	echo '<div class="wrap narrow clc-m-body">' . $notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped.
	echo '<p class="clc-m-actions"><a class="button" href="' . esc_url( clc_manage_url( 'devotions', 'new' ) ) . '">New devotion</a></p>';

	if ( '' === $args['q'] && 1 === $args['pg'] ) {
		$coming = clc_manage_devotions_upcoming();
		echo '<section class="clc-m-panel"><h2>Coming up</h2>';
		if ( $coming ) {
			echo '<ol class="clc-m-list">';
			foreach ( $coming as $p ) {
				$day = clc_manage_day_name( $p );
				clc_manage_row( $p, get_the_date( 'D, M j, Y', $p ) . ' · ' . clc_manage_status_label( $p->post_status ) . ( '' !== $day ? ' · ' . $day : '' ) );
			}
			echo '</ol>';
		} else {
			echo '<p class="clc-m-dim">Nothing is scheduled or waiting. Devotions you schedule appear here until their day.</p>';
		}
		echo '</section>';
	}

	$query = new WP_Query(
		array(
			'cat'            => CLC_MANAGE_DEVOTIONS_CAT,
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'paged'          => $args['pg'],
			's'              => $args['q'],
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	echo '<section class="clc-m-panel"><h2>On the site</h2>';
	clc_manage_filter_form( clc_manage_url( 'devotions' ), $args['q'] );
	if ( $query->posts ) {
		echo '<ol class="clc-m-list">';
		foreach ( $query->posts as $p ) {
			$day = clc_manage_day_name( $p );
			clc_manage_row( $p, get_the_date( 'D, M j, Y', $p ) . ( '' !== $day ? ' · ' . $day : '' ) );
		}
		echo '</ol>';
		clc_manage_pager( $args['pg'], (int) $query->max_num_pages, add_query_arg( 'q', $args['q'], clc_manage_url( 'devotions' ) ) );
	} else {
		echo '<p class="clc-m-dim">No devotions found' . ( '' !== $args['q'] ? ' for "' . esc_html( $args['q'] ) . '"' : '' ) . '.</p>';
	}
	echo '</section></div>';
}

/** The Posts list: everything but devotions. */
function clc_manage_view_posts( $notices ) {
	clc_manage_head( 'Posts', 'Sermons, news, Concordia Lutheran articles and papers, newest first.' );
	$args     = clc_manage_list_args();
	$sections = clc_manage_sections();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a read-only list.
	$section = isset( $_GET['section'] ) ? absint( $_GET['section'] ) : 0;
	$show    = isset( $_GET['show'] ) ? sanitize_key( (string) wp_unslash( $_GET['show'] ) ) : '';
	// phpcs:enable
	$section  = isset( $sections[ $section ] ) ? $section : 0;
	$statuses = array(
		''          => array( 'publish', 'future', 'draft', 'pending', 'private' ),
		'published' => array( 'publish', 'private' ),
		'notyet'    => array( 'future', 'draft', 'pending' ),
	);
	$show     = isset( $statuses[ $show ] ) ? $show : '';

	echo '<div class="wrap narrow clc-m-body">' . $notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped.
	echo '<p class="clc-m-actions"><a class="button" href="' . esc_url( clc_manage_url( 'posts', 'new' ) ) . '">New post</a></p>';
	$query = new WP_Query(
		array(
			'post_type'        => 'post',
			'post_status'      => $statuses[ $show ],
			'category__in'     => $section ? array( $section ) : array_keys( $sections ),
			'category__not_in' => array( CLC_MANAGE_DEVOTIONS_CAT ),
			'posts_per_page'   => 20,
			'paged'            => $args['pg'],
			's'                => $args['q'],
			'orderby'          => 'date',
			'order'            => 'DESC',
			'author'           => current_user_can( 'edit_others_posts' ) ? '' : get_current_user_id(),
		)
	);
	echo '<section class="clc-m-panel">';
	clc_manage_filter_form(
		clc_manage_url( 'posts' ),
		$args['q'],
		array(
			'section' => array( 'Section', array( 0 => 'All sections' ) + $sections, $section ),
			'show'    => array(
				'Showing',
				array(
					''          => 'Everything',
					'published' => 'On the site',
					'notyet'    => 'Drafts and scheduled',
				),
				$show,
			),
		)
	);
	if ( $query->posts ) {
		echo '<ol class="clc-m-list">';
		foreach ( $query->posts as $p ) {
			$cats = get_the_category( $p->ID );
			$name = $cats ? html_entity_decode( $cats[0]->name, ENT_QUOTES, 'UTF-8' ) : '';
			clc_manage_row( $p, ( '' !== $name ? $name . ' · ' : '' ) . get_the_date( 'M j, Y', $p ) . ( 'publish' !== $p->post_status ? ' · ' . clc_manage_status_label( $p->post_status ) : '' ) );
		}
		echo '</ol>';
		clc_manage_pager(
			$args['pg'],
			(int) $query->max_num_pages,
			add_query_arg(
				array(
					'q'       => $args['q'],
					'section' => $section,
					'show'    => $show,
				),
				clc_manage_url( 'posts' )
			)
		);
	} else {
		echo '<p class="clc-m-dim">No posts found.</p>';
	}
	echo '</section></div>';
}

/** The Pages list. */
function clc_manage_view_pages( $notices ) {
	clc_manage_head( 'Pages', 'The site\'s own pages. Open one to change its text.' );
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'private', 'pending' ),
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	echo '<div class="wrap narrow clc-m-body">' . $notices . '<section class="clc-m-panel"><ol class="clc-m-list">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped.
	$shown = 0;
	foreach ( $pages as $p ) {
		if ( ! clc_manage_page_editable( $p ) || ! current_user_can( 'edit_post', $p->ID ) ) {
			continue;
		}
		++$shown;
		$meta = 'publish' === $p->post_status ? 'On the site' : ( 'private' === $p->post_status ? 'Private: only signed-in editors see it' : clc_manage_status_label( $p->post_status ) );
		clc_manage_row( $p, $meta . ' · changed ' . get_the_modified_date( 'M j, Y', $p ) );
	}
	echo '</ol>';
	if ( ! $shown ) {
		echo '<p class="clc-m-dim">There are no pages your account can change.</p>';
	}
	echo '<p class="clc-m-dim">The home page\'s words are not here: they are set in the theme\'s Home page settings.</p></section></div>';
}

/** The Files tab: upload, then a list of files with their links. */
function clc_manage_view_files( $notices ) {
	clc_manage_head( 'Files', 'Upload PDFs, sermon audio and pictures. Copy a file\'s link to put it in a post or page.' );
	$args = clc_manage_list_args();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only list.
	$kind  = isset( $_GET['kind'] ) ? sanitize_key( (string) wp_unslash( $_GET['kind'] ) ) : '';
	$mimes = array(
		''      => array( 'application/pdf', 'audio', 'image' ),
		'pdf'   => array( 'application/pdf' ),
		'audio' => array( 'audio' ),
		'image' => array( 'image' ),
	);
	$kind  = isset( $mimes[ $kind ] ) ? $kind : '';
	$max   = size_format( wp_max_upload_size() );

	echo '<div class="wrap narrow clc-m-body">' . $notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped.
	echo '<section class="clc-m-panel"><h2>Upload a file</h2><form method="post" enctype="multipart/form-data" action="' . esc_url( clc_manage_url( 'files' ) ) . '">';
	wp_nonce_field( 'clc_manage_upload', 'clc_m_nonce' );
	echo '<input type="hidden" name="clc_m_action" value="upload">';
	echo '<p class="clc-m-field"><label for="clc-m-file">File</label><input type="file" id="clc-m-file" name="clc_m_file" accept=".pdf,.mp3,.m4a,.jpg,.jpeg,.png,.gif,.webp" required><span class="clc-m-help">PDF, MP3 or M4A audio, or a picture (JPG, PNG, GIF, WebP), up to ' . esc_html( $max ) . '.</span></p>';
	echo '<p class="clc-m-field"><label for="clc-m-file-title">Name for it <span class="clc-m-dim">(optional)</span></label><input type="text" id="clc-m-file-title" name="clc_m_file_title" placeholder="For example: Sermon text, 1st Sunday in Advent"></p>';
	echo '<p class="clc-m-actions"><button class="button" type="submit">Upload</button></p></form></section>';

	$query = new WP_Query(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => $mimes[ $kind ],
			'posts_per_page' => 30,
			'paged'          => $args['pg'],
			's'              => $args['q'],
			'orderby'        => 'date',
			'order'          => 'DESC',
			'author'         => current_user_can( 'edit_others_posts' ) ? '' : get_current_user_id(),
		)
	);
	echo '<section class="clc-m-panel"><h2>Files</h2>';
	clc_manage_filter_form(
		clc_manage_url( 'files' ),
		$args['q'],
		array(
			'kind' => array(
				'Kind',
				array(
					''      => 'All',
					'pdf'   => 'PDFs',
					'audio' => 'Audio',
					'image' => 'Pictures',
				),
				$kind,
			),
		)
	);
	if ( $query->posts ) {
		echo '<ol class="clc-m-list">';
		foreach ( $query->posts as $f ) {
			$url   = (string) wp_get_attachment_url( $f->ID );
			$k     = clc_manage_file_kind( $url );
			$kinds = array(
				'pdf'   => 'PDF',
				'audio' => 'Audio',
				'image' => 'Picture',
			);
			echo '<li class="clc-m-item clc-m-file"><div class="clc-m-file-main"><a class="clc-m-item-title" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $f ) ) . '</a>';
			echo '<span class="clc-m-item-meta">' . esc_html( ( $kinds[ $k ] ?? 'File' ) . ' · ' . get_the_date( 'M j, Y', $f ) ) . '</span>';
			echo '<input class="clc-m-link-box" type="text" readonly value="' . esc_attr( $url ) . '" aria-label="Link to ' . esc_attr( get_the_title( $f ) ) . '"></div>';
			echo '<button class="button ghost clc-m-small" type="button" data-clc-copy="' . esc_attr( $url ) . '">Copy link</button></li>';
		}
		echo '</ol>';
		clc_manage_pager(
			$args['pg'],
			(int) $query->max_num_pages,
			add_query_arg(
				array(
					'q'    => $args['q'],
					'kind' => $kind,
				),
				clc_manage_url( 'files' )
			)
		);
	} else {
		echo '<p class="clc-m-dim">No files found.</p>';
	}
	echo '</section></div>';
}
