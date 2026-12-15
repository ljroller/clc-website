<?php
/**
 * Pure decisions for the Manage area, with no WordPress calls, so tests/php/clc-manage/run.php can check them:
 * how a post's parts (picture, opening verse, file links, PDFs shown on the page) are written into its content and
 * read back for editing, which files may be uploaded, which address is which screen, and who keeps wp-admin.
 *
 * The parts are plain HTML with a class each (clc-m-picture, clc-m-verse, clc-m-files, clc-m-embed), so the theme,
 * search and the content filters see ordinary content, and posts written before the Manage area (which have none of
 * these classes) open with all their content in the text box.
 *
 * @package CLC_Manage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The Daily Devotions category (same id as the theme's CLC_DEVOTIONS_CAT). */
const CLC_MANAGE_DEVOTIONS_CAT = 16;

/** The Devotions tag every devotion carries. */
const CLC_MANAGE_DEVOTIONS_TAG = 330;

/** The Concordia Lutheran section: its posts carry clc_cl_year / clc_cl_month / clc_cl_kind. */
const CLC_MANAGE_CL_CAT = 342;

/** Uncategorized: never offered as a section. */
const CLC_MANAGE_UNCATEGORIZED = 1;

/**
 * The Manage area's tabs, in order: key => label.
 *
 * @return array<string,string>
 */
function clc_manage_tabs() {
	return array(
		'devotions' => 'Devotions',
		'posts'     => 'Posts',
		'files'     => 'Files',
		'pages'     => 'Pages',
		'roles'     => 'Roles',
	);
}

/**
 * Which tabs a person may open, from what they can do.
 *
 * @param array $can cap => bool for edit_posts, upload_files, edit_pages, roles (may open the Roles screen).
 * @return string[] Tab keys.
 */
function clc_manage_tabs_for( $can ) {
	$out = array();
	if ( ! empty( $can['edit_posts'] ) ) {
		$out[] = 'devotions';
		$out[] = 'posts';
	}
	if ( ! empty( $can['upload_files'] ) ) {
		$out[] = 'files';
	}
	if ( ! empty( $can['edit_pages'] ) ) {
		$out[] = 'pages';
	}
	if ( ! empty( $can['roles'] ) ) {
		$out[] = 'roles';
	}
	return $out;
}

/**
 * Only administrators (manage_options) keep wp-admin and the WordPress toolbar. Everyone else, writers and officers
 * included, works in the Manage area.
 *
 * @param bool $can_manage_options Holds manage_options.
 * @return bool
 */
function clc_manage_keeps_wp_admin( $can_manage_options ) {
	return (bool) $can_manage_options;
}

/**
 * Where someone who opens wp-admin without being an administrator is sent.
 *
 * @param bool   $has_tabs   May open at least one Manage tab.
 * @param string $manage_url The Manage area's address.
 * @param string $home_url   The home page.
 * @return string
 */
function clc_manage_admin_bounce( $has_tabs, $manage_url, $home_url ) {
	return $has_tabs ? (string) $manage_url : (string) $home_url;
}

/**
 * What a request path asks for: tab and item. Paths are relative to the site, without slashes at either end.
 *   manage                      -> home
 *   manage/devotions            -> devotions list;  manage/devotions/new -> new;  manage/devotions/123 -> edit 123
 *   manage/posts, manage/files, manage/pages (pages: no "new")
 * manage/roles belongs to the CLC Access plugin and is not matched here.
 *
 * @param string $path Request path.
 * @return array{tab:string,item:string}|null
 */
function clc_manage_parse_path( $path ) {
	$path = trim( strtolower( (string) $path ), '/' );
	if ( 'manage' === $path ) {
		return array(
			'tab'  => 'home',
			'item' => '',
		);
	}
	if ( ! preg_match( '#^manage/(devotions|posts|files|pages)(?:/(new|[1-9][0-9]{0,9}))?$#', $path, $m ) ) {
		return null;
	}
	$item = isset( $m[2] ) ? $m[2] : '';
	if ( 'new' === $item && ! in_array( $m[1], array( 'devotions', 'posts' ), true ) ) {
		return null;
	}
	if ( '' !== $item && 'files' === $m[1] ) {
		return null;
	}
	return array(
		'tab'  => $m[1],
		'item' => $item,
	);
}

/**
 * The files that may be uploaded: extension => MIME type.
 *
 * @return array<string,string>
 */
function clc_manage_upload_mimes() {
	return array(
		'pdf'          => 'application/pdf',
		'mp3'          => 'audio/mpeg',
		'm4a'          => 'audio/mp4',
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'gif'          => 'image/gif',
		'webp'         => 'image/webp',
	);
}

