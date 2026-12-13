<?php
/**
 * "New devotion" form at /new-devotion/ (task 3.8), for signed-in users who can write posts.
 *
 * It saves a devotion in the Daily Devotions section with the Devotions tag and a Church Year day,
 * as a draft, or (for users who may publish) scheduled for 00:01 on the chosen date.
 * The opening verse is laid out the way existing devotions are: a centred, bold italic verse and its reference.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLC_DEVOTIONS_TAG = 330;

/**
 * Is this the form's address?
 *
 * @return bool
 */
function clc_is_new_devotion_request() {
	return 'new-devotion' === clc_request_path();
}

add_action( 'template_redirect', 'clc_new_devotion_route', 0 );
/**
 * Route the address: sign in first, then show the form or save it.
 */
function clc_new_devotion_route() {
	if ( ! is_404() || ! clc_is_new_devotion_request() ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		auth_redirect();
	}
	global $wp_query;
	$wp_query->is_404           = false;
	$GLOBALS['clc_new_devotion'] = true;
	nocache_headers();
	status_header( current_user_can( 'edit_posts' ) ? 200 : 403 );

	if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) && current_user_can( 'edit_posts' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared only.
		$result = clc_new_devotion_save();
		if ( is_int( $result ) ) {
			wp_safe_redirect( add_query_arg( 'saved', $result, home_url( '/new-devotion/' ) ) );
			exit;
		}
		$GLOBALS['clc_new_devotion_error'] = $result;
	}
}

add_filter( 'template_include', 'clc_new_devotion_template', 21 );
/**
 * Use new-devotion.php for the form.
 *
 * @param string $template Template.
 * @return string
 */
function clc_new_devotion_template( $template ) {
	if ( ! empty( $GLOBALS['clc_new_devotion'] ) ) {
		$found = locate_template( 'new-devotion.php' );
		return $found ? $found : $template;
	}
	return $template;
}

add_filter( 'document_title_parts', 'clc_new_devotion_title' );
/**
 * Browser title.
 *
 * @param array $parts Title parts.
 * @return array
 */
function clc_new_devotion_title( $parts ) {
	if ( ! empty( $GLOBALS['clc_new_devotion'] ) ) {
		$parts['title'] = __( 'New devotion', 'clc' );
	}
	return $parts;
}

add_filter( 'wp_robots', 'clc_new_devotion_robots' );
/**
 * Keep the form out of search engines.
 *
 * @param array $robots Directives.
 * @return array
 */
