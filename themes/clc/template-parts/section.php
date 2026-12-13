<?php
/**
 * A document section's page: its papers by title, then related papers whose home is another section.
 * A section with a single paper (Congregations) shows that paper in full.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$clc_term    = get_queried_object();
$clc_entries = clc_section_entries( $clc_term->term_id );
$clc_desc    = trim( wp_strip_all_tags( term_description( $clc_term ) ) );
$clc_intro   = clc_section_intro( $clc_term );
$clc_single  = 1 === count( $clc_entries['own'] ) && ! $clc_entries['related'] ? $clc_entries['own'][0] : null;
?>
<main id="main">
	<header class="listing-head">
		<div class="wrap narrow">
			<?php clc_breadcrumbs(); ?>
			<p class="eyebrow"><?php esc_html_e( 'Section', 'clc' ); ?></p>
			<h1><?php echo esc_html( clc_section_name( $clc_term ) ); ?></h1>
			<?php if ( $clc_intro ) : ?>
				<p class="lede"><?php echo esc_html( $clc_intro ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( $clc_single ) : ?>
		<?php
		$clc_post = get_post( $clc_single['id'] );
		setup_postdata( $GLOBALS['post'] = $clc_post ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- needed for the_content filters.
		?>
		<article class="wrap narrow entry-content section-single">
			<h2><?php echo esc_html( $clc_single['title'] ); ?></h2>
			<?php the_content(); ?>
		</article>
		<?php wp_reset_postdata(); ?>
	<?php else : ?>
		<div class="wrap narrow section-body">
			<?php if ( $clc_entries['own'] ) : ?>
				<ol class="papers">
					<?php
					foreach ( $clc_entries['own'] as $clc_item ) {
						clc_section_entry( $clc_item );
					}
					?>
				</ol>
			<?php else : ?>
				<p class="empty"><?php esc_html_e( 'Nothing has been published in this section yet.', 'clc' ); ?></p>
			<?php endif; ?>

			<?php if ( $clc_entries['related'] ) : ?>
				<section class="papers-related">
					<h2><?php esc_html_e( 'Also in this section', 'clc' ); ?></h2>
					<ol class="papers compact">
						<?php
						foreach ( $clc_entries['related'] as $clc_item ) {
							clc_section_entry( $clc_item, true );
						}
						?>
					</ol>
				</section>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</main>
