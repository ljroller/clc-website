<?php
/**
 * Daily devotions (task 3.3): the Church Year week and day for a date, today's devotion and the
 * /today address, the /church-year/ browsing page, and helpers for the devotion reading page.
 *
 * The Church Year taxonomy (church_year, registered by the clc-core plugin) has one term per week
 * (term meta clc_order gives the order) and child terms per day, e.g. 2-advent / 2-advent-saturday.
 * A week is named after the Sunday that starts it, as the devotions are.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLC_DEVOTIONS_CAT = 16;

/**
 * Weekday names as they appear at the end of day slugs, Sunday first.
 *
 * @return string[]
 */
function clc_cy_weekdays() {
	return array( 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday' );
}

/**
 * Church Year week slug for a date, e.g. "3-advent", "christmas-week", "12-trinity". Empty when unknown.
 * Follows the calendar of the header line (inc/church-year.php): Advent counts back from Christmas,
 * the 1st Sunday after Epiphany is the Sunday on January 2-8, Septuagesima is Easter less nine weeks.
 * The week just before Septuagesima is "last-epiphany" when there are two or more Epiphany weeks,
 * whatever their number that year; pass $numbered to get its numbered slug (e.g. "4-epiphany") instead.
 *
 * @param DateTimeImmutable $date     Date (site time zone).
 * @param bool              $numbered Number the last Epiphany week instead of calling it "last-epiphany".
 * @return string
 */
function clc_cy_week_slug( DateTimeImmutable $date, $numbered = false ) {
	$tz     = $date->getTimezone();
	$date   = $date->setTime( 12, 0 );
	$sunday = $date->modify( '-' . (int) $date->format( 'w' ) . ' days' );
	$year   = (int) $date->format( 'Y' );
	$days   = static function ( DateTimeImmutable $a, DateTimeImmutable $b ) {
		return (int) round( ( $a->getTimestamp() - $b->getTimestamp() ) / DAY_IN_SECONDS );
	};

	// Advent and Christmas at the end of the year.
	$christmas = new DateTimeImmutable( $year . '-12-25 12:00', $tz );
	$advent4   = $christmas->modify( '-' . (int) $christmas->format( 'N' ) . ' days' );
	$advent1   = $advent4->modify( '-21 days' );
	// Christmas Day and the days after it belong to Christmas Week, even before its Sunday.
	if ( $date >= $christmas ) {
		return 'christmas-week';
	}
	if ( $sunday >= $advent1 && $sunday <= $advent4 ) {
		return ( intdiv( $days( $sunday, $advent1 ), 7 ) + 1 ) . '-advent';
	}
	if ( $sunday > $advent4 && (int) $sunday->format( 'Y' ) === $year ) {
		return 'christmas-week';
	}

	// New Year's week: from January 1 until the 1st Sunday after Epiphany.
	$jan2  = new DateTimeImmutable( $year . '-01-02 12:00', $tz );
	$ep1   = $jan2->modify( '+' . ( ( 7 - (int) $jan2->format( 'w' ) ) % 7 ) . ' days' );
	if ( $date < $ep1 ) {
		return 'new-years-week';
	}

	$easter = clc_easter( $year, $tz )->setTime( 12, 0 );
	$weeks  = intdiv( $days( $sunday, $easter ), 7 );
	if ( $weeks < -9 ) {
		$n = intdiv( $days( $sunday, $ep1 ), 7 ) + 1;
		if ( -10 === $weeks && $n > 1 && ! $numbered ) {
			return 'last-epiphany';
		}
		return $n . '-epiphany';
	}
	$named = array(
		-9 => 'septuagesima',
		-8 => 'sexagesima',
		-7 => 'quinquagesima',
		-6 => '1-lent',
		-5 => '2-lent',
		-4 => '3-lent',
		-3 => '4-lent',
		-2 => '5-lent',
		-1 => 'holy-week',
		0  => 'easter-week',
		1  => '1-easter',
		2  => '2-easter',
		3  => '3-easter',
		4  => '4-easter',
		5  => '5-easter',
		6  => 'ascension-week',
		7  => 'pentecost-week',
		8  => 'trinity-week',
	);
	if ( isset( $named[ $weeks ] ) ) {
		return $named[ $weeks ];
	}
	return ( $weeks - 8 ) . '-trinity';
}

/**
 * The Church Year day term for a date, if the index has one.
 *
 * @param DateTimeImmutable|null $date Date; today when null.
 * @return WP_Term|null
 */
function clc_cy_day_term( $date = null, $numbered = false ) {
	$date  = $date ? $date : new DateTimeImmutable( 'now', wp_timezone() );
	$dated = clc_cy_dated_term( $date );
	if ( $dated ) {
		return $dated;
	}
	$week = clc_cy_week_slug( $date, $numbered );
	if ( '' === $week ) {
		return null;
	}
	$slug = $week . '-' . clc_cy_weekdays()[ (int) $date->format( 'w' ) ];
	$term = get_term_by( 'slug', $slug, 'church_year' );
	return $term instanceof WP_Term ? $term : null;
}

/**
 * A day term kept for one calendar date, e.g. "4-advent-friday-12-25" for Christmas Day, whatever
 * week that date falls in this year. One whose weekday matches the date comes first.
 * Thanksgiving Day (fourth Thursday of November) uses the term "thanksgiving-day".
 *
 * @param DateTimeImmutable $date Date (site time zone).
 * @return WP_Term|null
 */
function clc_cy_dated_term( DateTimeImmutable $date ) {
	// Thanksgiving Day, the fourth Thursday of November, has its own day term when there is one.
	$day = (int) $date->format( 'j' );
	if ( 11 === (int) $date->format( 'n' ) && 4 === (int) $date->format( 'w' ) && $day >= 22 && $day <= 28 ) {
		$thanks = get_term_by( 'slug', 'thanksgiving-day', 'church_year' );
		if ( $thanks instanceof WP_Term ) {
			return $thanks;
		}
	}
	$map = get_transient( 'clc_cy_dated' );
	if ( ! is_array( $map ) ) {
		$map   = array();
		$terms = get_terms(
			array(
				'taxonomy'   => 'church_year',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				if ( $t->parent && preg_match( '/-(\d{1,2})-(\d{1,2})$/', $t->slug, $m ) ) {
					$map[ (int) $m[1] . '-' . (int) $m[2] ][] = (int) $t->term_id;
				}
			}
		}
		set_transient( 'clc_cy_dated', $map, DAY_IN_SECONDS );
	}
	$key = $date->format( 'n-j' );
	if ( empty( $map[ $key ] ) ) {
		return null;
	}
	$found = null;
	foreach ( $map[ $key ] as $id ) {
		$term = get_term( $id, 'church_year' );
		if ( ! $term instanceof WP_Term ) {
			continue;
		}
		if ( clc_cy_weekday_of( $term ) === (int) $date->format( 'w' ) ) {
			return $term;
		}
		if ( ! $found ) {
			$found = $term;
		}
	}
	return $found;
}

/**
 * Today's devotion: one published today; otherwise the newest one for today's Church Year day
 * (in the last week before Septuagesima, "Last Week after Epiphany" first, then the numbered week);
 * otherwise the newest devotion.
 *
 * @return WP_Post|null
 */
function clc_today_devotion() {
	$now   = new DateTimeImmutable( 'now', wp_timezone() );
	$base  = array(
		'cat'              => CLC_DEVOTIONS_CAT,
		'post_status'      => 'publish',
		'posts_per_page'   => 1,
		'suppress_filters' => false,
	);
	$today = get_posts(
		$base + array(
			'date_query' => array(
				array(
					'year'  => (int) $now->format( 'Y' ),
					'month' => (int) $now->format( 'n' ),
					'day'   => (int) $now->format( 'j' ),
				),
			),
		)
	);
	if ( $today ) {
		$GLOBALS['clc_today_devotion_match'] = 'date';
		return $today[0];
	}
	// The last week before Septuagesima looks in "Last Week after Epiphany" first, then in its numbered week.
	$terms = array( clc_cy_day_term( $now ) );
	if ( 'last-epiphany' === clc_cy_week_slug( $now ) && ! clc_cy_dated_term( $now ) ) {
		$terms[] = clc_cy_day_term( $now, true );
	}
	foreach ( $terms as $term ) {
		if ( ! $term ) {
			continue;
		}
		$same_day = get_posts(
			$base + array(
				'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one small lookup.
					array(
						'taxonomy' => 'church_year',
						'terms'    => $term->term_id,
					),
				),
			)
		);
		if ( $same_day ) {
			$GLOBALS['clc_today_devotion_match'] = 'day';
			return $same_day[0];
		}
	}
	$latest = get_posts( $base );
	$GLOBALS['clc_today_devotion_match'] = 'newest';
	return $latest ? $latest[0] : null;
}

