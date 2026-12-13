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
					<?php if ( clc_is_outline() ) : ?>
						<?php $clc_pos = clc_outline_position( get_the_ID() ); ?>
						<p class="eyebrow"><a href="<?php echo esc_url( get_term_link( CLC_OUTLINES_CAT, 'category' ) ); ?>"><?php esc_html_e( 'Outlines of Doctrinal Theology', 'clc' ); ?></a>
							<?php if ( $clc_pos['item'] && ! $clc_pos['item']['front'] ) : ?>
								<span class="sep" aria-hidden="true">&middot;</span>
								<?php
								/* translators: 1: chapter number, 2: total chapters. */
								printf( esc_html__( 'Chapter %1$d of %2$d', 'clc' ), (int) $clc_pos['item']['num'], 185 );
								if ( $clc_pos['item']['part'] ) {
									echo ' <span class="sep" aria-hidden="true">&middot;</span> ' . esc_html( clc_outline_part_name( $clc_pos['item']['part'] ) );
								}
								?>
							<?php endif; ?>
						</p>
						<h1><?php echo esc_html( $clc_pos['item'] ? $clc_pos['item']['title'] : get_the_title() ); ?></h1>
					<?php elseif ( clc_is_hymn() ) : ?>
						<?php $clc_hymn = clc_hymn_parse_title( get_post_field( 'post_title', get_the_ID() ) ); ?>
						<p class="eyebrow"><a href="<?php echo esc_url( get_term_link( CLC_HYMNAL_CAT, 'category' ) ); ?>"><?php esc_html_e( 'The Lutheran Hymnal', 'clc' ); ?></a>
							<span class="sep" aria-hidden="true">&middot;</span>
							<?php
							/* translators: %d: hymn number. */
							printf( esc_html__( 'Hymn %d', 'clc' ), (int) $clc_hymn['num'] );
							?>
						</p>
						<h1><?php echo esc_html( $clc_hymn['title'] ); ?></h1>
					<?php elseif ( clc_is_devotion() ) : ?>
						<?php $clc_day = clc_devotion_day( get_the_ID() ); ?>
						<p class="eyebrow"><a href="<?php echo esc_url( get_term_link( CLC_DEVOTIONS_CAT, 'category' ) ); ?>"><?php esc_html_e( 'Daily Devotion', 'clc' ); ?></a>
							<?php if ( $clc_day ) : ?>
								<span class="sep" aria-hidden="true">&middot;</span>
								<a href="<?php echo esc_url( get_term_link( $clc_day ) ); ?>"><?php echo esc_html( html_entity_decode( $clc_day->name, ENT_QUOTES, 'UTF-8' ) ); ?></a>
							<?php endif; ?>
						</p>
						<h1><?php the_title(); ?></h1>
						<?php clc_post_meta(); ?>
					<?php else : ?>
						<?php clc_post_eyebrow(); ?>
						<h1><?php the_title(); ?></h1>
						<?php clc_post_meta(); ?>
						<?php clc_cl_from_line(); ?>
					<?php endif; ?>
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
				if ( clc_is_devotion() ) {
					clc_devotion_more( get_the_ID() );
				}
				if ( clc_is_outline() ) {
					clc_outline_nav( get_the_ID() );
				} elseif ( clc_is_hymn() ) {
					clc_hymn_nav( get_the_ID() );
				} elseif ( ! ( clc_is_devotion() && clc_devotion_nav( get_the_ID() ) ) ) {
					the_post_navigation(
					array(
						'prev_text'    => '<span class="label">' . esc_html__( 'Previous', 'clc' ) . '</span> %title',
						'next_text'    => '<span class="label">' . esc_html__( 'Next', 'clc' ) . '</span> %title',
						'in_same_term' => (bool) clc_post_section(),
						'taxonomy'     => 'category',
						)
					);
				}
				?>
			</footer>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
