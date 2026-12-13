<?php
/**
 * The Lutheran Hymnal: hymns by number (category 362).
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$clc_term  = get_queried_object();
$clc_items = clc_hymn_items();
$clc_hymns = $clc_items['hymns'];
?>
<main id="main">
	<header class="listing-head">
		<div class="wrap narrow">
			<?php clc_breadcrumbs(); ?>
			<p class="eyebrow"><?php esc_html_e( 'The Library', 'clc' ); ?></p>
			<h1><?php echo esc_html( clc_section_name( $clc_term ) ); ?></h1>
			<p class="lede"><?php echo esc_html( clc_section_intro( $clc_term ) ); ?></p>
			<?php if ( $clc_items['other'] ) : ?>
				<ul class="hymnal-intro">
					<?php foreach ( $clc_items['other'] as $clc_item ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $clc_item['id'] ) ); ?>"><?php echo esc_html( $clc_item['title'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</header>

	<div class="wrap narrow book-toc hymnal">
		<?php if ( $clc_hymns ) : ?>
			<p class="hymnal-count">
				<?php
				/* translators: 1: number of hymns, 2: lowest hymn number, 3: highest hymn number. */
				printf( esc_html__( '%1$d hymns so far, numbers %2$d to %3$d.', 'clc' ), count( $clc_hymns ), (int) $clc_hymns[0]['num'], (int) $clc_hymns[ count( $clc_hymns ) - 1 ]['num'] );
				?>
			</p>
			<ol>
				<?php foreach ( $clc_hymns as $clc_item ) : ?>
					<li value="<?php echo (int) $clc_item['num']; ?>"><a href="<?php echo esc_url( get_permalink( $clc_item['id'] ) ); ?>"><?php echo esc_html( $clc_item['title'] ); ?></a></li>
				<?php endforeach; ?>
			</ol>
		<?php else : ?>
			<p class="empty"><?php esc_html_e( 'No hymns have been published yet.', 'clc' ); ?></p>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
