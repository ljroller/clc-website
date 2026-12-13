<?php
/**
 * Pages.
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
					<h1><?php the_title(); ?></h1>
				</div>
			</header>
			<div class="wrap narrow entry-content">
				<?php the_content(); ?>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
