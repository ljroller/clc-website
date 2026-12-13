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

$clc_devotion = get_posts(
	array(
		'cat'              => 16,
		'posts_per_page'   => 1,
		'post_status'      => 'publish',
		'suppress_filters' => false,
	)
);
$clc_devotion = $clc_devotion ? $clc_devotion[0] : null;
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
			<p class="eyebrow"><?php esc_html_e( 'Welcome to the Concordia Lutheran Conference', 'clc' ); ?></p>
			<h1><?php esc_html_e( 'A fellowship of congregations united in the truth of God’s Word', 'clc' ); ?></h1>
			<p><?php esc_html_e( 'Not just “conservative,” not just “confessional,” but orthodox in both doctrine and practice.', 'clc' ); ?></p>
			<p class="verse"><?php esc_html_e( '“If ye continue in My word, then are ye My disciples indeed.”', 'clc' ); ?> <cite><?php esc_html_e( 'John 8:31', 'clc' ); ?></cite></p>
		</div>
	</section>

	<section class="doors bibly_ignore" aria-label="<?php esc_attr_e( 'Start here', 'clc' ); ?>">
		<div class="wrap four">
			<article class="panel">
				<span class="num" aria-hidden="true">I</span>
				<h2><?php esc_html_e( 'Daily Devotion', 'clc' ); ?></h2>
				<p><?php esc_html_e( 'A short reading from God’s Word for every day of the church year.', 'clc' ); ?></p>
				<?php if ( $clc_devotion ) : ?>
					<div class="feature">
						<a class="t" href="<?php echo esc_url( get_permalink( $clc_devotion ) ); ?>"><?php echo esc_html( get_the_title( $clc_devotion ) ); ?></a>
						<?php if ( $clc_verse ) : ?>
							<p class="q">“<?php echo esc_html( $clc_verse['text'] ); ?>” <?php echo esc_html( $clc_verse['ref'] ); ?></p>
						<?php endif; ?>
						<small><?php echo esc_html( get_the_date( 'l, F j', $clc_devotion ) ); ?></small>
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
				__( 'Our confession of faith, drawn from Holy Scripture and the Lutheran Confessions.', 'clc' ),
				$clc_beliefs,
				get_permalink( 225 ),
				__( 'Doctrine & documents', 'clc' )
			);
			clc_door(
				'III',
				__( 'The Library', 'clc' ),
				__( 'Seventy years of writing for study and teaching.', 'clc' ),
				$clc_library,
				get_permalink( 231 ),
				__( 'Browse the library', 'clc' )
			);
			clc_door(
				'IV',
				__( 'Find a Congregation', 'clc' ),
				__( 'Worship with us. Our congregations, pastors and Conference officers.', 'clc' ),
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
