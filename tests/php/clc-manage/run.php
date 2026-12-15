<?php
/**
 * CLC Manage: the area's pure decisions (plugins/clc-manage/includes/rules.php), with no WordPress.
 *   php tests/php/clc-manage/run.php
 */

define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__, 3 ) . '/plugins/clc-manage/includes/rules.php';

$pass = 0;
$fail = array();
function check( $name, $got, $want ) {
	global $pass, $fail;
	if ( $got === $want ) {
		++$pass;
	} else {
		$fail[] = "$name\n  got:  " . var_export( $got, true ) . "\n  want: " . var_export( $want, true );
	}
}

/* ---- addresses ---- */
check( 'home', clc_manage_parse_path( 'manage' ), array( 'tab' => 'home', 'item' => '' ) );
check( 'home with slashes', clc_manage_parse_path( '/manage/' ), array( 'tab' => 'home', 'item' => '' ) );
check( 'devotions', clc_manage_parse_path( 'manage/devotions' ), array( 'tab' => 'devotions', 'item' => '' ) );
check( 'new devotion', clc_manage_parse_path( 'manage/devotions/new/' ), array( 'tab' => 'devotions', 'item' => 'new' ) );
check( 'edit post', clc_manage_parse_path( 'manage/posts/4376' ), array( 'tab' => 'posts', 'item' => '4376' ) );
check( 'page', clc_manage_parse_path( 'manage/pages/227' ), array( 'tab' => 'pages', 'item' => '227' ) );
check( 'no new page', clc_manage_parse_path( 'manage/pages/new' ), null );
check( 'files has no items', clc_manage_parse_path( 'manage/files/12' ), null );
check( 'roles belongs to CLC Access', clc_manage_parse_path( 'manage/roles' ), null );
check( 'no zero id', clc_manage_parse_path( 'manage/posts/0' ), null );
check( 'nothing else', clc_manage_parse_path( 'manage/devotions/12/extra' ), null );

/* ---- tabs and wp-admin ---- */
check( 'writer tabs', clc_manage_tabs_for( array( 'edit_posts' => true, 'upload_files' => true ) ), array( 'devotions', 'posts', 'files' ) );
check( 'page editor tabs', clc_manage_tabs_for( array( 'edit_pages' => true, 'upload_files' => true ) ), array( 'files', 'pages' ) );
check( 'officer tabs', clc_manage_tabs_for( array( 'roles' => true ) ), array( 'roles' ) );
check( 'member: no tabs', clc_manage_tabs_for( array() ), array() );
check( 'admin keeps wp-admin', clc_manage_keeps_wp_admin( true ), true );
check( 'writer has no wp-admin', clc_manage_keeps_wp_admin( false ), false );
check( 'bounce to Manage', clc_manage_admin_bounce( true, 'https://x/manage/', 'https://x/' ), 'https://x/manage/' );
check( 'bounce home', clc_manage_admin_bounce( false, 'https://x/manage/', 'https://x/' ), 'https://x/' );

/* ---- files ---- */
check( 'pdf', clc_manage_file_kind( 'https://x/a/Sermon.PDF?v=2' ), 'pdf' );
check( 'audio', clc_manage_file_kind( 'x.mp3' ), 'audio' );
check( 'm4a', clc_manage_file_kind( 'x.m4a' ), 'audio' );
check( 'picture', clc_manage_file_kind( 'x.jpeg' ), 'image' );
check( 'other', clc_manage_file_kind( 'x.php' ), 'other' );
check( 'no php upload', isset( clc_manage_upload_mimes()['php'] ), false );
check( 'web address', clc_manage_is_web_address( 'https://example.org/a b' ), false );
check( 'web address ok', clc_manage_is_web_address( 'https://example.org/a.jpg' ), true );
check( 'no javascript', clc_manage_is_web_address( 'javascript:alert(1)' ), false );
check( 'no quotes', clc_manage_is_web_address( 'https://x/"onerror=1' ), false );

/* ---- status ---- */
check( 'publish now', clc_manage_status_for( 'publish', true, 100, 200 ), 'publish' );
check( 'schedule', clc_manage_status_for( 'publish', true, 300, 200 ), 'future' );
check( 'writer publish asks', clc_manage_status_for( 'publish', false, 300, 200 ), 'pending' );
check( 'writer review', clc_manage_status_for( 'review', false, 300, 200 ), 'pending' );
check( 'draft', clc_manage_status_for( 'draft', true, 300, 200 ), 'draft' );
check( 'unpublish', clc_manage_status_for( 'unpublish', true, 100, 200 ), 'draft' );
check( 'writer cannot unpublish', clc_manage_status_for( 'unpublish', false, 100, 200 ), '' );
check( 'unknown is draft', clc_manage_status_for( 'whatever', true, 100, 200 ), 'draft' );

