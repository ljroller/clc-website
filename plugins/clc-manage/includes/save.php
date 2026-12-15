<?php
/**
 * Carrying out the Manage area's forms. Every form is a POST with its own nonce; powers are checked here and again by
 * WordPress (edit_post, publish_posts). After a change the browser is sent on (post/redirect/get); after a mistake the
 * form comes back with what was typed and the reason.
 *
 * @package CLC_Manage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @return string[] The forms, by action. */
function clc_manage_actions() {
	return array(
		'devotions' => 'save_devotion',
		'posts'     => 'save_post',
		'pages'     => 'save_page',
		'files'     => 'upload',
	);
}

/**
 * Carry out a form on this tab, then redirect.
 *
 * @param string $tab The tab the form was sent from.
 */
function clc_manage_post( $tab ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified below before anything changes.
	$post   = wp_unslash( $_POST );
	$action = sanitize_key( (string) ( $post['clc_m_action'] ?? '' ) );
	// phpcs:enable
	$actions = clc_manage_actions();
	$uid     = get_current_user_id();
	$back    = clc_manage_url( $tab, clc_manage_current_item() );

	if ( ! isset( $actions[ $tab ] ) || $actions[ $tab ] !== $action ) {
		$next = new WP_Error( 'clc_m_unknown', 'That form is not available here.' );
	} elseif ( ! wp_verify_nonce( sanitize_key( (string) ( $post['clc_m_nonce'] ?? '' ) ), 'clc_manage_' . $action ) ) {
		$next = new WP_Error( 'clc_m_nonce', 'The form had expired. Please press the button again.' );
	} elseif ( 'save_devotion' === $action ) {
		$next = clc_manage_save_entry( $post, true );
	} elseif ( 'save_post' === $action ) {
		$next = clc_manage_save_entry( $post, false );
	} elseif ( 'save_page' === $action ) {
		$next = clc_manage_save_page( $post );
	} else {
		$next = clc_manage_save_upload( $post );
	}

	if ( is_wp_error( $next ) ) {
		$keep = $next->get_error_data();
		set_transient( 'clc_m_err_' . $uid, $next->get_error_message(), 300 );
		set_transient( 'clc_m_keep_' . $uid, is_array( $keep ) ? $keep : clc_manage_keep_fields( $post ), 300 );
		$next = $back;
	}
	wp_safe_redirect( $next );
	exit;
}

/**
 * What was typed, to fill the form again after a mistake.
 *
 * @param array $post Unslashed form fields.
 * @return array
 */
function clc_manage_keep_fields( $post ) {
	$keep = array();
	foreach ( array( 'title', 'date', 'time', 'day', 'verse', 'ref', 'author', 'section', 'cl_year', 'cl_month', 'pic_url', 'pic_alt', 'file_title' ) as $key ) {
		if ( isset( $post[ 'clc_m_' . $key ] ) ) {
			$keep[ $key ] = sanitize_textarea_field( (string) $post[ 'clc_m_' . $key ] );
		}
	}
	if ( isset( $post['clc_m_body'] ) ) {
		$keep['body'] = clc_manage_clean_body( $post['clc_m_body'] );
	}
	$keep['links'] = clc_manage_links_from_form( $post );
	return $keep;
}

/**
 * The file rows as typed (no uploads yet).
 *
 * @param array $post Unslashed form fields.
 * @return array<int,array{label:string,url:string,embed:bool}>
 */
function clc_manage_links_from_form( $post ) {
	$rows = isset( $post['clc_m_links'] ) && is_array( $post['clc_m_links'] ) ? $post['clc_m_links'] : array();
	$out  = array();
	foreach ( $rows as $i => $row ) {
		if ( ! is_array( $row ) || count( $out ) >= 20 ) {
			continue;
		}
		$out[ (int) $i ] = array(
			'label' => sanitize_text_field( (string) ( $row['label'] ?? '' ) ),
			'url'   => trim( esc_url_raw( (string) ( $row['url'] ?? '' ), array( 'http', 'https' ) ) ),
			'embed' => ! empty( $row['embed'] ),
		);
	}
	return $out;
}

/** Load WordPress's upload helpers (they live in wp-admin/includes). */
function clc_manage_load_upload_helpers() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
}

/**
 * Upload one file from a form field into the media library.
 *
 * @param string   $field  File field name.
 * @param string   $title  Title for the file ('' = from its name).
 * @param string[] $kinds  Allowed kinds (pdf, audio, image).
 * @return int|WP_Error|null Attachment id, an error, or null when no file was chosen.
 */
