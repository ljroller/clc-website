<?php
/**
 * Not found.
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header(); ?>
<div id="content-outer">
<div id="content-full" class="grid col-940" role="main">
	<?php clc_classic_breadcrumbs(); ?>
	<div id="post-0" class="error404">
		<div class="post-entry">
			<h1 class="title-404"><?php esc_html_e( '404 &#8212; Fancy meeting you here!', 'clc-classic' ); ?></h1>
			<p><?php esc_html_e( 'Don\'t panic, we\'ll get through this together. Let\'s explore our options here.', 'clc-classic' ); ?></p>
			<h6><?php esc_html_e( 'You can return', 'clc-classic' ); ?> <a href="<?php echo esc_url( home_url( '/' ) ); ?>">&#8592; <?php esc_html_e( 'Home', 'clc-classic' ); ?></a> <?php esc_html_e( 'or search for the page you were looking for.', 'clc-classic' ); ?></h6>
			<?php get_search_form(); ?>
		</div><!-- end of .post-entry -->
	</div><!-- end of #post-0 -->
</div><!-- end of #content-full -->
</div>
<?php get_footer(); ?>
