<?php
/**
 * Pages: content with the right sidebar ("content-sidebar-page" layout).
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header(); ?>
<div id="content-outer">
<div id="content" class="grid col-620" role="main">

	<?php clc_classic_breadcrumbs(); ?>

	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<div id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<?php if ( is_front_page() ) : ?>
				<h1 class="entry-title post-title"><?php the_title(); ?></h1>
			<?php endif; ?>
			<div class="post-entry">
				<?php if ( ! is_front_page() ) : ?>
					<h1 class="entry-title post-title"><?php the_title(); ?></h1>
				<?php endif; ?>
				<?php the_content(); ?>
				<?php
				wp_link_pages(
					array(
						'before' => '<div class="pagination">' . __( 'Pages:', 'clc-classic' ),
						'after'  => '</div>',
					)
				);
				?>
			</div><!-- end of .post-entry -->
			<div class="post-edit"><?php edit_post_link( __( 'Edit', 'clc-classic' ) ); ?></div>
		</div><!-- end of #post-<?php the_ID(); ?> -->
	<?php endwhile; ?>

</div><!-- end of #content -->

<?php get_sidebar(); ?>
</div>
<?php get_footer(); ?>