/**
 * Weekday index (0 = Sunday) of a day term, from its slug.
 *
 * @param WP_Term $term Day term.
 * @return int|null
 */
function clc_cy_weekday_of( $term ) {
	if ( preg_match( '/-(sunday|monday|tuesday|wednesday|thursday|friday|saturday)(?:-|$)/', $term->slug, $m ) ) {
		return (int) array_search( $m[1], clc_cy_weekdays(), true );
	}
	return null;
}

/**
 * Day label without the week, e.g. "Saturday" or "Friday, December 25" for "4th Week in Advent – Friday (12/25)".
 *
 * @param WP_Term $term Day term.
 * @return string
 */
function clc_cy_day_label( $term ) {
	$name = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
	$pos  = mb_strrpos( $name, '–' );
	if ( false === $pos ) {
		$pos = mb_strrpos( $name, ' - ' );
	}
	$label = false === $pos ? $name : trim( mb_substr( $name, $pos + 1 ), " -\t" );
	if ( preg_match( '/-(\d{1,2})-(\d{1,2})$/', $term->slug, $m ) && false === strpos( $label, '/' ) ) {
		$month = (int) $m[1];
		if ( $month >= 1 && $month <= 12 ) {
			$label .= ' (' . date_i18n( 'M j', gmmktime( 12, 0, 0, $month, (int) $m[2], 2001 ) ) . ')';
		}
	}
	return $label;
}

