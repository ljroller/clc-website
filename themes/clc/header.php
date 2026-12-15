<?php
/**
 * Site header: emblem and name, church-year line, search, member sign-in link, main menu.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'clc' ); ?></a>

<header class="site-header">
	<div class="wrap masthead">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php clc_emblem(); ?>
			<span class="brand-text">
				<span class="brand-name"><?php bloginfo( 'name' ); ?></span>
				<span class="brand-sub"><?php echo esc_html( clc_tagline() ); ?></span>
			</span>
		</a>
		<div class="masthead-aside">
			<?php $clc_line = clc_church_line(); ?>
			<?php if ( $clc_line ) : ?>
				<p class="church-day"><strong><?php echo esc_html( $clc_line['name'] ); ?></strong> <span><?php echo esc_html( $clc_line['date'] ); ?></span></p>
			<?php endif; ?>
			<?php get_search_form(); ?>
			<p class="account-links">
				<?php if ( is_user_logged_in() ) : ?>
					<?php if ( current_user_can( 'clc_manage_access_roles' ) || current_user_can( 'clc_assign_officers' ) ) : ?>
						<a href="<?php echo esc_url( home_url( '/manage/roles/' ) ); ?>"><?php esc_html_e( 'Officer roles', 'clc' ); ?></a>
						<span aria-hidden="true">&middot;</span>
					<?php endif; ?>
					<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Sign out', 'clc' ); ?></a>
				<?php else : ?>
					<a href="<?php echo esc_url( wp_login_url( home_url( add_query_arg( array() ) ) ) ); ?>"><?php esc_html_e( 'Member sign-in', 'clc' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<button class="menu-toggle" type="button" aria-controls="site-nav" aria-expanded="false"><?php esc_html_e( 'Menu', 'clc' ); ?></button>
	</div>
	<nav id="site-nav" class="nav" aria-label="<?php esc_attr_e( 'Main', 'clc' ); ?>">
		<div class="wrap"><?php clc_primary_menu(); ?></div>
	</nav>
</header>