/**
 * The kind of file an address or file name points at: pdf, audio, image or other.
 *
 * @param string $name Address or file name.
 * @return string
 */
function clc_manage_file_kind( $name ) {
	$path = (string) $name;
	$q    = strpos( $path, '?' );
	if ( false !== $q ) {
		$path = substr( $path, 0, $q );
	}
	$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	if ( 'pdf' === $ext ) {
		return 'pdf';
	}
	if ( in_array( $ext, array( 'mp3', 'm4a' ), true ) ) {
		return 'audio';
	}
	if ( in_array( $ext, array( 'jpg', 'jpeg', 'jpe', 'png', 'gif', 'webp' ), true ) ) {
		return 'image';
	}
	return 'other';
}

/**
 * Is this a web address the form may put in a post? http or https only.
 *
 * @param string $url Address.
 * @return bool
 */
function clc_manage_is_web_address( $url ) {
	return (bool) preg_match( '#^https?://[^\s"<>]+$#i', trim( (string) $url ) );
}

/**
 * Escape for HTML text and attributes (the same as esc_html/esc_attr, without WordPress).
 *
 * @param string $text Text.
 * @return string
 */
function clc_manage_h( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}

/**
 * Write a post's content from its parts. Every value is escaped here except $parts['body'], which the caller has
 * already passed through wp_kses_post(). Addresses must already be checked (clc_manage_is_web_address()).
 *
 * @param array $parts picture => {url, alt}, verse => {text, ref}, links => [{label, url, embed}], body => HTML.
 * @return string
 */
function clc_manage_build_content( $parts ) {
	$out = array();

	$pic = isset( $parts['picture'] ) && is_array( $parts['picture'] ) ? $parts['picture'] : array();
	if ( ! empty( $pic['url'] ) ) {
		$out[] = '<p class="clc-m-picture" style="text-align: center;"><img src="' . clc_manage_h( $pic['url'] ) . '" alt="' . clc_manage_h( isset( $pic['alt'] ) ? $pic['alt'] : '' ) . '" /></p>';
	}

	$verse = isset( $parts['verse'] ) && is_array( $parts['verse'] ) ? $parts['verse'] : array();
	$vtext = trim( isset( $verse['text'] ) ? (string) $verse['text'] : '' );
	$vref  = trim( isset( $verse['ref'] ) ? (string) $verse['ref'] : '' );
	if ( '' !== $vtext ) {
		$vref  = rtrim( $vref, '.' );
		$out[] = '<p class="clc-m-verse" style="text-align: center;"><strong><em>' . clc_manage_h( $vtext ) . '</em></strong>' . ( '' !== $vref ? ' – ' . clc_manage_h( $vref ) . '.' : '' ) . '</p>';
	}

	$links  = array();
	$embeds = array();
	foreach ( isset( $parts['links'] ) && is_array( $parts['links'] ) ? $parts['links'] : array() as $link ) {
		$url = trim( isset( $link['url'] ) ? (string) $link['url'] : '' );
		if ( '' === $url ) {
			continue;
		}
		$label = trim( isset( $link['label'] ) ? (string) $link['label'] : '' );
		if ( '' === $label ) {
			$label = rawurldecode( basename( (string) preg_replace( '#[?\#].*$#', '', $url ) ) );
		}
		$links[] = '<a href="' . clc_manage_h( $url ) . '" target="_blank" rel="noopener">' . clc_manage_h( $label ) . '</a>';
		if ( ! empty( $link['embed'] ) && 'pdf' === clc_manage_file_kind( $url ) ) {
			$embeds[] = '<div class="clc-m-embed">[pdfjs-shortcode pdf_height=700px pdf_download=true]' . clc_manage_h( $url ) . '[/pdfjs-shortcode]</div>';
		}
	}
	if ( $links ) {
		$out[] = '<p class="clc-m-files">' . implode( ' · ', $links ) . '</p>';
	}

	$body = trim( isset( $parts['body'] ) ? (string) $parts['body'] : '' );
	if ( '' !== $body ) {
		$out[] = $body;
	}
	foreach ( $embeds as $embed ) {
		$out[] = $embed;
	}
	return implode( "\n\n", $out );
}

/**
 * Read a post's parts back for the form. Content written before the Manage area comes back whole as the body.
 *
 * @param string $content Post content.
 * @return array{picture:array{url:string,alt:string},verse:array{text:string,ref:string},links:array,body:string}
 */