/**
 * All weeks in church-year order, each with its days Sunday first. Cached until a term changes.
 *
 * @return array<int,array{id:int,slug:string,name:string,order:int,count:int,days:array}>
 */
function clc_cy_weeks() {
	$cached = get_transient( 'clc_cy_weeks' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'church_year',
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$weeks = array();
	$days  = array();
	foreach ( $terms as $t ) {
		if ( 0 === (int) $t->parent ) {
			$weeks[ $t->term_id ] = array(
				'id'    => (int) $t->term_id,
				'slug'  => $t->slug,
				'name'  => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
				'order' => (int) get_term_meta( $t->term_id, 'clc_order', true ),
				'count' => 0,
				'days'  => array(),
			);
		} else {
			$days[] = $t;
		}
	}
	foreach ( $days as $t ) {
		if ( ! isset( $weeks[ $t->parent ] ) ) {
			continue;
		}
		$weeks[ $t->parent ]['days'][]  = array(
			'id'      => (int) $t->term_id,
			'slug'    => $t->slug,
			'label'   => clc_cy_day_label( $t ),
			'weekday' => clc_cy_weekday_of( $t ),
			'count'   => (int) $t->count,
		);
		$weeks[ $t->parent ]['count'] += (int) $t->count;
	}
	foreach ( $weeks as &$week ) {
		usort(
			$week['days'],
			static function ( $a, $b ) {
				$cmp = ( null === $a['weekday'] ? 9 : $a['weekday'] ) <=> ( null === $b['weekday'] ? 9 : $b['weekday'] );
				return $cmp ? $cmp : strcmp( $a['slug'], $b['slug'] );
			}
		);
	}
	unset( $week );
	$weeks = array_values( $weeks );
	usort(
		$weeks,
		static function ( $a, $b ) {
			return $a['order'] <=> $b['order'];
		}
	);
	set_transient( 'clc_cy_weeks', $weeks, DAY_IN_SECONDS );
	return $weeks;
}

add_action( 'created_church_year', 'clc_cy_flush' );
add_action( 'edited_church_year', 'clc_cy_flush' );
add_action( 'delete_church_year', 'clc_cy_flush' );
add_action( 'set_object_terms', 'clc_cy_flush' );
/**
 * Rebuild the week list after a Church Year change.
 */
function clc_cy_flush() {
	delete_transient( 'clc_cy_weeks' );
	delete_transient( 'clc_cy_dated' );
}

/**
 * Season heading for a week's order number.
 *
 * @param int $order clc_order.
 * @return string
 */
function clc_cy_season( $order ) {
	if ( $order < 1 ) {
		return __( 'Introduction', 'clc' );
	}
	if ( $order <= 4 ) {
		return __( 'Advent', 'clc' );
	}
	if ( $order <= 6 ) {
		return __( 'Christmas', 'clc' );
	}
	if ( $order <= 13 ) {
		return __( 'Epiphany', 'clc' );
	}
	if ( $order <= 16 ) {
		return __( 'Pre-Lent', 'clc' );
	}
	if ( $order <= 23 ) {
		return __( 'Lent', 'clc' );
	}
	if ( $order <= 30 ) {
		return __( 'Easter', 'clc' );
	}
	if ( $order <= 32 ) {
		return __( 'Pentecost', 'clc' );
	}
	return __( 'Trinity', 'clc' );
}

/**
 * The Church Year day of a devotion (first day term), if it has one.
 *
 * @param int $post_id Post id.
 * @return WP_Term|null
 */
function clc_devotion_day( $post_id ) {
	$terms = get_the_terms( $post_id, 'church_year' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return null;
	}
	foreach ( $terms as $t ) {
		if ( $t->parent ) {
			return $t;
		}
	}
	return null;
}

/**
 * Is this post a devotion?
 *
 * @param int|null $post_id Post id.
 * @return bool
 */
function clc_is_devotion( $post_id = null ) {
	return in_category( CLC_DEVOTIONS_CAT, $post_id ? $post_id : get_the_ID() );
}

/**
 * Address of the browsing page.
 *
 * @return string
 */
function clc_cy_browse_url() {
	return home_url( '/church-year/' );
}

/**
 * The request path without the site's own path, no slashes at either end.
 *
 * @return string
 */
function clc_request_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared.
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '' !== $home && '/' !== $home && 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	return trim( $path, '/' );
}

