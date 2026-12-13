<?php
/**
 * A Church Year week (its days and their devotions) or day (its devotions), task 3.3.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$clc_term  = get_queried_object();
$clc_is_wk = 0 === (int) $clc_term->parent;
$clc_week  = $clc_is_wk ? $clc_term : get_term( $clc_term->parent, 'church_year' );
?>
<main id="main">
	<header class="listing-head">
		<div class="wrap narrow">
			<?php clc_breadcrumbs(); ?>
			<p class="eyebrow">
				<a href="<?php echo esc_url( clc_cy_browse_url() ); ?>"><?php esc_html_e( 'The Church Year', 'clc' ); ?></a>
				<?php if ( ! $clc_is_wk && $clc_week instanceof WP_Term ) : ?>
					<span class="sep" aria-hidden="true">&middot;</span>
					<a href="<?php echo esc_url( get_term_link( $clc_week ) ); ?>"><?php echo esc_html( html_entity_decode( $clc_week->name, ENT_QUOTES, 'UTF-8' ) ); ?></a>
				<?php endif; ?>
			</p>
			<h1><?php echo esc_html( $clc_is_wk ? html_entity_decode( $clc_term->name, ENT_QUOTES, 'UTF-8' ) : clc_cy_day_label( $clc_term ) ); ?></h1>
			<?php the_archive_description( '<div class="lede">', '</div>' ); ?>
		</div>
	</header>

	<div class="wrap narrow cy-term">
		<?php if ( $clc_is_wk ) : ?>
			<?php
			$clc_days = array();
			foreach ( clc_cy_weeks() as $clc_w ) {
				if ( (int) $clc_w['id'] === (int) $clc_term->term_id ) {
					$clc_days = $clc_w['days'];
				}
			}
			?>
			<?php foreach ( $clc_days as $clc_day ) : ?>
				<section class="cy-day">
					<h2><a href="<?php echo esc_url( get_term_link( $clc_day['id'], 'church_year' ) ); ?>"><?php echo esc_html( $clc_day['label'] ); ?></a></h2>
					<?php $clc_posts = $clc_day['count'] ? clc_cy_devotions( $clc_day['id'] ) : array(); ?>
					<?php if ( $clc_posts ) : ?>
						<ol class="papers compact">
							<?php foreach ( $clc_posts as $clc_p ) : ?>
								<li class="paper"><h3><a href="<?php echo esc_url( get_permalink( $clc_p ) ); ?>"><?php echo esc_html( get_the_title( $clc_p ) ); ?></a></h3>
									<p class="paper-meta"><?php echo esc_html( get_the_date( 'F j, Y', $clc_p ) ); ?></p></li>
							<?php endforeach; ?>
						</ol>
					<?php else : ?>
						<p class="empty"><?php esc_html_e( 'No devotion yet.', 'clc' ); ?></p>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
			<?php
			$clc_all  = clc_cy_weeks();
			$clc_ids  = array_map( 'intval', array_column( $clc_all, 'id' ) );
			$clc_i    = array_search( (int) $clc_term->term_id, $clc_ids, true );
			$clc_prev = ( false !== $clc_i && $clc_i > 0 ) ? $clc_all[ $clc_i - 1 ] : null;
			$clc_next = ( false !== $clc_i && $clc_i < count( $clc_all ) - 1 ) ? $clc_all[ $clc_i + 1 ] : null;
			?>
			<nav class="book-nav" aria-label="<?php esc_attr_e( 'Weeks', 'clc' ); ?>">
				<div class="prev"><?php if ( $clc_prev ) : ?><a href="<?php echo esc_url( get_term_link( $clc_prev['id'], 'church_year' ) ); ?>" rel="prev"><span class="label"><?php esc_html_e( 'Previous week', 'clc' ); ?></span> <?php echo esc_html( $clc_prev['name'] ); ?></a><?php endif; ?></div>
				<div class="toc"><a href="<?php echo esc_url( clc_cy_browse_url() ); ?>"><?php esc_html_e( 'All weeks', 'clc' ); ?></a></div>
				<div class="next"><?php if ( $clc_next ) : ?><a href="<?php echo esc_url( get_term_link( $clc_next['id'], 'church_year' ) ); ?>" rel="next"><span class="label"><?php esc_html_e( 'Next week', 'clc' ); ?></span> <?php echo esc_html( $clc_next['name'] ); ?></a><?php endif; ?></div>
			</nav>
		<?php else : ?>
			<?php $clc_posts = clc_cy_devotions( $clc_term->term_id ); ?>
			<?php if ( $clc_posts ) : ?>
				<ol class="papers devotions">
					<?php
					foreach ( $clc_posts as $clc_p ) {
						clc_devotion_item( $clc_p );
					}
					?>
				</ol>
			<?php else : ?>
				<p class="empty"><?php esc_html_e( 'No devotion has been written for this day yet.', 'clc' ); ?></p>
			<?php endif; ?>
			<?php $clc_pos = clc_cy_day_position( $clc_term->term_id ); ?>
			<nav class="book-nav" aria-label="<?php esc_attr_e( 'Days', 'clc' ); ?>">
				<div class="prev"><?php if ( $clc_pos['prev'] ) : ?><a href="<?php echo esc_url( get_term_link( $clc_pos['prev']['id'], 'church_year' ) ); ?>" rel="prev"><span class="label"><?php esc_html_e( 'Previous day', 'clc' ); ?></span> <?php echo esc_html( $clc_pos['prev']['week'] . ', ' . $clc_pos['prev']['label'] ); ?></a><?php endif; ?></div>
				<div class="toc"><?php if ( $clc_week instanceof WP_Term ) : ?><a href="<?php echo esc_url( get_term_link( $clc_week ) ); ?>"><?php esc_html_e( 'This week', 'clc' ); ?></a><?php endif; ?></div>
				<div class="next"><?php if ( $clc_pos['next'] ) : ?><a href="<?php echo esc_url( get_term_link( $clc_pos['next']['id'], 'church_year' ) ); ?>" rel="next"><span class="label"><?php esc_html_e( 'Next day', 'clc' ); ?></span> <?php echo esc_html( $clc_pos['next']['week'] . ', ' . $clc_pos['next']['label'] ); ?></a><?php endif; ?></div>
			</nav>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