function clc_manage_parse_content( $content ) {
	$content = (string) $content;
	$out     = array(
		'picture' => array(
			'url' => '',
			'alt' => '',
		),
		'verse'   => array(
			'text' => '',
			'ref'  => '',
		),
		'links'   => array(),
		'body'    => '',
	);
	$dec     = static function ( $s ) {
		return html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	};

	if ( preg_match( '#<p class="clc-m-picture"[^>]*>\s*<img\b([^>]*)/?>\s*</p>#i', $content, $m ) ) {
		if ( preg_match( '#\bsrc="([^"]*)"#i', $m[1], $s ) ) {
			$out['picture']['url'] = $dec( $s[1] );
		}
		if ( preg_match( '#\balt="([^"]*)"#i', $m[1], $a ) ) {
			$out['picture']['alt'] = $dec( $a[1] );
		}
		$content = str_replace( $m[0], '', $content );
	}

	if ( preg_match( '#<p class="clc-m-verse"[^>]*>\s*<strong><em>(.*?)</em></strong>(.*?)</p>#is', $content, $m ) ) {
		$out['verse']['text'] = $dec( clc_manage_strip_tags( $m[1] ) );
		$ref                  = trim( $dec( clc_manage_strip_tags( $m[2] ) ) );
		$ref                  = (string) preg_replace( '/^[\x{2013}\x{2014}-]\s*/u', '', $ref );
		$out['verse']['ref']  = rtrim( $ref, '.' );
		$content              = str_replace( $m[0], '', $content );
	}

	$embedded = array();
	if ( preg_match_all( '#<div class="clc-m-embed">\s*\[pdfjs-shortcode[^\]]*\](.*?)\[/pdfjs-shortcode\]\s*</div>#is', $content, $mm, PREG_SET_ORDER ) ) {
		foreach ( $mm as $m ) {
			$embedded[] = trim( $dec( $m[1] ) );
			$content    = str_replace( $m[0], '', $content );
		}
	}

	if ( preg_match( '#<p class="clc-m-files"[^>]*>(.*?)</p>#is', $content, $m ) ) {
		if ( preg_match_all( '#<a\b[^>]*\bhref="([^"]*)"[^>]*>(.*?)</a>#is', $m[1], $as, PREG_SET_ORDER ) ) {
			foreach ( $as as $a ) {
				$url            = $dec( $a[1] );
				$out['links'][] = array(
					'label' => $dec( clc_manage_strip_tags( $a[2] ) ),
					'url'   => $url,
					'embed' => in_array( $url, $embedded, true ),
				);
			}
		}
		$content = str_replace( $m[0], '', $content );
	}
	foreach ( $embedded as $url ) {
		$found = false;
		foreach ( $out['links'] as $link ) {
			if ( $link['url'] === $url ) {
				$found = true;
			}
		}
		if ( ! $found ) {
			$out['links'][] = array(
				'label' => '',
				'url'   => $url,
				'embed' => true,
			);
		}
	}

	$out['body'] = trim( $content );
	return $out;
}

/**
 * Strip tags (like wp_strip_all_tags(), runnable in the tests).
 *
 * @param string $html HTML.
 * @return string
 */
function clc_manage_strip_tags( $html ) {
	return trim( strip_tags( (string) $html ) );
}

/**
 * The post status a save asks for, from the button pressed and what the person may do.
 *   draft    Save as draft (anyone who can write)
 *   review   Ask to publish: pending review (for people who cannot publish)
 *   publish  Publish, or schedule when the date is later than now (needs publish)
 *   unpublish Take it off the site: back to draft (needs publish)
 * Without the publish power, publish becomes review, and unpublish keeps the post as it was ('').
 *
 * @param string $action      Button pressed.
 * @param bool   $can_publish Holds publish_posts.
 * @param int    $when        The post's date as a timestamp.
 * @param int    $now         Now, as a timestamp.
 * @return string draft, pending, publish, future, or '' for no change.
 */
function clc_manage_status_for( $action, $can_publish, $when, $now ) {
	switch ( (string) $action ) {
		case 'publish':
			if ( ! $can_publish ) {
				return 'pending';
			}
			return (int) $when > (int) $now ? 'future' : 'publish';
		case 'review':
			return $can_publish ? 'draft' : 'pending';
		case 'unpublish':
			return $can_publish ? 'draft' : '';
		default:
			return 'draft';
	}
}

/**
 * A plain-words label for a post status.
 *
 * @param string $status Status.
 * @return string
 */
function clc_manage_status_label( $status ) {
	$labels = array(
		'publish' => 'Published',
		'future'  => 'Scheduled',
		'draft'   => 'Draft',
		'pending' => 'Waiting to be published',
		'private' => 'Private',
	);
	return isset( $labels[ $status ] ) ? $labels[ $status ] : ucfirst( (string) $status );
}