add_action( 'template_redirect', 'clc_devotion_routes', 0 );
/**
 * /today goes to today's devotion; /church-year/ shows the browsing page. Both only where nothing
 * else answers the address, so a page with that address would win.
 */
function clc_devotion_routes() {
	if ( ! is_404() ) {
		return;
	}
	$path = clc_request_path();
	if ( 'today' === $path ) {
		$post = clc_today_devotion();
		if ( $post ) {
			nocache_headers();
			wp_safe_redirect( get_permalink( $post ), 302, 'CLC' );
			exit;
		}
		return;
	}
	if ( 'church-year' === $path ) {
		global $wp_query;
		$wp_query->is_404         = false;
		$GLOBALS['clc_cy_browse'] = true;
		status_header( 200 );
	}
}

add_filter( 'template_include', 'clc_devotion_template', 20 );
/**
 * Use church-year.php for the browsing page.
 *
 * @param string $template Template.
 * @return string
 */
function clc_devotion_template( $template ) {
	if ( ! empty( $GLOBALS['clc_cy_browse'] ) ) {
		$found = locate_template( 'church-year.php' );
		return $found ? $found : $template;
	}
	return $template;
}

add_filter( 'document_title_parts', 'clc_devotion_title' );
/**
 * Browser title for the browsing page.
 *
 * @param array $parts Title parts.
 * @return array
 */
