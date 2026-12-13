<?php
/**
 * Outlines of Doctrinal Theology: the book's contents page (category 338).
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$clc_items = clc_outline_items();
$clc_front = array_filter( $clc_items, static fn( $i ) => $i['front'] );
$clc_parts = array();
foreach ( $clc_items as $clc_item ) {
	if ( ! $clc_item['front'] ) {
		$clc_parts[ $clc_item['part'] ? $clc_item['part'] : '' ][] = $clc_item;
	}
}
$clc_first = $clc_items ? $clc_items[0] : null;
?>
<main id="main">
	<header class="listing-head">
		<div class="wrap narrow">
			<?php clc_breadcrumbs(); ?>
			<p class="eyebrow"><?php esc_html_e( 'The Library', 'clc' ); ?></p>
			<h1><?php esc_html_e( 'Outlines of Doctrinal Theology', 'clc' ); ?></h1>
			<p class="lede"><?php esc_html_e( 'A. L. Graebner’s outline of Christian doctrine, first published in 1898, in 185 short chapters.', 'clc' ); ?></p>
			<?php if ( $clc_first ) : ?>
				<p><a class="button" href="<?php echo esc_url( get_permalink( $clc_first['id'] ) ); ?>"><?php esc_html_e( 'Start reading', 'clc' ); ?></a></p>
			<?php endif; ?>
		</div>
	</header>

	<div class="wrap narrow book-toc">
		<?php if ( $clc_front ) : ?>
			<ul class="front-matter">
				<?php foreach ( $clc_front as $clc_item ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $clc_item['id'] ) ); ?>"><?php echo esc_html( $clc_item['title'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php foreach ( $clc_parts as $clc_part => $clc_chapters ) : ?>
			<section class="part">
				<?php if ( $clc_part ) : ?>
					<h2><?php echo esc_html( clc_outline_part_name( $clc_part ) ); ?></h2>
				<?php endif; ?>
				<ol>
					<?php foreach ( $clc_chapters as $clc_item ) : ?>
						<li value="<?php echo (int) $clc_item['num']; ?>"><a href="<?php echo esc_url( get_permalink( $clc_item['id'] ) ); ?>"><?php echo esc_html( $clc_item['title'] ); ?></a></li>
					<?php endforeach; ?>
				</ol>
			</section>
		<?php endforeach; ?>
	</div>
</main>
<?php
get_footer();
