<?php
/**
 * Home page: welcome and the four equal doors (Daily Devotion, What We Believe, The Library,
 * Find a Congregation). Links are resolved at runtime so missing items are simply left out.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$clc_devotion = clc_today_devotion();
$clc_verse    = $clc_devotion ? clc_devotion_verse( $clc_devotion ) : null;

$clc_beliefs = clc_links(
	array(
		array( 'path' => '/2010/02/20/a-brief-sketch-of-the-doctrinal-position-of-the-concordia-lutheran-conference/', 'label' => __( 'A Brief Sketch of Our Doctrinal Position', 'clc' ) ),
		array( 'path' => '/2022/12/06/the-brief-statement-of-1932/', 'label' => __( 'Brief Statement of 1932', 'clc' ) ),
		array( 'path' => '/2010/02/20/constitution-of-the-concordia-lutheran-conference/', 'label' => __( 'Constitution of the Conference', 'clc' ) ),
		array( 'path' => '/2010/02/21/this-scriptural-position-we-still-hold/', 'label' => __( 'This Scriptural Position We Still Hold', 'clc' ) ),
	)
);
$clc_library = clc_links(
	array(
		array( 'page' => 231, 'label' => __( 'The Concordia Lutheran', 'clc' ), 'note' => __( 'issues from 1951 to today', 'clc' ) ),
		array( 'term' => 338, 'label' => __( 'Outlines of Doctrinal Theology', 'clc' ), 'note' => __( '185 chapters', 'clc' ) ),
		array( 'term' => 362, 'label' => __( 'The Lutheran Hymnal', 'clc' ), 'note' => __( '90 hymns', 'clc' ) ),
		array( 'term' => 20, 'label' => __( 'Essays and convention proceedings', 'clc' ) ),
	)
);
$clc_visit = clc_links(
	array(
		array( 'path' => '/2010/02/20/congregations-and-corporate-addresses/', 'label' => __( 'Congregations and addresses', 'clc' ) ),
		array( 'page' => 227, 'label' => __( 'Conference officers', 'clc' ) ),
		array( 'page' => 228, 'label' => __( 'Concordia Seminary', 'clc' ) ),
		array( 'page' => 229, 'label' => __( 'Publishing House', 'clc' ) ),
	)
);
?>
<main id="main">
	<section class="hero bibly_ignore">
		<div class="wrap">
			<p class="eyebrow"><?php echo esc_html( clc_home_text( 'hero_eyebrow' ) ); ?></p>
			<h1><?php echo esc_html( clc_home_text( 'hero_title' ) ); ?></h1>
			<p><?php echo esc_html( clc_home_text( 'hero_text' ) ); ?></p>
			<p class="verse"><?php echo esc_html( clc_home_text( 'hero_verse' ) ); ?> <cite><?php echo esc_html( clc_home_text( 'hero_ref' ) ); ?></cite></p>
		</div>
	</section>

	<?php $clc_notice = clc_home_text( 'notice' ); ?>
	<?php if ( '' !== $clc_notice ) : ?>
		<section class="home-notice" aria-label="<?php esc_attr_e( 'Notice', 'clc' ); ?>">
			<div class="wrap narrow"><p><?php echo wp_kses( nl2br( $clc_notice ), array( 'a' => array( 'href' => true ), 'strong' => array(), 'em' => array(), 'br' => array() ) ); ?></p></div>
		</section>
	<?php endif; ?>

	<section class="doors bibly_ignore" aria-label="<?php esc_attr_e( 'Start here', 'clc' ); ?>">
		<div class="wrap four">
			<article class="panel">
				<span class="num" aria-hidden="true">I</span>
				<h2><?php esc_html_e( 'Daily Devotion', 'clc' ); ?></h2>
				<p><?php echo esc_html( clc_home_text( 'door1_text' ) ); ?></p>
				<?php if ( $clc_devotion ) : ?>
					<div class="feature">
						<a class="t" href="<?php echo esc_url( get_permalink( $clc_devotion ) ); ?>"><?php echo esc_html( get_the_title( $clc_devotion ) ); ?></a>
						<?php if ( $clc_verse ) : ?>
							<p class="q">“<?php echo esc_html( $clc_verse['text'] ); ?>” <?php echo esc_html( $clc_verse['ref'] ); ?></p>
						<?php endif; ?>
						<small><?php echo esc_html( isset( $GLOBALS['clc_today_devotion_match'] ) && 'newest' !== $GLOBALS['clc_today_devotion_match'] ? wp_date( 'l, F j' ) : get_the_date( 'l, F j', $clc_devotion ) ); ?></small>
					</div>
				<?php endif; ?>
				<div class="foot">
					<?php if ( $clc_devotion ) : ?>
						<a class="button" href="<?php echo esc_url( get_permalink( $clc_devotion ) ); ?>"><?php esc_html_e( 'Read today’s devotion', 'clc' ); ?></a>
					<?php endif; ?>
					<a class="more" href="<?php echo esc_url( get_term_link( 16, 'category' ) ); ?>"><?php esc_html_e( 'Past devotions', 'clc' ); ?></a>
				</div>
			</article>

			<?php
			clc_door(
				'II',
				__( 'What We Believe', 'clc' ),
				clc_home_text( 'door2_text' ),
				$clc_beliefs,
				get_permalink( 225 ),
				__( 'Doctrine & documents', 'clc' )
			);
			clc_door(
				'III',
				__( 'The Library', 'clc' ),
				clc_home_text( 'door3_text' ),
				$clc_library,
				get_permalink( 231 ),
				__( 'Browse the library', 'clc' )
			);
			clc_door(
				'IV',
				__( 'Find a Congregation', 'clc' ),
				clc_home_text( 'door4_text' ),
				$clc_visit,
				get_permalink( 227 ),
				__( 'Directory', 'clc' )
			);
			?>
		</div>
	</section>
</main>
<?php
get_footer();