function clc_devotion_title( $parts ) {
	if ( ! empty( $GLOBALS['clc_cy_browse'] ) ) {
		$parts['title'] = __( 'The Church Year', 'clc' );
	}
	return $parts;
}

/**
 * Devotions for one Church Year term (a day, or all days of a week), newest first.
 *
 * @param int $term_id Term id.
 * @return WP_Post[]
 */
function clc_cy_devotions( $term_id ) {
	return get_posts(
		array(
			'post_status'      => 'publish',
			'posts_per_page'   => 100,
			'suppress_filters' => false,
			'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small term.
				array(
					'taxonomy'         => 'church_year',
					'terms'            => (int) $term_id,
					'include_children' => true,
				),
			),
		)
	);
}

/**
 * Previous and next day with devotions, across weeks, in church-year order.
 *
 * @param int $term_id Day term id.
 * @return array{prev:array|null,next:array|null,week:array|null}
 */
function clc_cy_day_position( $term_id ) {
	$flat = array();
	$week_of = null;
	foreach ( clc_cy_weeks() as $week ) {
		foreach ( $week['days'] as $day ) {
			if ( (int) $day['id'] === (int) $term_id ) {
				$week_of = $week;
			}
			if ( $day['count'] > 0 || (int) $day['id'] === (int) $term_id ) {
				$day['week'] = $week['name'];
				$flat[]      = $day;
			}
		}
	}
	$ids = array_column( $flat, 'id' );
	$i   = array_search( (int) $term_id, array_map( 'intval', $ids ), true );
	if ( false === $i ) {
		return array(
			'prev' => null,
			'next' => null,
			'week' => $week_of,
		);
	}
	return array(
		'prev' => $i > 0 ? $flat[ $i - 1 ] : null,
		'next' => $i < count( $flat ) - 1 ? $flat[ $i + 1 ] : null,
		'week' => $week_of,
	);
}

/**
 * One devotion in a list: title, date and opening verse.
 *
 * @param WP_Post $post Devotion.
 */
function clc_devotion_item( $post ) {
	$verse = clc_devotion_verse( $post );
	echo '<li class="devotion-item"><h3><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>';
	echo '<p class="paper-meta"><time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'F j, Y', $post ) ) . '</time></p>';
	if ( $verse ) {
		echo '<blockquote class="devotion-verse"><p>' . esc_html( $verse['text'] ) . '</p><cite>' . esc_html( $verse['ref'] ) . '</cite></blockquote>';
	}
	echo '</li>';
}

/**
 * Under a devotion: the other devotions for the same Church Year day, and ways to browse.
 *
 * @param int $post_id Devotion.
 */
function clc_devotion_more( $post_id ) {
	$day    = clc_devotion_day( $post_id );
	$others = array();
	if ( $day ) {
		foreach ( clc_cy_devotions( $day->term_id ) as $p ) {
			if ( (int) $p->ID !== (int) $post_id ) {
				$others[] = $p;
			}
		}
	}
	echo '<aside class="devotion-more">';
	if ( $others ) {
		echo '<h2>' . esc_html__( 'Also for this day', 'clc' ) . '</h2><ul>';
		foreach ( array_slice( $others, 0, 5 ) as $p ) {
			echo '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a> <span class="when">' . esc_html( get_the_date( 'Y', $p ) ) . '</span></li>';
		}
		echo '</ul>';
	}
	echo '<p class="devotion-links">';
	$print = clc_devotion_print_pdf( $post_id );
	if ( $print ) {
		echo '<a class="print-pdf" href="' . esc_url( $print ) . '">' . esc_html__( 'Print edition (PDF)', 'clc' ) . '</a> <span class="sep" aria-hidden="true">&middot;</span> ';
	}
	echo '<a href="' . esc_url( home_url( '/today/' ) ) . '">' . esc_html__( 'Today’s devotion', 'clc' ) . '</a>';
	if ( $day ) {
		$week = get_term( $day->parent, 'church_year' );
		if ( $week instanceof WP_Term ) {
			echo ' <span class="sep" aria-hidden="true">&middot;</span> <a href="' . esc_url( get_term_link( $week ) ) . '">' . esc_html( html_entity_decode( $week->name, ENT_QUOTES, 'UTF-8' ) ) . '</a>';
		}
	}
	echo ' <span class="sep" aria-hidden="true">&middot;</span> <a href="' . esc_url( clc_cy_browse_url() ) . '">' . esc_html__( 'The church year', 'clc' ) . '</a></p>';
	echo '</aside>';
}

