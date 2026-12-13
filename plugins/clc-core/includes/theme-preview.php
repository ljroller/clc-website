<?php
/**
 * Private theme preview: lets reviewers see an installed but inactive theme without switching the site.
 *
 * Visit any address with ?clc_preview=<key> to see the preview theme; a cookie keeps it for that browser
 * (?clc_preview=off ends it). The key and theme come from the options "clc_core_preview_key" and
 * "clc_core_preview_theme". Without a key set, the feature is off. Pages are marked noindex and not cached.
 *
 * @package CLC_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLC_CORE_PREVIEW_COOKIE = 'clc_preview';

/**
 * The theme to preview for this request, or '' when not previewing.
 *
 * @return string
 */
function clc_core_preview_theme() {
	static $theme = null;
	if ( null !== $theme ) {
		return $theme;
	}
	$theme = '';
	$key   = (string) get_option( 'clc_core_preview_key', '' );
	$slug  = (string) get_option( 'clc_core_preview_theme', '' );
	if ( strlen( $key ) < 20 || '' === $slug || is_admin() ) {
		return $theme;
	}
	$given = isset( $_GET['clc_preview'] ) ? sanitize_text_field( wp_unslash( $_GET['clc_preview'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview switch.
	if ( 'off' === $given ) {
		setcookie( CLC_CORE_PREVIEW_COOKIE, '', time() - 3600, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		return $theme;
	}
	$cookie = isset( $_COOKIE[ CLC_CORE_PREVIEW_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ CLC_CORE_PREVIEW_COOKIE ] ) ) : '';
	if ( '' !== $given && hash_equals( $key, $given ) ) {
		setcookie( CLC_CORE_PREVIEW_COOKIE, $given, time() + DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
	} elseif ( '' === $cookie || ! hash_equals( $key, $cookie ) ) {
		return $theme;
	}
	$candidate = wp_get_theme( $slug );
	if ( $candidate->exists() && ! $candidate->errors() ) {
		$theme = $slug;
	}
	return $theme;
}

add_filter( 'stylesheet', 'clc_core_preview_stylesheet' );
add_filter( 'template', 'clc_core_preview_template' );

/**
 * Swap the stylesheet (child or standalone theme folder).
 *
 * @param string $value Current stylesheet.
 * @return string
 */
function clc_core_preview_stylesheet( $value ) {
	$theme = clc_core_preview_theme();
	return $theme ? $theme : $value;
}

/**
 * Swap the template (parent theme folder).
 *
 * @param string $value Current template.
 * @return string
 */
function clc_core_preview_template( $value ) {
	$theme = clc_core_preview_theme();
	if ( ! $theme ) {
		return $value;
	}
	$t = wp_get_theme( $theme );
	return $t->get_template();
}

add_action( 'send_headers', 'clc_core_preview_headers' );

/**
 * Previews are never cached or indexed.
 */
function clc_core_preview_headers() {
	if ( clc_core_preview_theme() ) {
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
	}
}
