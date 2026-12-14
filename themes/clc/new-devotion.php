<?php
/**
 * The "New devotion" form (task 3.8). Routed and saved by inc/new-devotion.php.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$clc_can      = current_user_can( 'edit_posts' );
$clc_error    = isset( $GLOBALS['clc_new_devotion_error'] ) ? (string) $GLOBALS['clc_new_devotion_error'] : '';
$clc_saved    = isset( $_GET['saved'] ) ? absint( $_GET['saved'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
$clc_saved    = ( $clc_saved && current_user_can( 'edit_post', $clc_saved ) ) ? get_post( $clc_saved ) : null;
$clc_tz       = wp_timezone();
$clc_tomorrow = ( new DateTimeImmutable( 'tomorrow', $clc_tz ) );
// phpcs:disable WordPress.Security.NonceVerification.Missing -- values only refill the form after an error.
$clc_val = static function ( $key, $fallback = '' ) {
	return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : $fallback; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- escaped on output.
};
// phpcs:enable
$clc_date    = (string) $clc_val( 'clc_nd_date', $clc_tomorrow->format( 'Y-m-d' ) );
$clc_default = clc_cy_day_term( $clc_tomorrow );
$clc_day     = (int) $clc_val( 'clc_nd_day', $clc_default ? $clc_default->term_id : 0 );
$clc_author  = (int) $clc_val( 'clc_nd_author', get_current_user_id() );

// Church Year day for each of the next 400 days, so the list follows the chosen date.
$clc_slugs = array();
foreach ( clc_cy_weeks() as $clc_w ) {
	foreach ( $clc_w['days'] as $clc_dd ) {
		$clc_slugs[ $clc_dd['slug'] ] = (int) $clc_dd['id'];
	}
}
$clc_map   = array();
$clc_names = clc_cy_weekdays();
for ( $clc_i = 0; $clc_i < 400; $clc_i++ ) {
	$clc_d    = ( new DateTimeImmutable( 'today', $clc_tz ) )->modify( '+' . $clc_i . ' days' );
	$clc_dated = clc_cy_dated_term( $clc_d );
	if ( $clc_dated ) {
		$clc_map[ $clc_d->format( 'Y-m-d' ) ] = (int) $clc_dated->term_id;
		continue;
	}
	$clc_slug = clc_cy_week_slug( $clc_d ) . '-' . $clc_names[ (int) $clc_d->format( 'w' ) ];
	if ( isset( $clc_slugs[ $clc_slug ] ) ) {
		$clc_map[ $clc_d->format( 'Y-m-d' ) ] = $clc_slugs[ $clc_slug ];
	}
}
?>
<main id="main">
	<header class="listing-head">
		<div class="wrap narrow">
			<p class="eyebrow"><a href="<?php echo esc_url( get_term_link( CLC_DEVOTIONS_CAT, 'category' ) ); ?>"><?php esc_html_e( 'Daily Devotions', 'clc' ); ?></a></p>
			<h1><?php esc_html_e( 'New devotion', 'clc' ); ?></h1>
			<?php if ( $clc_can ) : ?>
				<p class="lede"><?php esc_html_e( 'Write the devotion here. It goes in Daily Devotions with the day of the church year you choose. Save it as a draft to finish later, or schedule it to appear at 12:01 a.m. on its date.', 'clc' ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<div class="wrap narrow nd">
		<?php if ( ! $clc_can ) : ?>
			<p class="empty"><?php esc_html_e( 'Your account cannot write devotions. Please ask the site administrator.', 'clc' ); ?></p>
		<?php else : ?>
			<?php if ( $clc_saved ) : ?>
				<div class="nd-notice ok" role="status">
					<p>
						<?php
						if ( 'future' === $clc_saved->post_status ) {
							/* translators: 1: title, 2: date. */
							printf( esc_html__( '“%1$s” is scheduled for %2$s.', 'clc' ), esc_html( get_the_title( $clc_saved ) ), esc_html( get_the_date( 'l, F j, Y', $clc_saved ) ) );
						} elseif ( 'publish' === $clc_saved->post_status ) {
							/* translators: %s: title. */
							printf( esc_html__( '“%s” is published.', 'clc' ), esc_html( get_the_title( $clc_saved ) ) );
						} else {
							/* translators: %s: title. */
							printf( esc_html__( '“%s” is saved as a draft.', 'clc' ), esc_html( get_the_title( $clc_saved ) ) );
						}
						?>
					</p>
					<p>
						<a href="<?php echo esc_url( 'publish' === $clc_saved->post_status ? get_permalink( $clc_saved ) : get_preview_post_link( $clc_saved ) ); ?>"><?php esc_html_e( 'View it', 'clc' ); ?></a>
						<span class="sep" aria-hidden="true">&middot;</span>
						<a href="<?php echo esc_url( get_edit_post_link( $clc_saved->ID ) ); ?>"><?php esc_html_e( 'Edit in WordPress (pictures, changes)', 'clc' ); ?></a>
					</p>
				</div>
			<?php endif; ?>
			<?php if ( $clc_error ) : ?>
				<div class="nd-notice error" role="alert"><p><?php echo esc_html( $clc_error ); ?></p></div>
			<?php endif; ?>

			<form class="nd-form" method="post" action="<?php echo esc_url( home_url( '/new-devotion/' ) ); ?>">
				<?php wp_nonce_field( 'clc_new_devotion', 'clc_nd_nonce' ); ?>

				<p><label for="clc_nd_title"><?php esc_html_e( 'Title', 'clc' ); ?></label>
					<input type="text" id="clc_nd_title" name="clc_nd_title" required value="<?php echo esc_attr( $clc_val( 'clc_nd_title' ) ); ?>" placeholder="<?php esc_attr_e( 'For example: Third Sunday in Advent – Monday', 'clc' ); ?>"></p>

				<div class="nd-row">
					<p><label for="clc_nd_date"><?php esc_html_e( 'Date', 'clc' ); ?></label>
						<input type="date" id="clc_nd_date" name="clc_nd_date" required value="<?php echo esc_attr( $clc_date ); ?>"></p>
					<p><label for="clc_nd_day"><?php esc_html_e( 'Day of the church year', 'clc' ); ?></label>
						<select id="clc_nd_day" name="clc_nd_day">
							<option value="0"><?php esc_html_e( 'None', 'clc' ); ?></option>
							<?php foreach ( clc_new_devotion_day_options() as $clc_week => $clc_days ) : ?>
								<optgroup label="<?php echo esc_attr( $clc_week ); ?>">
									<?php foreach ( $clc_days as $clc_id => $clc_label ) : ?>
										<option value="<?php echo (int) $clc_id; ?>"<?php selected( $clc_day, $clc_id ); ?>><?php echo esc_html( $clc_week . ' – ' . $clc_label ); ?></option>
									<?php endforeach; ?>
								</optgroup>
							<?php endforeach; ?>
						</select>
						<small><?php esc_html_e( 'Filled in from the date; change it if needed.', 'clc' ); ?></small></p>
				</div>

				<p><label for="clc_nd_verse"><?php esc_html_e( 'Opening Bible verse', 'clc' ); ?></label>
					<textarea id="clc_nd_verse" name="clc_nd_verse" rows="2"><?php echo esc_textarea( $clc_val( 'clc_nd_verse' ) ); ?></textarea></p>
				<p><label for="clc_nd_ref"><?php esc_html_e( 'Verse reference', 'clc' ); ?></label>
					<input type="text" id="clc_nd_ref" name="clc_nd_ref" value="<?php echo esc_attr( $clc_val( 'clc_nd_ref' ) ); ?>" placeholder="<?php esc_attr_e( 'For example: Romans 15:4', 'clc' ); ?>"></p>

				<div class="nd-body"><label for="clc_nd_body"><?php esc_html_e( 'Devotion', 'clc' ); ?></label>
					<?php
					wp_editor(
						(string) $clc_val( 'clc_nd_body' ),
						'clc_nd_body',
						array(
							'textarea_name' => 'clc_nd_body',
							'textarea_rows' => 16,
							'media_buttons' => false,
							'teeny'         => true,
							'quicktags'     => true,
						)
					);
					?>
				</div>

				<?php $clc_authors = clc_devotion_authors(); ?>
				<?php if ( current_user_can( 'edit_others_posts' ) && count( $clc_authors ) > 1 ) : ?>
					<p><label for="clc_nd_author"><?php esc_html_e( 'Author', 'clc' ); ?></label>
						<select id="clc_nd_author" name="clc_nd_author">
							<?php foreach ( $clc_authors as $clc_u ) : ?>
								<option value="<?php echo (int) $clc_u->ID; ?>"<?php selected( $clc_author, $clc_u->ID ); ?>><?php echo esc_html( $clc_u->display_name ); ?></option>
							<?php endforeach; ?>
						</select></p>
				<?php endif; ?>

				<p class="nd-actions">
					<button type="submit" name="clc_nd_action" value="draft" class="button ghost"><?php esc_html_e( 'Save as draft', 'clc' ); ?></button>
					<?php if ( current_user_can( 'publish_posts' ) ) : ?>
						<button type="submit" name="clc_nd_action" value="schedule" class="button"><?php esc_html_e( 'Schedule for its date', 'clc' ); ?></button>
					<?php endif; ?>
				</p>
			</form>

			<?php $clc_upcoming = clc_new_devotion_upcoming(); ?>
			<?php if ( $clc_upcoming ) : ?>
				<section class="nd-upcoming">
					<h2><?php esc_html_e( 'Scheduled and drafts', 'clc' ); ?></h2>
					<ol class="papers compact">
						<?php foreach ( $clc_upcoming as $clc_p ) : ?>
							<li class="paper"><h3><a href="<?php echo esc_url( get_edit_post_link( $clc_p->ID ) ); ?>"><?php echo esc_html( get_the_title( $clc_p ) ); ?></a></h3>
								<p class="paper-meta"><?php echo esc_html( 'future' === $clc_p->post_status ? sprintf( /* translators: %s: date. */ __( 'Scheduled for %s', 'clc' ), get_the_date( 'D, M j, Y', $clc_p ) ) : __( 'Draft', 'clc' ) ); ?></p></li>
						<?php endforeach; ?>
					</ol>
				</section>
			<?php endif; ?>

			<script>
			( function () {
				var map = <?php echo wp_json_encode( $clc_map ); ?>;
				var date = document.getElementById( 'clc_nd_date' );
				var day = document.getElementById( 'clc_nd_day' );
				var touched = false;
				day.addEventListener( 'change', function () { touched = true; } );
				date.addEventListener( 'change', function () {
					if ( ! touched && map[ date.value ] ) { day.value = String( map[ date.value ] ); }
				} );
			} )();
			</script>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