/**
 * The print-edition PDF of a devotion that has one attached but doesn't link it in its text.
 * About 180 older devotions carry their print PDF only as an attachment. The link is offered only
 * when the post has exactly one attached PDF, its text links no PDF of its own, and (where CLC Core's
 * search index knows the file) the file was read without trouble, so damaged or locked files stay out.
 *
 * @param int $post_id Devotion post id.
 * @return string PDF URL, or ''.
 */
function clc_devotion_print_pdf( $post_id ) {
	if ( false !== stripos( (string) get_post_field( 'post_content', $post_id ), '.pdf' ) ) {
		return '';
	}
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_parent'    => (int) $post_id,
			'post_mime_type' => 'application/pdf',
			'posts_per_page' => 2,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	if ( 1 !== count( $ids ) ) {
		return '';
	}
	$id   = (int) $ids[0];
	$file = get_attached_file( $id );
	if ( ! $file || ! is_readable( $file ) ) {
		return '';
	}
	if ( function_exists( 'clc_search_table' ) ) {
		global $wpdb;
		$table  = clc_search_table();
		$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table} WHERE kind = 'pdf' AND object_id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery -- table name from CLC Core.
		if ( null !== $status && 'ok' !== $status ) {
			return '';
		}
	}
	return (string) wp_get_attachment_url( $id );
}

/**
 * Newest devotion for a day term.
 *
 * @param int $term_id Day term id.
 * @return WP_Post|null
 */
function clc_cy_first_devotion( $term_id ) {
	$posts = clc_cy_devotions( $term_id );
	return $posts ? $posts[0] : null;
}

/**
 * Previous and next devotion in church-year order (the newest devotion of the neighbouring days).
 * Returns false when the devotion has no Church Year day, so the caller can fall back.
 *
 * @param int $post_id Devotion.
 * @return bool
 */
function clc_devotion_nav( $post_id ) {
	$day = clc_devotion_day( $post_id );
	if ( ! $day ) {
		return false;
	}
	$pos  = clc_cy_day_position( $day->term_id );
	$prev = $pos['prev'] ? clc_cy_first_devotion( $pos['prev']['id'] ) : null;
	$next = $pos['next'] ? clc_cy_first_devotion( $pos['next']['id'] ) : null;
	echo '<nav class="book-nav" aria-label="' . esc_attr__( 'Devotions by day', 'clc' ) . '"><div class="prev">';
	if ( $prev ) {
		echo '<a href="' . esc_url( get_permalink( $prev ) ) . '" rel="prev"><span class="label">' . esc_html__( 'Previous day', 'clc' ) . '</span> ' . esc_html( get_the_title( $prev ) ) . '</a>';
	}
	echo '</div><div class="toc"><a href="' . esc_url( get_term_link( $day ) ) . '">' . esc_html__( 'This day', 'clc' ) . '</a></div><div class="next">';
	if ( $next ) {
		echo '<a href="' . esc_url( get_permalink( $next ) ) . '" rel="next"><span class="label">' . esc_html__( 'Next day', 'clc' ) . '</span> ' . esc_html( get_the_title( $next ) ) . '</a>';
	}
	echo '</div></nav>';
	return true;
}