/* ---- content: build and read back ---- */
$parts = array(
	'picture' => array( 'url' => 'https://example.org/wp-content/uploads/2026/12/star.jpg', 'alt' => 'The wise men & the "star"' ),
	'verse'   => array( 'text' => 'Surely, I come quickly. Amen.', 'ref' => 'Revelation 22:20.' ),
	'links'   => array(
		array( 'label' => 'Sermon Audio', 'url' => 'https://example.org/a.mp3', 'embed' => false ),
		array( 'label' => 'Sermon Text', 'url' => 'https://example.org/b.pdf', 'embed' => true ),
		array( 'label' => '', 'url' => '', 'embed' => false ),
	),
	'body'    => "<p style=\"text-align: justify;\">When will the Lord come?</p>\n<p>On the Last Day.</p>",
);
$html  = clc_manage_build_content( $parts );
check( 'picture first', 0 === strpos( $html, '<p class="clc-m-picture" style="text-align: center;"><img src="https://example.org/wp-content/uploads/2026/12/star.jpg" alt="The wise men &amp; the &quot;star&quot;" /></p>' ), true );
check( 'verse like the old devotions', false !== strpos( $html, '<p class="clc-m-verse" style="text-align: center;"><strong><em>Surely, I come quickly. Amen.</em></strong> – Revelation 22:20.</p>' ), true );
check( 'links row', false !== strpos( $html, '<p class="clc-m-files"><a href="https://example.org/a.mp3" target="_blank" rel="noopener">Sermon Audio</a> · <a href="https://example.org/b.pdf" target="_blank" rel="noopener">Sermon Text</a></p>' ), true );
check( 'embed last', substr( $html, -strlen( '[/pdfjs-shortcode]</div>' ) ), '[/pdfjs-shortcode]</div>' );
$back = clc_manage_parse_content( $html );
check( 'read picture', $back['picture'], $parts['picture'] );
check( 'read verse', $back['verse'], array( 'text' => 'Surely, I come quickly. Amen.', 'ref' => 'Revelation 22:20' ) );
check(
	'read links',
	$back['links'],
	array(
		array( 'label' => 'Sermon Audio', 'url' => 'https://example.org/a.mp3', 'embed' => false ),
		array( 'label' => 'Sermon Text', 'url' => 'https://example.org/b.pdf', 'embed' => true ),
	)
);
check( 'read body', $back['body'], $parts['body'] );
check( 'round trip is stable', clc_manage_build_content( $back ), $html );

// Saved through kses, WordPress may add rel="noopener noreferrer"; the links still read back.
$kses = str_replace( 'rel="noopener"', 'rel="noopener noreferrer"', $html );
check( 'links read with other rel', count( clc_manage_parse_content( $kses )['links'] ), 2 );

$old = "<img src=\"https://x/y.jpg\" alt=\"\" />\n<p style=\"text-align: center;\"><strong><em>Old verse</em></strong> – John 3:16.</p>\n<p>Old text</p>";
$r   = clc_manage_parse_content( $old );
check( 'old post: all in body', $r['body'], $old );
check( 'old post: no picture field', $r['picture']['url'], '' );
check( 'old post: no verse field', $r['verse']['text'], '' );

check( 'no verse, no ref', false === strpos( clc_manage_build_content( array( 'verse' => array( 'text' => '', 'ref' => 'John 1' ), 'body' => '<p>x</p>' ) ), 'clc-m-verse' ), true );
check( 'verse without ref', clc_manage_build_content( array( 'verse' => array( 'text' => 'Word', 'ref' => '' ) ) ), '<p class="clc-m-verse" style="text-align: center;"><strong><em>Word</em></strong></p>' );
check( 'label from file name', false !== strpos( clc_manage_build_content( array( 'links' => array( array( 'url' => 'https://x/Study%20Guide.pdf' ) ) ) ), '>Study Guide.pdf</a>' ), true );
check( 'embed only for PDFs', false === strpos( clc_manage_build_content( array( 'links' => array( array( 'url' => 'https://x/a.mp3', 'embed' => true ) ) ) ), 'pdfjs' ), true );
check( 'html in label escaped', false !== strpos( clc_manage_build_content( array( 'links' => array( array( 'label' => '<b>x</b>', 'url' => 'https://x/a.pdf' ) ) ) ), '&lt;b&gt;x&lt;/b&gt;' ), true );

$embed_only = clc_manage_build_content( array( 'body' => '<p>News</p>', 'links' => array( array( 'label' => 'December', 'url' => 'https://x/Dec.pdf', 'embed' => true ) ) ) );
check( 'embed reads back with its link', clc_manage_parse_content( $embed_only )['links'], array( array( 'label' => 'December', 'url' => 'https://x/Dec.pdf', 'embed' => true ) ) );
check( 'status label', clc_manage_status_label( 'future' ), 'Scheduled' );

echo "clc-manage: {$pass} passed, " . count( $fail ) . " failed.\n";
if ( $fail ) {
	echo implode( "\n", $fail ), "\n";
	exit( 1 );
}