function clc_new_devotion_robots( $robots ) {
	if ( ! empty( $GLOBALS['clc_new_devotion'] ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}

/**
 * People who have written devotions, for the author list (plus the current user).
 *
 * @return WP_User[]
 */
function clc_devotion_authors() {
	global $wpdb;
	$ids   = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- small read for a form.
		$wpdb->prepare(
			"SELECT DISTINCT p.post_author FROM {$wpdb->posts} p INNER JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID WHERE r.term_taxonomy_id = %d AND p.post_type = 'post'",
			(int) get_term( CLC_DEVOTIONS_CAT, 'category' )->term_taxonomy_id
		)
	);
	$ids[] = get_current_user_id();
	$users = get_users(
		array(
			'include' => array_unique( array_map( 'intval', $ids ) ),
			'orderby' => 'display_name',
		)
	);
	return $users;
}

/**
 * Save the posted form.
 *
 * @return int|string New post id, or an error message.
 */
function clc_new_devotion_save() {
	if ( ! isset( $_POST['clc_nd_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['clc_nd_nonce'] ) ), 'clc_new_devotion' ) ) {
		return __( 'The form had expired. Please try again.', 'clc' );
	}
	$title = isset( $_POST['clc_nd_title'] ) ? sanitize_text_field( wp_unslash( $_POST['clc_nd_title'] ) ) : '';
	$date  = isset( $_POST['clc_nd_date'] ) ? sanitize_text_field( wp_unslash( $_POST['clc_nd_date'] ) ) : '';
	$verse = isset( $_POST['clc_nd_verse'] ) ? sanitize_textarea_field( wp_unslash( $_POST['clc_nd_verse'] ) ) : '';
	$ref   = isset( $_POST['clc_nd_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['clc_nd_ref'] ) ) : '';
	$body  = isset( $_POST['clc_nd_body'] ) ? wp_kses_post( wp_unslash( $_POST['clc_nd_body'] ) ) : '';
	$day   = isset( $_POST['clc_nd_day'] ) ? absint( $_POST['clc_nd_day'] ) : 0;
	$who   = isset( $_POST['clc_nd_author'] ) ? absint( $_POST['clc_nd_author'] ) : get_current_user_id();
	$when  = isset( $_POST['clc_nd_action'] ) && 'schedule' === $_POST['clc_nd_action'] && current_user_can( 'publish_posts' ) ? 'schedule' : 'draft';

	if ( '' === $title || '' === trim( wp_strip_all_tags( $body ) ) ) {
		return __( 'Please give the devotion a title and its text.', 'clc' );
	}
	$tz = wp_timezone();
	$dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, $tz );
	if ( ! $dt ) {
		return __( 'Please choose the date the devotion is for.', 'clc' );
	}
	$dt = $dt->setTime( 0, 1 );
	if ( $day ) {
		$term = get_term( $day, 'church_year' );
		if ( ! $term instanceof WP_Term || ! $term->parent ) {
			return __( 'Please choose a day of the church year from the list.', 'clc' );
		}
	}
	if ( get_current_user_id() !== $who && ! current_user_can( 'edit_others_posts' ) ) {
		$who = get_current_user_id();
	}
	if ( ! get_userdata( $who ) ) {
		$who = get_current_user_id();
	}

	$content = '';
	if ( '' !== $verse ) {
		$content .= '<p style="text-align: center;"><strong><em>' . esc_html( $verse ) . '</em></strong>' . ( '' !== $ref ? ' – ' . esc_html( $ref ) . '.' : '' ) . "</p>\n";
	}
	$content .= wpautop( $body );

	$status = 'draft';
	if ( 'schedule' === $when ) {
		$status = $dt->getTimestamp() > time() ? 'future' : 'publish';
	}
	$postarr = array(
		'post_type'     => 'post',
		'post_title'    => $title,
		'post_content'  => $content,
		'post_status'   => $status,
		'post_author'   => $who,
		'post_category' => array( CLC_DEVOTIONS_CAT ),
		'tags_input'    => get_term( CLC_DEVOTIONS_TAG, 'post_tag' ) instanceof WP_Term ? array( CLC_DEVOTIONS_TAG ) : array(),
		'post_date'     => $dt->format( 'Y-m-d H:i:s' ),
		'post_date_gmt' => get_gmt_from_date( $dt->format( 'Y-m-d H:i:s' ) ),
		'edit_date'     => true,
	);
	$id      = wp_insert_post( wp_slash( $postarr ), true );
	if ( is_wp_error( $id ) ) {
		return $id->get_error_message();
	}
	if ( $day ) {
		wp_set_object_terms( $id, array( $day ), 'church_year' );
	}
	return (int) $id;
}

/**
 * Church Year days for the form's list, grouped by week.
 *
 * @return array<string,array<int,string>> week name => day id => label
 */
function clc_new_devotion_day_options() {
	$out = array();
	foreach ( clc_cy_weeks() as $week ) {
		foreach ( $week['days'] as $day ) {
			$out[ $week['name'] ][ $day['id'] ] = $day['label'];
		}
	}
	return $out;
}

/**
 * Devotions that are scheduled or still drafts, soonest first.
 *
 * @return WP_Post[]
 */
function clc_new_devotion_upcoming() {
	return get_posts(
		array(
			'cat'              => CLC_DEVOTIONS_CAT,
			'post_status'      => array( 'future', 'draft', 'pending' ),
			'posts_per_page'   => 30,
			'orderby'          => 'date',
			'order'            => 'ASC',
			'suppress_filters' => false,
			'author'           => current_user_can( 'edit_others_posts' ) ? '' : get_current_user_id(),
		)
	);
}
