<?php
/**
 * Subscribe strip and site footer.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$clc_devotions = get_term( 16, 'category' );
?>
<section class="subscribe" aria-labelledby="subscribe-title">
	<div class="wrap">
		<div>
			<h2 id="subscribe-title"><?php esc_html_e( 'Receive the daily devotion', 'clc' ); ?></h2>
			<p><?php esc_html_e( 'Each morning by text message. Free, and you can stop at any time.', 'clc' ); ?></p>
		</div>
		<a class="button light" href="https://mobile-text-alerts.com/clc"><?php esc_html_e( 'Subscribe', 'clc' ); ?></a>
	</div>
</section>

<footer class="site-footer bibly_ignore">
	<div class="wrap">
		<div class="cols">
			<div>
				<h2><?php bloginfo( 'name' ); ?></h2>
				<p><?php esc_html_e( 'An organization of local congregations bound together in God-pleasing fellowship, in complete unity of faith and confession.', 'clc' ); ?></p>
				<p class="motto"><?php esc_html_e( '“Sanctify them through Thy truth: Thy word is truth.” John 17:17', 'clc' ); ?></p>
			</div>
			<div>
				<h2><?php esc_html_e( 'Read', 'clc' ); ?></h2>
				<ul>
					<?php if ( $clc_devotions instanceof WP_Term ) : ?>
						<li><a href="<?php echo esc_url( get_term_link( $clc_devotions ) ); ?>"><?php esc_html_e( 'Daily Devotions', 'clc' ); ?></a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( home_url( '/2016/05/02/morning-evening-prayer/' ) ); ?>"><?php esc_html_e( 'Morning & Evening Prayer', 'clc' ); ?></a></li>
					<li><a href="<?php echo esc_url( get_permalink( 231 ) ); ?>"><?php esc_html_e( 'The Concordia Lutheran', 'clc' ); ?></a></li>
					<li><a href="<?php echo esc_url( get_term_link( 338, 'category' ) ); ?>"><?php esc_html_e( 'Doctrinal Outlines', 'clc' ); ?></a></li>
				</ul>
			</div>
			<div>
				<h2><?php esc_html_e( 'Learn', 'clc' ); ?></h2>
				<ul>
					<li><a href="<?php echo esc_url( get_permalink( 225 ) ); ?>"><?php esc_html_e( 'What We Believe', 'clc' ); ?></a></li>
					<li><a href="<?php echo esc_url( get_permalink( 4 ) ); ?>"><?php esc_html_e( 'Constitution', 'clc' ); ?></a></li>
					<li><a href="<?php echo esc_url( get_permalink( 226 ) ); ?>"><?php esc_html_e( 'History', 'clc' ); ?></a></li>
					<li><a href="<?php echo esc_url( get_permalink( 228 ) ); ?>"><?php esc_html_e( 'Seminary', 'clc' ); ?></a></li>
				</ul>
			</div>
			<div>
				<h2><?php esc_html_e( 'Connect', 'clc' ); ?></h2>
				<ul>
					<li><a href="<?php echo esc_url( get_permalink( 227 ) ); ?>"><?php esc_html_e( 'Find a Congregation', 'clc' ); ?></a></li>
					<li><a href="<?php echo esc_url( get_permalink( 229 ) ); ?>"><?php esc_html_e( 'Publishing House', 'clc' ); ?></a></li>
					<li><a href="https://www.facebook.com/concordialutheranconference"><?php esc_html_e( 'Facebook', 'clc' ); ?></a></li>
				</ul>
			</div>
		</div>
		<p class="legal">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php esc_html_e( 'Concordia Lutheran Conference', 'clc' ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