function clc_manage_upload_field( $field, $title, $kinds ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checked the nonce.
	if ( empty( $_FILES[ $field ] ) || ! isset( $_FILES[ $field ]['error'] ) || UPLOAD_ERR_NO_FILE === (int) $_FILES[ $field ]['error'] ) {
		return null;
	}
	if ( ! current_user_can( 'upload_files' ) ) {
		return new WP_Error( 'clc_m_upload', 'Your account cannot upload files.' );
	}
	$name = sanitize_file_name( (string) ( $_FILES[ $field ]['name'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! in_array( clc_manage_file_kind( $name ), $kinds, true ) ) {
		return new WP_Error( 'clc_m_upload', sprintf( '"%s" is not a kind of file this box takes.', $name ) );
	}
	clc_manage_load_upload_helpers();
	$data = array();
	if ( '' !== $title ) {
		$data['post_title'] = $title;
	}
	$id = media_handle_upload(
		$field,
		0,
		$data,
		array(
			'test_form' => false,
			'mimes'     => clc_manage_upload_mimes(),
		)
	);
	if ( is_wp_error( $id ) ) {
		return new WP_Error( 'clc_m_upload', sprintf( '"%s" could not be uploaded: %s', $name, $id->get_error_message() ) );
	}
	return (int) $id;
}

/**
 * Save a devotion or a post from its form.
 *
 * @param array $post     Unslashed form fields.
 * @param bool  $devotion A devotion (Daily Devotions, church-year day, 00:01 on its date).
 * @return string|WP_Error The address to go to next.
 */
function clc_manage_save_entry( $post, $devotion ) {
	$tab  = $devotion ? 'devotions' : 'posts';
	$keep = clc_manage_keep_fields( $post );
	$fail = static function ( $message ) use ( &$keep ) {
		return new WP_Error( 'clc_m_save', $message, $keep );
	};

	$id       = absint( $post['clc_m_id'] ?? 0 );
	$existing = $id ? get_post( $id ) : null;
	if ( $id && ( ! $existing || 'post' !== $existing->post_type || ! current_user_can( 'edit_post', $id ) ) ) {
		return $fail( 'You cannot change that post.' );
	}
	if ( ! $id && ! current_user_can( 'edit_posts' ) ) {
		return $fail( 'Your account cannot write posts.' );
	}

	$title = sanitize_text_field( (string) ( $post['clc_m_title'] ?? '' ) );
	$body  = clc_manage_clean_body( $post['clc_m_body'] ?? '' );
	if ( '' === $title ) {
		return $fail( 'Please give it a title.' );
	}

	// Date and time.
	$tz   = wp_timezone();
	$date = sanitize_text_field( (string) ( $post['clc_m_date'] ?? '' ) );
	$time = $devotion ? '00:01' : sanitize_text_field( (string) ( $post['clc_m_time'] ?? '' ) );
	if ( '' === $time ) {
		$time = '00:00';
	}
	$dt = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, $tz );
	if ( ! $dt ) {
		return $fail( $devotion ? 'Please choose the date the devotion is for.' : 'Please choose the date for the post.' );
	}

	// Section and its fields.
	$cats     = array( CLC_MANAGE_DEVOTIONS_CAT );
	$cl_year  = 0;
	$cl_month = 0;
	$day      = 0;
	if ( $devotion ) {
		$day = absint( $post['clc_m_day'] ?? 0 );
		if ( $day ) {
			$term = get_term( $day, 'church_year' );
			if ( ! $term instanceof WP_Term || ! $term->parent ) {
				return $fail( 'Please choose a day of the church year from the list.' );
			}
		}
	} else {
		$section = absint( $post['clc_m_section'] ?? 0 );
		if ( ! in_array( $section, array_keys( clc_manage_sections() ), true ) ) {
			return $fail( 'Please choose the section it goes in.' );
		}
		$cats = array( $section );
		if ( CLC_MANAGE_CL_CAT === $section ) {
			$cl_year  = absint( $post['clc_m_cl_year'] ?? 0 );
			$cl_month = absint( $post['clc_m_cl_month'] ?? 0 );
			if ( $cl_year && ( $cl_year < 1950 || $cl_year > 2100 ) ) {
				return $fail( 'Please give the issue year as four figures, for example 2026.' );
			}
			if ( $cl_month > 12 ) {
				$cl_month = 0;
			}
		}
	}

	// Author.
	$who = absint( $post['clc_m_author'] ?? 0 );
	if ( ! $who ) {
		$who = $existing ? (int) $existing->post_author : get_current_user_id();
	}
	$was = $existing ? (int) $existing->post_author : get_current_user_id();
	if ( $who !== $was && ! current_user_can( 'edit_others_posts' ) ) {
		$who = $was;
	}
	if ( ! get_userdata( $who ) ) {
		$who = get_current_user_id();
	}

	// Picture.
	$pic_url = trim( (string) ( $post['clc_m_pic_url'] ?? '' ) );
	$pic_alt = sanitize_text_field( (string) ( $post['clc_m_pic_alt'] ?? '' ) );
	if ( ! empty( $post['clc_m_pic_remove'] ) ) {
		$pic_url = '';
	}
	if ( '' !== $pic_url && ! clc_manage_is_web_address( $pic_url ) ) {
		return $fail( 'The picture address must start with https:// (or http://).' );
	}
	$uploaded = array();
	$pic      = clc_manage_upload_field( 'clc_m_pic_file', $title, array( 'image' ) );
	if ( is_wp_error( $pic ) ) {
		return $fail( $pic->get_error_message() );
	}
	if ( $pic ) {
		$uploaded[]       = $pic;
		$src              = wp_get_attachment_image_url( $pic, 'large' );
		$pic_url          = $src ? $src : (string) wp_get_attachment_url( $pic );
		$keep['pic_url']  = $pic_url;
		if ( '' !== $pic_alt ) {
			update_post_meta( $pic, '_wp_attachment_image_alt', $pic_alt );
		}
	}

	// Audio and PDF links.
	$links = clc_manage_links_from_form( $post );
	foreach ( $links as $i => $link ) {
		$file = clc_manage_upload_field( 'clc_m_linkfile_' . $i, $link['label'], array( 'pdf', 'audio', 'image' ) );
		if ( is_wp_error( $file ) ) {
			$keep['links'] = $links;
			return $fail( $file->get_error_message() );
		}
		if ( $file ) {
			$uploaded[]          = $file;
			$links[ $i ]['url'] = (string) wp_get_attachment_url( $file );
		}
		if ( '' !== $links[ $i ]['url'] && ! clc_manage_is_web_address( $links[ $i ]['url'] ) ) {
			$keep['links'] = $links;
			return $fail( 'Each file link must be an address starting with https:// (or http://).' );
		}
	}
	$keep['links'] = $links;

	$has_links = false;
	foreach ( $links as $link ) {
		if ( '' !== $link['url'] ) {
			$has_links = true;
		}
	}
	if ( '' === trim( wp_strip_all_tags( $body ) ) && ! $has_links && '' === $pic_url ) {
		return $fail( 'Please write its text, or add a file.' );
	}

	$verse   = sanitize_textarea_field( (string) ( $post['clc_m_verse'] ?? '' ) );
	$ref     = sanitize_text_field( (string) ( $post['clc_m_ref'] ?? '' ) );
	$content = clc_manage_build_content(
		array(
			'picture' => array(
				'url' => $pic_url,
				'alt' => $pic_alt,
			),
			'verse'   => array(
				'text' => $verse,
				'ref'  => $ref,
			),
			'links'   => array_values( $links ),
			'body'    => $body,
		)
	);

	// Status.
	$button = sanitize_key( (string) ( $post['clc_m_button'] ?? 'draft' ) );
	$status = clc_manage_status_for( $button, current_user_can( 'publish_posts' ), $dt->getTimestamp(), time() );
	if ( '' === $status ) {
		$status = $existing ? $existing->post_status : 'draft';
	}
	if ( $existing && in_array( $existing->post_status, array( 'publish', 'future' ), true ) && ! current_user_can( 'publish_posts' ) ) {
		$status = $existing->post_status;
	}

	$postarr = array(
		'post_type'     => 'post',
		'post_title'    => $title,
		'post_content'  => $content,
		'post_status'   => $status,
		'post_author'   => $who,
		'post_category' => $cats,
		'post_date'     => $dt->format( 'Y-m-d H:i:s' ),
		'post_date_gmt' => get_gmt_from_date( $dt->format( 'Y-m-d H:i:s' ) ),
		'edit_date'     => true,
	);
	if ( $devotion && get_term( CLC_MANAGE_DEVOTIONS_TAG, 'post_tag' ) instanceof WP_Term ) {
		$postarr['tags_input'] = array_unique( array_merge( $existing ? wp_get_post_tags( $id, array( 'fields' => 'ids' ) ) : array(), array( CLC_MANAGE_DEVOTIONS_TAG ) ) );
	}
	if ( $existing ) {
		$postarr['ID'] = $id;
		$saved         = wp_update_post( wp_slash( $postarr ), true );
	} else {
		$saved = wp_insert_post( wp_slash( $postarr ), true );
	}
	if ( is_wp_error( $saved ) ) {
		return $fail( $saved->get_error_message() );
	}
	$saved = (int) $saved;

	if ( $devotion ) {
		wp_set_object_terms( $saved, $day ? array( $day ) : array(), 'church_year' );
	} elseif ( CLC_MANAGE_CL_CAT === $cats[0] ) {
		if ( $cl_year ) {
			update_post_meta( $saved, 'clc_cl_year', $cl_year );
			update_post_meta( $saved, 'clc_cl_year_source', 'manage' );
		}
		if ( $cl_month ) {
			update_post_meta( $saved, 'clc_cl_month', $cl_month );
		} else {
			delete_post_meta( $saved, 'clc_cl_month' );
		}
		if ( ! get_post_meta( $saved, 'clc_cl_kind', true ) ) {
			update_post_meta( $saved, 'clc_cl_kind', 'article' );
		}
	}
	foreach ( $uploaded as $att ) {
		wp_update_post(
			array(
				'ID'          => $att,
				'post_parent' => $saved,
			)
		);
	}

	$done = get_post_status( $saved );
	return clc_manage_url( $tab, $saved, array( 'done' => $done ) );
}

/**
 * Save a page's title and text. Its address, status and place stay as they are.
 *
 * @param array $post Unslashed form fields.
 * @return string|WP_Error
 */
function clc_manage_save_page( $post ) {
	$keep = clc_manage_keep_fields( $post );
	$id   = absint( $post['clc_m_id'] ?? 0 );
	$page = $id ? get_post( $id ) : null;
	if ( ! $page || 'page' !== $page->post_type || ! current_user_can( 'edit_post', $id ) || ! clc_manage_page_editable( $page ) ) {
		return new WP_Error( 'clc_m_save', 'You cannot change that page.', $keep );
	}
	$title = sanitize_text_field( (string) ( $post['clc_m_title'] ?? '' ) );
	if ( '' === $title ) {
		return new WP_Error( 'clc_m_save', 'Please give the page a title.', $keep );
	}
	$saved = wp_update_post(
		wp_slash(
			array(
				'ID'           => $id,
				'post_title'   => $title,
				'post_content' => clc_manage_clean_body( $post['clc_m_body'] ?? '' ),
			)
		),
		true
	);
	if ( is_wp_error( $saved ) ) {
		return new WP_Error( 'clc_m_save', $saved->get_error_message(), $keep );
	}
	return clc_manage_url( 'pages', $id, array( 'done' => 'saved' ) );
}

/**
 * Upload a file from the Files tab.
 *
 * @param array $post Unslashed form fields.
 * @return string|WP_Error
 */
function clc_manage_save_upload( $post ) {
	$title = sanitize_text_field( (string) ( $post['clc_m_file_title'] ?? '' ) );
	$id    = clc_manage_upload_field( 'clc_m_file', $title, array( 'pdf', 'audio', 'image' ) );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	if ( ! $id ) {
		return new WP_Error( 'clc_m_upload', 'Please choose a file to upload.' );
	}
	return clc_manage_url( 'files', '', array( 'uploaded' => $id ) );
}

/**
 * The sections a post can go in: every category but Uncategorized and Daily Devotions (devotions have their own tab).
 *
 * @return array<int,string> id => name
 */
function clc_manage_sections() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	$out   = array();
	if ( is_wp_error( $terms ) ) {
		return $out;
	}
	foreach ( $terms as $term ) {
		if ( in_array( (int) $term->term_id, array( CLC_MANAGE_UNCATEGORIZED, CLC_MANAGE_DEVOTIONS_CAT ), true ) ) {
			continue;
		}
		$out[ (int) $term->term_id ] = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
	}
	return $out;
}

/**
 * Can this page be changed here? Not the front page (its words are set in Home page settings), not pages built with
 * Elementor, and not pages left over from the old shop.
 *
 * @param WP_Post $page Page.
 * @return bool
 */
function clc_manage_page_editable( $page ) {
	if ( (int) get_option( 'page_on_front' ) === (int) $page->ID ) {
		return false;
	}
	if ( 'builder' === get_post_meta( $page->ID, '_elementor_edit_mode', true ) || has_blocks( $page->post_content ) ) {
		return false;
	}
	return in_array( $page->post_status, array( 'publish', 'private', 'pending', 'draft' ), true )
		&& ! in_array( $page->post_name, array( 'shop', 'cart', 'checkout', 'my-account' ), true );
}

/**
 * The text from the editor, cleaned as WordPress cleans it for this person: administrators keep what they wrote,
 * everyone else gets WordPress's list of allowed post HTML.
 *
 * @param mixed $raw Text from the form (already unslashed).
 * @return string
 */
function clc_manage_clean_body( $raw ) {
	$raw = (string) $raw;
	return current_user_can( 'unfiltered_html' ) ? $raw : wp_kses_post( $raw );
}
