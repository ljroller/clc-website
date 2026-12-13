<?php
/**
 * Single posts: full width ("full-width-page" layout), no sidebar.
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header(); ?>
<div id="content-outer">
<div id="content" class="grid col-940" role="main">

	<?php clc_classic_breadcrumbs(); ?>

	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<div class="post-entry">
				<h1 class="entry-title post-title responsive"><?php the_title(); ?></h1>
				<div class="post-meta">
					<?php clc_classic_post_meta_single(); ?>
				</div><!-- end of .post-meta -->
				<div class="entry-content">
					<?php the_content(); ?>
					<?php
					wp_link_pages(
						array(
							'before' => '<div class="pagination">' . __( 'Pages:', 'clc-classic' ),
							'after'  => '</div>',
						)
					);
					?>
				</div>
			</div><!-- end of .post-entry -->

			<div class="navigation">
				<div class="previous"><?php previous_post_link( '&#8249; %link' ); ?></div>
				<div class="next"><?php next_post_link( '%link &#8250;' ); ?></div>
			</div><!-- end of .navigation -->

			<?php clc_classic_post_data(); ?>
			<div class="post-edit"><?php edit_post_link( __( 'Edit', 'clc-classic' ) ); ?></div>
		</article><!-- end of #post-<?php the_ID(); ?> -->
	<?php endwhile; ?>

</div><!-- end of #content -->
</div>
<?php get_footer(); ?>
