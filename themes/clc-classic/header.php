<?php
/**
 * Header: same structure as the old Responsive header.
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html class="no-js" <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>"/>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="profile" href="http://gmpg.org/xfn/11"/>
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<div id="container" class="hfeed">

	<div class="skip-container cf">
		<a class="skip-link screen-reader-text focusable" href="#content"><?php esc_html_e( '&darr; Skip to Main Content', 'clc-classic' ); ?></a>
	</div><!-- .skip-container -->
	<div id="header_section">
	<header id="header" role="banner" class="default">

		<?php
		if ( has_nav_menu( 'top-menu' ) ) {
			wp_nav_menu(
				array(
					'container'       => 'nav',
					'fallback_cb'     => false,
					'container_class' => 'top-menu-container',
					'container_id'    => 'top-menu-container',
					'menu_class'      => 'top-menu',
					'theme_location'  => 'top-menu',
				)
			);
		}
		?>

		<div id="content-outer" class="responsive-header">
			<div id="logo">
				<span class="site-name"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" title="<?php echo esc_attr( get_bloginfo( 'name', 'display' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></span>
			</div><!-- end of #logo -->
		</div>

		<div id="top-widget" class="top-widget">
			<?php $clc_next_service = clc_classic_next_service(); ?>
			<?php if ( $clc_next_service ) : ?>
				<div id="nextservicewidget-3" class="NextServiceWidget"><div class="widget-title"><h3><?php echo esc_html( $clc_next_service ); ?></h3></div></div>
			<?php endif; ?>
			<div id="search-5" class="widget_search"><?php get_search_form(); ?></div>
		</div><!-- end of #top-widget -->

		<?php clc_classic_main_nav(); ?>

	</header><!-- end of #header -->
	</div>

	<div id="wrapper" class="clearfix">
