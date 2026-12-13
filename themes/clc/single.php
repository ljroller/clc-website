<?php
/**
 * Single post: a calm reading page.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'reading' ); ?>>
			<header class="reading-head">
				<div class="wrap narrow">
					<?php clc_breadcrumbs(); ?>
					<?php clc_post_eyebrow(); ?>
					<h1><?php the_title(); ?></h1>
					<?php clc_post_meta(); ?>
				</div>
			</header>
			<div class="wrap narrow entry-content">
				<?php the_content(); ?>
				<?php
				wp_link_pages(
					array(
						'before' => '<nav class="page-links">' . esc_html__( 'Pages:', 'clc' ),
						'after'  => '</nav>',
					)
				);
				?>
			</div>
			<footer class="wrap narrow reading-foot">
				<?php
				$clc_tags = get_the_tag_list( '<p class="tags"><span>' . esc_html__( 'Topics:', 'clc' ) . '</span> ', ', ', '</p>' );
				if ( $clc_tags && ! is_wp_error( $clc_tags ) ) {
					echo wp_kses_post( $clc_tags );
				}
				the_post_navigation(
					array(
						'prev_text'    => '<span class="label">' . esc_html__( 'Previous', 'clc' ) . '</span> %title',
						'next_text'    => '<span class="label">' . esc_html__( 'Next', 'clc' ) . '</span> %title',
						'in_same_term' => (bool) clc_post_section(),
						'taxonomy'     => 'category',
					)
				);
				?>
			</footer>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
