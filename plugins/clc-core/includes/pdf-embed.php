<?php
/**
 * Stand-in for the old "PDF.js Shortcode" plugin, so posts that still contain
 * [pdfjs-shortcode ...]https://.../file.pdf[/pdfjs-shortcode] keep showing the PDF.
 *
 * Shows the PDF in the browser's own viewer with a download link underneath.
 *
 * @package CLC_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'clc_core_register_pdf_shortcodes' );

/**
 * Register the shortcode names the old plugin used.
 */
function clc_core_register_pdf_shortcodes() {
	if ( ! shortcode_exists( 'pdfjs-shortcode' ) ) {
		add_shortcode( 'pdfjs-shortcode', 'clc_core_pdf_shortcode' );
	}
	if ( ! shortcode_exists( 'pdfjs-viewer' ) ) {
		add_shortcode( 'pdfjs-viewer', 'clc_core_pdf_shortcode' );
	}
}

/**
 * Render the embed.
 *
 * @param array|string $atts    Attributes (pdf_height, pdf_download, url).
 * @param string|null  $content Enclosed PDF address.
 * @return string
 */
function clc_core_pdf_shortcode( $atts, $content = null ) {
	$atts = shortcode_atts(
		array(
			'url'          => '',
			'pdf_height'   => '700px',
			'viewer_height' => '',
			'pdf_download' => 'true',
			'download'     => '',
		),
		(array) $atts
	);
	$url = trim( wp_strip_all_tags( (string) ( $content ? $content : $atts['url'] ) ) );
	if ( ! $url || ! preg_match( '#\.pdf(\?.*)?$#i', $url ) ) {
		return '';
	}
	$height = $atts['viewer_height'] ? $atts['viewer_height'] : $atts['pdf_height'];
	if ( ! preg_match( '/^\d+(px|vh|%)?$/', $height ) ) {
		$height = '700px';
	}
	if ( ctype_digit( $height ) ) {
		$height .= 'px';
	}
	$download = '' !== $atts['download'] ? $atts['download'] : $atts['pdf_download'];
	$name     = wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );

	$html  = '<div class="clc-pdf">';
	$html .= '<object data="' . esc_url( $url ) . '" type="application/pdf" width="100%" style="height:' . esc_attr( $height ) . ';min-height:320px">';
	$html .= '<p><a href="' . esc_url( $url ) . '">' . esc_html( sprintf( /* translators: %s: file name. */ __( 'Open %s', 'clc-core' ), $name ) ) . '</a></p>';
	$html .= '</object>';
	if ( 'false' !== strtolower( (string) $download ) ) {
		$html .= '<p class="clc-pdf-download"><a href="' . esc_url( $url ) . '" download>' . esc_html__( 'Download PDF', 'clc-core' ) . '</a></p>';
	}
	return $html . '</div>';
}
