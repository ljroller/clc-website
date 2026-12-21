<?php
/**
 * CLC theme setup.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The version in style.css, so assets get a new address whenever the theme is released.
define( 'CLC_VERSION', (string) wp_get_theme( 'clc' )->get( 'Version' ) );

require_once get_template_directory() . '/inc/church-year.php';
require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/outlines.php';
require_once get_template_directory() . '/inc/cl-library.php';
require_once get_template_directory() . '/inc/search.php';
require_once get_template_directory() . '/inc/sections.php';
require_once get_template_directory() . '/inc/devotions.php';
require_once get_template_directory() . '/inc/new-devotion.php';
require_once get_template_directory() . '/inc/home-areas.php';

add_action( 'after_setup_theme', 'clc_setup' );
/**
 * Theme supports and menu locations.
 */
function clc_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 128,
			'width'       => 128,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Main menu', 'clc' ),
			'footer'  => __( 'Footer links', 'clc' ),
		)
	);
}

add_action( 'wp_enqueue_scripts', 'clc_assets' );
/**
 * Fonts (self-hosted), main stylesheet, Bibly Bible-reference links.
 */
function clc_assets() {
	$uri = get_template_directory_uri() . '/assets';
	wp_enqueue_style( 'clc-fonts', $uri . '/css/fonts.css', array(), CLC_VERSION );
	wp_enqueue_style( 'clc-main', $uri . '/css/main.css', array( 'clc-fonts' ), CLC_VERSION );

	wp_enqueue_style( 'bibly', $uri . '/bibly/bibly.min.css', array(), CLC_VERSION );
	wp_enqueue_script( 'bibly', $uri . '/bibly/bibly.min.js', array(), CLC_VERSION, true );
	// Each verse reference opens the passage on the Blue Letter Bible (KJV), the owner's choice; the hover pop-up stays.
	wp_add_inline_script( 'bibly', "window.bibly = window.bibly || {}; bibly.startNodeId = ''; bibly.enablePopups = true; bibly.popupVersion = 'KJV'; bibly.linkVersion = 'KJV'; bibly.linkUrl = function (ref) { return 'https://www.blueletterbible.org/search/preSearch.cfm?Criteria=' + encodeURIComponent(ref) + '&t=KJV'; };", 'before' );

	wp_enqueue_script( 'clc-nav', $uri . '/js/nav.js', array(), CLC_VERSION, true );
	if ( is_singular() ) {
		wp_enqueue_script( 'clc-content', $uri . '/js/content.js', array(), CLC_VERSION, true );
	}
}

add_action( 'wp_head', 'clc_preload_fonts', 1 );
/**
 * Preload the two most used font files so text settles quickly.
 */
function clc_preload_fonts() {
	$uri = get_template_directory_uri() . '/assets/fonts/';
	foreach ( array( 'EBGaramond-normal-400_700-latin.woff2', 'SourceSans3-normal-600-latin.woff2' ) as $file ) {
		echo '<link rel="preload" href="' . esc_url( $uri . $file ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
}

add_filter( 'excerpt_length', 'clc_excerpt_length' );
/**
 * Excerpt length for listings.
 *
 * @return int
 */
function clc_excerpt_length() {
	return 45;
}

add_filter( 'excerpt_more', 'clc_excerpt_more' );
/**
 * Plain ellipsis; templates add their own "Continue reading" link.
 *
 * @return string
 */
function clc_excerpt_more() {
	return '&hellip;';
}

add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
