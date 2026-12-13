<?php
/**
 * Archives, search results and any other listing: full width with excerpts.
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$clc_container_id = is_search() ? 'content-search' : 'content-archive';

get_header(); ?>
<div id="content-outer">
<div id="<?php echo esc_attr( $clc_container_id ); ?>" class="grid col-940">

	<?php clc_classic_breadcrumbs(); ?>

	<?php if ( is_category() || is_tag() || is_author() || is_date() ) : ?>
		<?php the_archive_title( '<h6 class="title-archive">', '</h6>' ); ?>
		<?php the_archive_description( '<div class="taxonomy-description">', '</div>' ); ?>
	<?php elseif ( is_search() ) : ?>
		<h6 class="title-search-results">
			<?php
			/* translators: %s: search terms. */
			printf( esc_html__( 'Search results for: %s', 'clc-classic' ), '<span>' . esc_html( get_search_query() ) . '</span>' );
			?>
		</h6>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<div id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<h2 class="entry-title post-title"><a href="<?php the_permalink(); ?>" rel="bookmark"><?php the_title(); ?></a></h2>
				<div class="post-meta">
					<?php clc_classic_post_meta_archive(); ?>
				</div><!-- end of .post-meta -->
				<div class="post-entry">
					<?php if ( has_post_thumbnail() ) : ?>
						<a href="<?php the_permalink(); ?>" title="<?php the_title_attribute(); ?>"><?php the_post_thumbnail( 'thumbnail', array( 'class' => 'alignleft' ) ); ?></a>
					<?php endif; ?>
					<?php the_excerpt(); ?>
				</div><!-- end of .post-entry -->
				<?php clc_classic_post_data(); ?>
				<div class="post-edit"><?php edit_post_link( __( 'Edit', 'clc-classic' ) ); ?></div>
			</div><!-- end of #post-<?php the_ID(); ?> -->
		<?php endwhile; ?>

		<?php if ( $wp_query->max_num_pages > 1 ) : ?>
			<div class="navigation">
				<div class="previous"><?php next_posts_link( __( '&#8249; Older posts', 'clc-classic' ) ); ?></div>
				<div class="next"><?php previous_posts_link( __( 'Newer posts &#8250;', 'clc-classic' ) ); ?></div>
			</div><!-- end of .navigation -->
		<?php endif; ?>

	<?php else : ?>
		<h1 class="title-404"><?php esc_html_e( 'Nothing found', 'clc-classic' ); ?></h1>
		<p><?php esc_html_e( 'Sorry, nothing matched. Please try another search.', 'clc-classic' ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>

</div><!-- end of #<?php echo esc_attr( $clc_container_id ); ?> -->
</div>
<?php get_footer(); ?>
