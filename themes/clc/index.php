<?php
/**
 * Listings: sections (categories), tags, Church Year, dates, authors, search results.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main">
	<header class="listing-head">
		<div class="wrap">
			<?php clc_breadcrumbs(); ?>
			<?php if ( is_search() ) : ?>
				<p class="eyebrow"><?php esc_html_e( 'Search', 'clc' ); ?></p>
				<h1>
					<?php
					/* translators: %s: search terms. */
					printf( esc_html__( 'Results for “%s”', 'clc' ), esc_html( get_search_query() ) );
					?>
				</h1>
			<?php elseif ( is_archive() ) : ?>
				<?php
				$clc_term = get_queried_object();
				$clc_kind = '';
				if ( is_category() ) {
					$clc_kind = __( 'Section', 'clc' );
				} elseif ( is_tag() ) {
					$clc_kind = __( 'Topic', 'clc' );
				} elseif ( is_tax( 'church_year' ) ) {
					$clc_kind = __( 'Church Year', 'clc' );
				}
				?>
				<?php if ( $clc_kind ) : ?>
					<p class="eyebrow"><?php echo esc_html( $clc_kind ); ?></p>
				<?php endif; ?>
				<h1><?php echo $clc_term instanceof WP_Term ? esc_html( clc_section_name( $clc_term ) ) : wp_kses_post( get_the_archive_title() ); ?></h1>
				<?php the_archive_description( '<div class="lede">', '</div>' ); ?>
				<?php if ( is_category( CLC_DEVOTIONS_CAT ) ) : ?>
					<p class="head-actions"><a class="button" href="<?php echo esc_url( home_url( '/today/' ) ); ?>"><?php esc_html_e( 'Read today’s devotion', 'clc' ); ?></a> <a class="button ghost" href="<?php echo esc_url( clc_cy_browse_url() ); ?>"><?php esc_html_e( 'Browse by church year', 'clc' ); ?></a></p>
				<?php endif; ?>
			<?php else : ?>
				<h1><?php esc_html_e( 'Latest', 'clc' ); ?></h1>
			<?php endif; ?>
		</div>
	</header>

	<div class="wrap listing">
		<?php if ( have_posts() ) : ?>
			<ol class="entries">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<li id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
						<?php if ( ! is_category() ) : ?>
							<?php clc_post_eyebrow(); ?>
						<?php endif; ?>
						<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<?php clc_post_meta(); ?>
						<div class="summary"><?php the_excerpt(); ?></div>
					</li>
				<?php endwhile; ?>
			</ol>
			<?php
			the_posts_pagination(
				array(
					'mid_size'  => 1,
					'prev_text' => esc_html__( 'Newer', 'clc' ),
					'next_text' => esc_html__( 'Older', 'clc' ),
				)
			);
			?>
		<?php else : ?>
			<div class="empty">
				<p><?php esc_html_e( 'Nothing was found here. Try a different search:', 'clc' ); ?></p>
				<?php get_search_form(); ?>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
