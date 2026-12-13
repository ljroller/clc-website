<?php
/**
 * /church-year/: devotions by the weeks of the church year (task 3.3). Routed by inc/devotions.php.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$clc_weeks   = clc_cy_weeks();
$clc_today   = clc_cy_day_term();
$clc_this_wk = $clc_today ? (int) $clc_today->parent : 0;
$clc_season  = '';
?>
<main id="main">
	<header class="listing-head">
		<div class="wrap narrow">
			<?php clc_breadcrumbs(); ?>
			<p class="eyebrow"><a href="<?php echo esc_url( get_term_link( CLC_DEVOTIONS_CAT, 'category' ) ); ?>"><?php esc_html_e( 'Daily Devotions', 'clc' ); ?></a></p>
			<h1><?php esc_html_e( 'The Church Year', 'clc' ); ?></h1>
			<p class="lede"><?php esc_html_e( 'The daily devotions arranged by the weeks of the church year, from Advent to the last Sunday after Trinity. Each week begins on Sunday.', 'clc' ); ?></p>
			<p><a class="button" href="<?php echo esc_url( home_url( '/today/' ) ); ?>"><?php esc_html_e( 'Read today’s devotion', 'clc' ); ?></a></p>
		</div>
	</header>

	<div class="wrap narrow cy-browse">
		<?php foreach ( $clc_weeks as $clc_week ) : ?>
			<?php
			if ( ! $clc_week['days'] ) {
				continue;
			}
			$clc_s = clc_cy_season( $clc_week['order'] );
			if ( $clc_s !== $clc_season ) {
				if ( '' !== $clc_season ) {
					echo '</ol></section>';
				}
				$clc_season = $clc_s;
				echo '<section class="cy-season"><h2>' . esc_html( $clc_s ) . '</h2><ol class="cy-weeks">';
			}
			$clc_current = $clc_this_wk === $clc_week['id'];
			?>
			<li class="cy-week<?php echo $clc_current ? ' is-current' : ''; ?>">
				<h3><a href="<?php echo esc_url( get_term_link( $clc_week['id'], 'church_year' ) ); ?>"><?php echo esc_html( $clc_week['name'] ); ?></a>
					<?php if ( $clc_current ) : ?>
						<span class="badge"><?php esc_html_e( 'This week', 'clc' ); ?></span>
					<?php endif; ?>
				</h3>
				<ul class="cy-days">
					<?php foreach ( $clc_week['days'] as $clc_day ) : ?>
						<?php if ( $clc_day['count'] > 0 ) : ?>
							<li<?php echo ( $clc_today && (int) $clc_today->term_id === $clc_day['id'] ) ? ' class="is-today"' : ''; ?>><a href="<?php echo esc_url( get_term_link( $clc_day['id'], 'church_year' ) ); ?>"><?php echo esc_html( $clc_day['label'] ); ?></a></li>
						<?php else : ?>
							<li class="none"><?php echo esc_html( $clc_day['label'] ); ?></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			</li>
		<?php endforeach; ?>
		<?php if ( '' !== $clc_season ) : ?>
			</ol></section>
		<?php else : ?>
			<p class="empty"><?php esc_html_e( 'The church year index is empty.', 'clc' ); ?></p>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
