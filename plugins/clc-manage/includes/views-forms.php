<?php
/**
 * The forms: a devotion, a post, a page.
 *
 * @package CLC_Manage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The text editor: the usual buttons (headings, bold, italic, lists, quote, alignment, links), no media button.
 *
 * @param string $content HTML.
 * @param int    $rows    Height in rows.
 */
function clc_manage_editor( $content, $rows = 18 ) {
	wp_editor(
		$content,
		'clc_m_body',
		array(
			'textarea_name' => 'clc_m_body',
			'media_buttons' => false,
			'textarea_rows' => $rows,
			'teeny'         => false,
			'quicktags'     => array( 'buttons' => 'strong,em,link,ul,ol,li,block,close' ),
			'tinymce'       => array(
				'toolbar1'      => 'formatselect,bold,italic,underline,bullist,numlist,blockquote,alignleft,aligncenter,alignright,alignjustify,link,unlink,undo,redo',
				'toolbar2'      => '',
				'block_formats' => 'Paragraph=p;Heading=h2;Subheading=h3;Small heading=h4',
			),
		)
	);
}

/**
 * People a post can be credited to: everyone who has written a post here, and the person signed in.
 *
 * @return WP_User[]
 */
function clc_manage_authors() {
	global $wpdb;
	$ids   = $wpdb->get_col( "SELECT DISTINCT post_author FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','future','draft','pending')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- small read for a form.
	$ids[] = get_current_user_id();
	return get_users(
		array(
			'include' => array_unique( array_map( 'intval', $ids ) ),
			'orderby' => 'display_name',
		)
	);
}

/**
 * For a devotion's date list: the church-year day for each of the next 400 days, and the days by week.
 * Uses the clc theme's church-year helpers; empty when the theme is not active.
 *
 * @return array{map:array<string,int>,weeks:array<string,array<int,string>>}
 */
function clc_manage_church_year() {
	$out = array(
		'map'   => array(),
		'weeks' => array(),
	);
	if ( ! function_exists( 'clc_cy_weeks' ) || ! function_exists( 'clc_cy_dated_term' ) || ! function_exists( 'clc_cy_week_slug' ) || ! function_exists( 'clc_cy_weekdays' ) ) {
		return $out;
	}
	$slugs = array();
	foreach ( clc_cy_weeks() as $week ) {
		foreach ( $week['days'] as $day ) {
			$slugs[ $day['slug'] ]                      = (int) $day['id'];
			$out['weeks'][ $week['name'] ][ $day['id'] ] = $day['label'];
		}
	}
	$tz    = wp_timezone();
	$names = clc_cy_weekdays();
	$start = new DateTimeImmutable( 'today', $tz );
	for ( $i = -30; $i < 400; $i++ ) {
		$d     = $start->modify( ( $i >= 0 ? '+' : '' ) . $i . ' days' );
		$dated = clc_cy_dated_term( $d );
		if ( $dated ) {
			$out['map'][ $d->format( 'Y-m-d' ) ] = (int) $dated->term_id;
			continue;
		}
		$slug = clc_cy_week_slug( $d ) . '-' . $names[ (int) $d->format( 'w' ) ];
		if ( isset( $slugs[ $slug ] ) ) {
			$out['map'][ $d->format( 'Y-m-d' ) ] = $slugs[ $slug ];
		}
	}
	return $out;
}

/**
 * One row of the files list in a post form.
 *
 * @param int|string $i    Row number, or '__N__' for the template.
 * @param array      $link label, url, embed.
 */
function clc_manage_link_row( $i, $link ) {
	$n = esc_attr( (string) $i );
	echo '<div class="clc-m-linkrow" data-row="' . $n . '">';
	echo '<p class="clc-m-field"><label for="clc-m-ll-' . $n . '">Label</label><input type="text" id="clc-m-ll-' . $n . '" name="clc_m_links[' . $n . '][label]" value="' . esc_attr( $link['label'] ?? '' ) . '" placeholder="For example: Sermon Audio"></p>';
	$upload = current_user_can( 'upload_files' );
	if ( $upload ) {
		echo '<p class="clc-m-field"><label for="clc-m-lf-' . $n . '">Upload a file</label><input type="file" id="clc-m-lf-' . $n . '" name="clc_m_linkfile_' . $n . '" accept=".pdf,.mp3,.m4a,.jpg,.jpeg,.png,.gif,.webp"></p>';
	}
	echo '<p class="clc-m-field"><label for="clc-m-lu-' . $n . '">' . ( $upload ? 'or its address' : 'Its address' ) . '</label><input type="url" id="clc-m-lu-' . $n . '" name="clc_m_links[' . $n . '][url]" value="' . esc_attr( $link['url'] ?? '' ) . '" placeholder="https://"></p>';
	echo '<p class="clc-m-check"><label><input type="checkbox" name="clc_m_links[' . $n . '][embed]" value="1"' . checked( ! empty( $link['embed'] ), true, false ) . '> Also show this PDF on the page, so people can read it without opening it</label></p>';
	echo '</div>';
}

/**
 * The devotion or post form.
 *
 * @param bool         $devotion A devotion.
 * @param WP_Post|null $post     The post, or null for a new one.
 * @param string       $notices  Notices HTML.
 * @param array        $keep     What was typed, after a mistake.
 */
function clc_manage_view_entry_form( $devotion, $post, $notices, $keep ) {
	$tab   = $devotion ? 'devotions' : 'posts';
	$tz    = wp_timezone();
	$parts = $post ? clc_manage_parse_content( $post->post_content ) : clc_manage_parse_content( '' );
	$v     = static function ( $key, $fallback ) use ( $keep ) {
		return array_key_exists( $key, $keep ) ? $keep[ $key ] : $fallback;
	};

	// Starting values: the post's, or a new one's, then anything typed before a mistake.
	if ( $post ) {
		$date = get_post_datetime( $post, 'date', 'local' );
	} else {
		$date = $devotion ? new DateTimeImmutable( 'tomorrow', $tz ) : new DateTimeImmutable( 'now', $tz );
	}
	$cy       = $devotion ? clc_manage_church_year() : array(
		'map'   => array(),
		'weeks' => array(),
	);
	$day_now  = 0;
	if ( $post ) {
		$terms   = get_the_terms( $post, 'church_year' );
		$day_now = ( $terms && ! is_wp_error( $terms ) ) ? (int) $terms[0]->term_id : 0;
	} elseif ( $devotion ) {
		$day_now = (int) ( $cy['map'][ $date->format( 'Y-m-d' ) ] ?? 0 );
	}
	$cats     = $post ? wp_get_post_categories( $post->ID ) : array();
	$sections = clc_manage_sections();
	$section  = 0;
	foreach ( $cats as $c ) {
		if ( isset( $sections[ (int) $c ] ) ) {
			$section = (int) $c;
			break;
		}
	}
	$f = array(
		'title'    => $v( 'title', $post ? $post->post_title : '' ),
		'date'     => $v( 'date', $date->format( 'Y-m-d' ) ),
		'time'     => $v( 'time', $date->format( 'H:i' ) ),
		'day'      => (int) $v( 'day', $day_now ),
		'verse'    => $v( 'verse', $parts['verse']['text'] ),
		'ref'      => $v( 'ref', $parts['verse']['ref'] ),
		'pic_url'  => $v( 'pic_url', $parts['picture']['url'] ),
		'pic_alt'  => $v( 'pic_alt', $parts['picture']['alt'] ),
		'body'     => $v( 'body', $parts['body'] ),
		'links'    => array_values( (array) $v( 'links', $parts['links'] ) ),
		'author'   => (int) $v( 'author', $post ? (int) $post->post_author : get_current_user_id() ),
		'section'  => (int) $v( 'section', $section ),
		'cl_year'  => $v( 'cl_year', $post ? (string) get_post_meta( $post->ID, 'clc_cl_year', true ) : '' ),
		'cl_month' => (int) $v( 'cl_month', $post ? (int) get_post_meta( $post->ID, 'clc_cl_month', true ) : 0 ),
	);

	$status      = $post ? $post->post_status : 'new';
	$on_site     = in_array( $status, array( 'publish', 'future', 'private' ), true );
	$can_publish = current_user_can( 'publish_posts' );
	$noun        = $devotion ? 'devotion' : 'post';
	$heading     = $post ? ( '' !== $post->post_title ? $post->post_title : '(no title)' ) : 'New ' . $noun;
	$pill        = $post ? clc_manage_status_label( $status ) : '';
	$lede        = $devotion
		? 'It goes in Daily Devotions with the day of the church year you choose, and appears at 12:01 a.m. on its date.'
		: 'Choose its section, then write it. Add sermon audio, PDFs or other files under Files.';
	clc_manage_head( $heading, $post ? '' : $lede, clc_manage_url( $tab ), $devotion ? 'Devotions' : 'Posts', $pill );

	echo '<div class="wrap narrow clc-m-body">' . $notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped.
	if ( $post && in_array( $status, array( 'publish', 'private' ), true ) ) {
		echo '<p class="clc-m-actions"><a class="button ghost clc-m-small" href="' . esc_url( get_permalink( $post ) ) . '">View it on the site</a></p>';
	} elseif ( $post ) {
		echo '<p class="clc-m-actions"><a class="button ghost clc-m-small" href="' . esc_url( get_preview_post_link( $post ) ) . '" target="_blank" rel="noopener">Preview</a></p>';
	}

	echo '<form class="clc-m-form" method="post" enctype="multipart/form-data" action="' . esc_url( clc_manage_url( $tab, $post ? $post->ID : 'new' ) ) . '">';
	wp_nonce_field( $devotion ? 'clc_manage_save_devotion' : 'clc_manage_save_post', 'clc_m_nonce' );
	echo '<input type="hidden" name="clc_m_action" value="' . ( $devotion ? 'save_devotion' : 'save_post' ) . '">';
	echo '<input type="hidden" name="clc_m_id" value="' . (int) ( $post ? $post->ID : 0 ) . '">';

	// About it.
	echo '<section class="clc-m-panel"><h2>About it</h2>';
	if ( ! $devotion ) {
		echo '<p class="clc-m-field"><label for="clc-m-section">Section</label><select id="clc-m-section" name="clc_m_section" required><option value="">Choose a section</option>';
		foreach ( $sections as $id => $name ) {
			echo '<option value="' . (int) $id . '"' . selected( $f['section'], $id, false ) . '>' . esc_html( $name ) . '</option>';
		}
		echo '</select></p>';
	}
	echo '<p class="clc-m-field"><label for="clc-m-title">Title</label><input type="text" id="clc-m-title" name="clc_m_title" value="' . esc_attr( $f['title'] ) . '" required' . ( $devotion ? ' placeholder="For example: Second Sunday in Advent - Monday"' : '' ) . '></p>';
	echo '<div class="clc-m-two">';
	echo '<p class="clc-m-field"><label for="clc-m-date">' . ( $devotion ? 'Date it is for' : 'Date' ) . '</label><input type="date" id="clc-m-date" name="clc_m_date" value="' . esc_attr( $f['date'] ) . '" required></p>';
	if ( ! $devotion ) {
		echo '<p class="clc-m-field"><label for="clc-m-time">Time</label><input type="time" id="clc-m-time" name="clc_m_time" value="' . esc_attr( $f['time'] ) . '"></p>';
	}
	echo '</div>';
	if ( $devotion && $cy['weeks'] ) {
		echo '<p class="clc-m-field"><label for="clc-m-day">Day of the church year</label><select id="clc-m-day" name="clc_m_day" data-clc-daymap="' . esc_attr( (string) wp_json_encode( $cy['map'] ) ) . '"><option value="0">None</option>';
		foreach ( $cy['weeks'] as $week => $days ) {
			echo '<optgroup label="' . esc_attr( html_entity_decode( $week, ENT_QUOTES, 'UTF-8' ) ) . '">';
			foreach ( $days as $id => $label ) {
				echo '<option value="' . (int) $id . '"' . selected( $f['day'], (int) $id, false ) . '>' . esc_html( html_entity_decode( $label, ENT_QUOTES, 'UTF-8' ) ) . '</option>';
			}
			echo '</optgroup>';
		}
		echo '</select><span class="clc-m-help">Filled in from the date. Change it if this devotion is for another day.</span></p>';
	}
	if ( ! $devotion ) {
		echo '<div class="clc-m-cl" data-clc-cl="' . (int) CLC_MANAGE_CL_CAT . '"><div class="clc-m-two">';
		echo '<p class="clc-m-field"><label for="clc-m-cl-year">Issue year</label><input type="number" id="clc-m-cl-year" name="clc_m_cl_year" min="1950" max="2100" value="' . esc_attr( (string) $f['cl_year'] ) . '" placeholder="2026"></p>';
		echo '<p class="clc-m-field"><label for="clc-m-cl-month">Issue (first month)</label><select id="clc-m-cl-month" name="clc_m_cl_month"><option value="0">Not known</option>';
		for ( $m = 1; $m <= 12; $m++ ) {
			echo '<option value="' . (int) $m . '"' . selected( $f['cl_month'], $m, false ) . '>' . esc_html( gmdate( 'F', gmmktime( 0, 0, 0, $m, 1, 2000 ) ) ) . '</option>';
		}
		echo '</select></p></div><p class="clc-m-help">For The Concordia Lutheran: the issue this article is from, so it is listed under that year in the library.</p></div>';
	}
	if ( current_user_can( 'edit_others_posts' ) ) {
		echo '<p class="clc-m-field"><label for="clc-m-author">Written by</label><select id="clc-m-author" name="clc_m_author">';
		foreach ( clc_manage_authors() as $u ) {
			echo '<option value="' . (int) $u->ID . '"' . selected( $f['author'], (int) $u->ID, false ) . '>' . esc_html( $u->display_name ) . '</option>';
		}
		echo '</select></p>';
	}
	echo '</section>';

	// Picture.
	echo '<section class="clc-m-panel"><h2>Picture at the top <span class="clc-m-dim">(optional)</span></h2>';
	if ( '' !== $f['pic_url'] ) {
		echo '<p class="clc-m-pic"><img src="' . esc_url( $f['pic_url'] ) . '" alt="" loading="lazy" referrerpolicy="no-referrer"></p>';
		echo '<p class="clc-m-check"><label><input type="checkbox" name="clc_m_pic_remove" value="1"> Take this picture off</label></p>';
	}
	$upload = current_user_can( 'upload_files' );
	if ( $upload ) {
		echo '<p class="clc-m-field"><label for="clc-m-pic-file">' . ( '' !== $f['pic_url'] ? 'Upload a different picture' : 'Upload a picture' ) . '</label><input type="file" id="clc-m-pic-file" name="clc_m_pic_file" accept=".jpg,.jpeg,.png,.gif,.webp"></p>';
	}
	echo '<p class="clc-m-field"><label for="clc-m-pic-url">' . ( $upload ? 'or its address' : 'Its address' ) . '</label><input type="url" id="clc-m-pic-url" name="clc_m_pic_url" value="' . esc_attr( $f['pic_url'] ) . '" placeholder="https://"><span class="clc-m-help">Uploading is safer: a picture kept on another website can disappear or change.</span></p>';
	echo '<p class="clc-m-field"><label for="clc-m-pic-alt">What the picture shows</label><input type="text" id="clc-m-pic-alt" name="clc_m_pic_alt" value="' . esc_attr( $f['pic_alt'] ) . '" placeholder="For example: The wise men following the star"><span class="clc-m-help">Read aloud to people who cannot see it.</span></p>';
	echo '</section>';

	// Verse and text.
	echo '<section class="clc-m-panel"><h2>' . ( $devotion ? 'Opening verse' : 'Opening verse <span class="clc-m-dim">(optional)</span>' ) . '</h2>';
	echo '<p class="clc-m-field"><label for="clc-m-verse">Verse</label><textarea id="clc-m-verse" name="clc_m_verse" rows="3">' . esc_textarea( $f['verse'] ) . '</textarea><span class="clc-m-help">Shown centred, in bold italics, at the top.</span></p>';
	echo '<p class="clc-m-field"><label for="clc-m-ref">Reference</label><input type="text" id="clc-m-ref" name="clc_m_ref" value="' . esc_attr( $f['ref'] ) . '" placeholder="For example: Romans 5:1-2"></p>';
	echo '</section>';

	echo '<section class="clc-m-panel"><h2>Text</h2>';
	clc_manage_editor( $f['body'] );
	echo '</section>';

	// Files.
	echo '<section class="clc-m-panel"><h2>Files <span class="clc-m-dim">(optional)</span></h2><p class="clc-m-dim">Sermon audio, the sermon text, a study guide, a newsletter: each is listed as a link at the top, in this order.</p><div class="clc-m-linkrows">';
	$rows   = $f['links'];
	$rows[] = array(
		'label' => '',
		'url'   => '',
		'embed' => false,
	);
	foreach ( $rows as $i => $link ) {
		clc_manage_link_row( $i, $link );
	}
	echo '</div><template class="clc-m-linkrow-template">';
	clc_manage_link_row(
		'__N__',
		array(
			'label' => '',
			'url'   => '',
			'embed' => false,
		)
	);
	echo '</template><p><button class="button ghost clc-m-small" type="button" data-clc-addrow>Add another file</button></p></section>';

	// Buttons.
	echo '<div class="clc-m-panel clc-m-save"><div class="clc-m-actions">';
	if ( $on_site ) {
		if ( $can_publish ) {
			echo '<button class="button" type="submit" name="clc_m_button" value="publish">Save changes</button>';
			echo '<button class="button ghost clc-m-btn-danger" type="submit" name="clc_m_button" value="unpublish" data-clc-confirm="Take this ' . esc_attr( $noun ) . ' off the site? It is kept as a draft and can be published again.">Take it off the site</button>';
		} else {
			echo '<button class="button" type="submit" name="clc_m_button" value="publish">Save changes</button>';
		}
	} else {
		if ( $can_publish ) {
			echo '<button class="button" type="submit" name="clc_m_button" value="publish" data-clc-publish data-now="Publish now" data-later="Schedule for its date">Publish</button>';
		} else {
			echo '<button class="button" type="submit" name="clc_m_button" value="review">Ask to publish</button>';
		}
		echo '<button class="button ghost" type="submit" name="clc_m_button" value="draft">Save as draft</button>';
	}
	echo '</div>';
	if ( ! $can_publish ) {
		echo '<p class="clc-m-dim">Someone who can publish will look it over and put it on the site.</p>';
	}
	echo '</div></form></div>';
}

/**
 * The page form: title and text.
 *
 * @param WP_Post $page    Page.
 * @param string  $notices Notices HTML.
 * @param array   $keep    What was typed, after a mistake.
 */
function clc_manage_view_page_form( $page, $notices, $keep ) {
	if ( ! clc_manage_page_editable( $page ) ) {
		clc_manage_head( get_the_title( $page ), '', clc_manage_url( 'pages' ), 'Pages' );
		echo '<div class="wrap narrow clc-m-body"><p>This page cannot be changed here.</p></div>';
		return;
	}
	$title = array_key_exists( 'title', $keep ) ? $keep['title'] : $page->post_title;
	$body  = array_key_exists( 'body', $keep ) ? $keep['body'] : $page->post_content;
	clc_manage_head( '' !== $page->post_title ? $page->post_title : '(no title)', '', clc_manage_url( 'pages' ), 'Pages', 'private' === $page->post_status ? 'Private' : '' );
	echo '<div class="wrap narrow clc-m-body">' . $notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped.
	echo '<p class="clc-m-actions"><a class="button ghost clc-m-small" href="' . esc_url( get_permalink( $page ) ) . '">View it on the site</a> <a class="button ghost clc-m-small" href="' . esc_url( clc_manage_url( 'files' ) ) . '" target="_blank" rel="noopener">Upload a file (opens a new tab)</a></p>';
	echo '<form class="clc-m-form" method="post" action="' . esc_url( clc_manage_url( 'pages', $page->ID ) ) . '">';
	wp_nonce_field( 'clc_manage_save_page', 'clc_m_nonce' );
	echo '<input type="hidden" name="clc_m_action" value="save_page"><input type="hidden" name="clc_m_id" value="' . (int) $page->ID . '">';
	echo '<section class="clc-m-panel"><p class="clc-m-field"><label for="clc-m-title">Title</label><input type="text" id="clc-m-title" name="clc_m_title" value="' . esc_attr( $title ) . '" required></p>';
	echo '<p class="clc-m-help">To add a document: upload it under Files, copy its link, then select some words here and press the link button.</p>';
	clc_manage_editor( $body, 24 );
	echo '</section><div class="clc-m-panel clc-m-save"><div class="clc-m-actions"><button class="button" type="submit">Save changes</button></div><p class="clc-m-dim">Every earlier version is kept, so a change can be undone by an administrator.</p></div></form></div>';
}
