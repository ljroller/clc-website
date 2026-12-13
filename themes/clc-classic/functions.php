<?php
/**
 * CLC Classic theme setup.
 *
 * Recreates the markup the Responsive 3.40 theme produced on concordialutheranconf.com
 * so the bundled original stylesheets render the site the same way.
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLC_CLASSIC_VERSION', '1.0.2' );

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/church-year.php';

add_action( 'after_setup_theme', 'clc_classic_setup' );
/**
 * Theme supports, menus.
 */
function clc_classic_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'custom-background',
		array(
			'default-color' => '6b97bf',
		)
	);

	register_nav_menus(
		array(
			'top-menu'    => __( 'Top Menu', 'clc-classic' ),
			'header-menu' => __( 'Header Menu', 'clc-classic' ),
			'footer-menu' => __( 'Footer Menu', 'clc-classic' ),
		)
	);
}

add_action( 'wp_enqueue_scripts', 'clc_classic_assets' );
/**
 * Styles and scripts: the original Responsive files plus site tweaks.
 */
function clc_classic_assets() {
	$uri = get_template_directory_uri() . '/assets';
	wp_enqueue_style( 'responsive-style', $uri . '/css/style.min.css', array(), '3.40' );
	wp_enqueue_style( 'responsive-customizer', $uri . '/css/responsive-customizer.css', array( 'responsive-style' ), CLC_CLASSIC_VERSION );
	wp_enqueue_style( 'responsive-media-queries', $uri . '/css/responsive.min.css', array( 'responsive-customizer' ), '3.40' );
	wp_enqueue_style( 'fontawesome-style', $uri . '/css/font-awesome.min.css', array(), '4.7.0' );
	wp_enqueue_style( 'clc-classic', $uri . '/css/clc.css', array( 'responsive-style' ), CLC_CLASSIC_VERSION );

	wp_enqueue_script( 'responsive-scripts', $uri . '/js/responsive-scripts.min.js', array(), '3.40', true );
	wp_add_inline_script( 'responsive-scripts', 'var responsives = {"break_point":"768"};', 'before' );

	// Bibly: turns Bible references into links with KJV pop-ups (was the "Bibly" plugin; script and styles only).
	wp_enqueue_style( 'bibly', $uri . '/bibly/bibly.min.css', array(), CLC_CLASSIC_VERSION );
	wp_enqueue_script( 'bibly', $uri . '/bibly/bibly.min.js', array(), CLC_CLASSIC_VERSION, true );
	wp_add_inline_script( 'bibly', "window.bibly = window.bibly || {}; bibly.startNodeId = ''; bibly.enablePopups = true; bibly.popupVersion = 'KJV'; bibly.linkVersion = 'KJV';", 'before' );
}

add_action( 'wp_head', 'clc_classic_js_class', 1 );
/**
 * The old theme relied on Modernizr swapping "no-js" for "js" on <html>.
 */
function clc_classic_js_class() {
	echo "<script>document.documentElement.className=document.documentElement.className.replace(/\\bno-js\\b/,'js');</script>\n";
}

add_filter( 'body_class', 'clc_classic_body_class' );
/**
 * Body classes the original stylesheet keys off.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function clc_classic_body_class( $classes ) {
	$classes[] = 'default-layout';
	$classes[] = 'responsive-mobile-fullscreen';
	return $classes;
}

add_filter( 'excerpt_length', 'clc_classic_excerpt_length' );
/**
 * Archive excerpts were 40 words.
 *
 * @return int
 */
function clc_classic_excerpt_length() {
	return 40;
}

add_filter( 'excerpt_more', 'clc_classic_excerpt_more' );
/**
 * Ellipsis plus the "Read More »" paragraph the old theme printed.
 *
 * @return string
 */
function clc_classic_excerpt_more() {
	if ( is_admin() ) {
		return '&hellip;';
	}
	return ' &hellip;</p><p class="read-more"> <a class="" href="' . esc_url( get_permalink() ) . '"> <span class="screen-reader-text">' . esc_html( get_the_title() ) . '</span> ' . esc_html__( 'Read More', 'clc-classic' ) . ' &raquo;</a>';
}
