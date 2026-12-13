<?php
/**
 * The Concordia Lutheran library (category 342, /category/cl-issues/): decades and years, or one year's issues.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$clc_year    = clc_cl_current_year();
$clc_decades = clc_cl_decades();
$clc_asked   = absint( get_query_var( 'cl_year' ) );
$clc_purpose = get_post( 83 );
$clc_purpose = ( $clc_purpose instanceof WP_Post && 'publish' === $clc_purpose->post_status ) ? $clc_purpose : null;

$clc_years = array();
foreach ( $clc_decades as $clc_list ) {
	$clc_years = array_merge( $clc_years, array_keys( $clc_list ) );
}
$clc_index = array_search( $clc_year, $clc_years, true );
$clc_prev  = ( $clc_year && $clc_index > 0 ) ? $clc_years[ $clc_index - 1 ] : 0;
$clc_next  = ( $clc_year && false !== $clc_index && $clc_index < count( $clc_years ) - 1 ) ? $clc_years[ $clc_index + 1 ] : 0;

$clc_decade_pages = array();
foreach ( get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'meta_key'       => 'clc_cl_kind', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value'     => 'decade-index', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	)
) as $clc_page ) {
	$clc_decade_pages[ (int) get_post_meta( $clc_page->ID, 'clc_cl_decade', true ) ] = $clc_page;
}
?>
<main id="main" class="cl-library">
	<header class="listing-head">
		<div class="wrap">
			<nav class="breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'clc' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'clc' ); ?></a>
				<span class="sep" aria-hidden="true">&rsaquo;</span>
				<?php if ( $clc_year ) : ?>
					<a href="<?php echo esc_url( clc_cl_url() ); ?>"><?php esc_html_e( 'The Concordia Lutheran', 'clc' ); ?></a>
					<span class="sep" aria-hidden="true">&rsaquo;</span>
					<span aria-current="page"><?php echo (int) $clc_year; ?></span>
				<?php else : ?>
					<span aria-current="page"><?php esc_html_e( 'The Concordia Lutheran', 'clc' ); ?></span>
				<?php endif; ?>
			</nav>
			<p class="eyebrow"><?php esc_html_e( 'The Library', 'clc' ); ?></p>
			<?php if ( $clc_year ) : ?>
				<h1><?php esc_html_e( 'The Concordia Lutheran', 'clc' ); ?>, <?php echo (int) $clc_year; ?></h1>
				<nav class="cl-yearnav" aria-label="<?php esc_attr_e( 'Other years', 'clc' ); ?>">
					<?php if ( $clc_prev ) : ?>
						<a href="<?php echo esc_url( clc_cl_url( $clc_prev ) ); ?>" rel="prev">&lsaquo; <?php echo (int) $clc_prev; ?></a>
					<?php endif; ?>
					<a href="<?php echo esc_url( clc_cl_url() ); ?>"><?php esc_html_e( 'All years', 'clc' ); ?></a>
					<?php if ( $clc_next ) : ?>
						<a href="<?php echo esc_url( clc_cl_url( $clc_next ) ); ?>" rel="next"><?php echo (int) $clc_next; ?> &rsaquo;</a>
					<?php endif; ?>
				</nav>
			<?php else : ?>
				<h1><?php esc_html_e( 'The Concordia Lutheran', 'clc' ); ?></h1>
				<div class="lede">
					<p><?php esc_html_e( 'The official periodical of the Concordia Lutheran Conference, from The Orthodox Lutheran of the 1950s to today. Choose a year to read its articles online or open the full issues as PDF files.', 'clc' ); ?></p>
					<?php if ( $clc_purpose ) : ?>
						<p><a href="<?php echo esc_url( get_permalink( $clc_purpose ) ); ?>"><?php esc_html_e( 'Statement of Purpose', 'clc' ); ?></a></p>
					<?php endif; ?>
				</div>
				<?php if ( $clc_decades ) : ?>
					<nav class="cl-decade-jump" aria-label="<?php esc_attr_e( 'Decades', 'clc' ); ?>">
						<?php foreach ( array_keys( $clc_decades ) as $clc_decade ) : ?>
							<a href="#d<?php echo (int) $clc_decade; ?>"><?php echo (int) $clc_decade; ?>s</a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</header>

	<div class="wrap cl-body">
		<?php if ( $clc_year ) : ?>
			<?php foreach ( clc_cl_year_contents( $clc_year ) as $clc_group ) : ?>
				<section class="cl-issue">
					<div class="cl-issue-head">
						<h2><?php echo esc_html( $clc_group['label'] ); ?></h2>
						<?php if ( $clc_group['url'] ) : ?>
							<a class="button ghost" href="<?php echo esc_url( $clc_group['url'] ); ?>"><?php esc_html_e( 'Full issue (PDF)', 'clc' ); ?><span class="screen-reader-text">, <?php echo esc_html( $clc_group['label'] ); ?></span></a>
						<?php endif; ?>
					</div>
					<?php if ( $clc_group['articles'] ) : ?>
						<ul class="cl-articles">
							<?php foreach ( $clc_group['articles'] as $clc_article ) : ?>
								<li><a href="<?php echo esc_url( get_permalink( $clc_article['id'] ) ); ?>"><?php echo esc_html( wp_strip_all_tags( $clc_article['title'] ) ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php elseif ( $clc_group['url'] ) : ?>
						<p class="cl-pdf-only"><?php esc_html_e( 'This issue is available as a PDF file only.', 'clc' ); ?></p>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
		<?php else : ?>
			<?php if ( $clc_asked ) : ?>
				<p class="cl-notice">
					<?php
					/* translators: %d: year. */
					printf( esc_html__( 'Nothing from %d is in the library yet. Choose another year below.', 'clc' ), (int) $clc_asked );
					?>
				</p>
			<?php endif; ?>
			<?php foreach ( $clc_decades as $clc_decade => $clc_list ) : ?>
				<section class="cl-decade" id="d<?php echo (int) $clc_decade; ?>">
					<div class="cl-decade-head">
						<h2><?php echo (int) $clc_decade; ?>s</h2>
						<?php if ( isset( $clc_decade_pages[ $clc_decade ] ) ) : ?>
							<a class="more" href="<?php echo esc_url( get_permalink( $clc_decade_pages[ $clc_decade ] ) ); ?>"><?php esc_html_e( 'Contents of every issue', 'clc' ); ?></a>
						<?php endif; ?>
					</div>
					<ul class="cl-years">
						<?php foreach ( $clc_list as $clc_y => $clc_counts ) : ?>
							<li>
								<a href="<?php echo esc_url( clc_cl_url( $clc_y ) ); ?>">
									<span class="y"><?php echo (int) $clc_y; ?></span>
									<span class="c">
										<?php
										$clc_bits = array();
										if ( $clc_counts['issues'] ) {
											/* translators: %d: number of issues. */
											$clc_bits[] = sprintf( _n( '%d issue', '%d issues', $clc_counts['issues'], 'clc' ), $clc_counts['issues'] );
										}
										if ( $clc_counts['articles'] ) {
											/* translators: %d: number of articles. */
											$clc_bits[] = sprintf( _n( '%d article', '%d articles', $clc_counts['articles'], 'clc' ), $clc_counts['articles'] );
										}
										echo esc_html( implode( ' · ', $clc_bits ) );
										?>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
