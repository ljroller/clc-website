<?php
/**
 * Not found.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main">
	<header class="listing-head">
		<div class="wrap narrow">
			<?php clc_breadcrumbs(); ?>
			<p class="eyebrow"><?php esc_html_e( 'Page not found', 'clc' ); ?></p>
			<h1><?php esc_html_e( 'We could not find that page', 'clc' ); ?></h1>
			<p class="lede"><?php esc_html_e( 'It may have moved when the site was reorganised. Try searching, or start from the home page.', 'clc' ); ?></p>
			<?php get_search_form(); ?>
			<p><a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the home page', 'clc' ); ?></a></p>
		</div>
	</header>
</main>
<?php
get_footer();
