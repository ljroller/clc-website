<?php
/**
 * Site search over posts, pages and the text inside PDF files.
 *
 * Everything searchable is copied into one table, {prefix}clc_search, with a MySQL FULLTEXT index:
 * - Published posts and pages: indexed when saved; removed when unpublished or deleted.
 * - PDF attachments: their text is read with the bundled PdfParser library (lib/pdfparser). Reading
 *   a PDF is slow, so it happens in batches: a WP-Cron event works through the PDFs that have no row
 *   yet, a little at a time, until all are done. New or replaced PDFs are picked up the same way.
 *   Each PDF row records a status: ok, empty (no readable text, e.g. a scanned image), scan (no fonts
 *   and no compressed object streams), missing (file not on the server), error (the library could not read it) or too-big.
 *
 * Byte-identical copies of a PDF (the same issue uploaded twice) are listed once: each PDF row keeps
 * an MD5 of its file, and search shows the copy that a post or page links to, else the oldest.
 *
 * The theme shows results with clc_search(); clc_search_stats() reports how far indexing has got.
 *
 * @package CLC_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLC_SEARCH_DB_VERSION = '4';
const CLC_SEARCH_MAX_PDF_MB = 60;
const CLC_SEARCH_MAX_CHARS  = 2000000;

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Smalot\\PdfParser\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$file = CLC_CORE_DIR . 'lib/pdfparser/' . str_replace( '\\', '/', $class_name ) . '.php';
		if ( is_file( $file ) ) {
			require_once $file;
		}
	}
);

/**
 * Name of the search table.
 *
 * @return string
 */
function clc_search_table() {
	global $wpdb;
	return $wpdb->prefix . 'clc_search';
}

/**
 * Create or update the search table when its version changes.
 */
function clc_search_install() {
	$installed = get_option( 'clc_search_db_version' );
	if ( CLC_SEARCH_DB_VERSION === $installed ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = clc_search_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$table} (
			object_id bigint(20) unsigned NOT NULL,
			kind varchar(10) NOT NULL,
			link_post bigint(20) unsigned NOT NULL DEFAULT 0,
			title text NOT NULL,
			body longtext NOT NULL,
			status varchar(12) NOT NULL DEFAULT 'ok',
			indexed_at datetime NOT NULL,
			file_hash char(32) NOT NULL DEFAULT '',
			linked tinyint(1) NOT NULL DEFAULT 0,
			PRIMARY KEY  (object_id),
			KEY kind (kind),
			KEY file_hash (file_hash),
			FULLTEXT KEY title (title),
			FULLTEXT KEY title_body (title,body)
		) {$charset};"
	);
	if ( '1' === $installed ) {
		// Version 1 marked PDFs whose fonts sit in compressed object streams as scans without reading
		// them. Forget those rows so the next batch reads them again.
		$wpdb->query( "DELETE FROM {$table} WHERE kind = 'pdf' AND status = 'scan'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table, no user input.
		clc_search_schedule_soon();
	}
	if ( $installed && version_compare( $installed, '4', '<' ) ) {
		// Version 4 adds file_hash and linked; the next batches fill them in for rows already stored.
		clc_search_schedule_soon();
	}
	if ( in_array( $installed, array( '1', '2' ), true ) ) {
		// Join words split by a soft hyphen at a line break ("Coo- lidge"), as clc_search_put() now does.
		$wpdb->query( "UPDATE {$table} SET body = REPLACE( REPLACE( body, X'C2AD20', '' ), X'C2AD', '' ) WHERE body LIKE CONCAT( '%', X'C2AD', '%' )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table, no user input.
	}
	update_option( 'clc_search_db_version', CLC_SEARCH_DB_VERSION, false );
}
add_action( 'init', 'clc_search_install', 5 );

/**
 * Plain text of HTML content.
 *
 * @param string $html HTML.
 * @return string
 */
function clc_search_plain( $html ) {
	$text = wp_strip_all_tags( strip_shortcodes( (string) $html ) );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * Write one row.
 *
 * @param int    $id        Post or attachment id.
 * @param string $kind      post|pdf.
 * @param string $title     Title.
 * @param string $body      Text.
 * @param string $status    Status.
 * @param int    $link_post Post that lists the PDF (0 if none).
 */
function clc_search_put( $id, $kind, $title, $body, $status = 'ok', $link_post = 0 ) {
	global $wpdb;
	// A soft hyphen (U+00AD) marks where a word was broken at the end of a line; scanned issues have
	// thousands of them, followed by a space. Remove both so the whole word can be found.
	$body = (string) preg_replace( "/\xC2\xAD\s*/", '', (string) $body );
	$wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- own table.
		clc_search_table(),
		array(
			'object_id'  => (int) $id,
			'kind'       => $kind,
			'link_post'  => (int) $link_post,
			'title'      => (string) $title,
			'body'       => mb_substr( (string) $body, 0, CLC_SEARCH_MAX_CHARS ),
			'status'     => $status,
			'indexed_at' => current_time( 'mysql', true ),
		),
		array( '%d', '%s', '%d', '%s', '%s', '%s', '%s' )
	);
}

/**
 * Remove one row.
 *
 * @param int $id Post or attachment id.
 */
function clc_search_forget( $id ) {
	global $wpdb;
	$wpdb->delete( clc_search_table(), array( 'object_id' => (int) $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- own table.
}

/**
 * Index a post or page, or drop it when it is no longer published.
 *
 * @param int|WP_Post $post Post.
 */
function clc_search_index_post( $post ) {
	$post = get_post( $post );
	if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return;
	}
	if ( 'publish' !== $post->post_status || post_password_required( $post ) ) {
		clc_search_forget( $post->ID );
		return;
	}
	clc_search_put( $post->ID, 'post', html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ), clc_search_plain( $post->post_content ) );
	clc_search_link_pdfs( $post );
}

/**
 * Give PDFs that no page offered yet a home in this post, when its content links to them.
 * Search shows only PDFs that a published post or page offers to readers.
 *
 * @param WP_Post $post Published post or page.
 */
function clc_search_link_pdfs( $post ) {
	global $wpdb;
	if ( ! preg_match_all( '#/wp-content/uploads/([^"\'\s?\#<>]+\.pdf)#i', (string) $post->post_content, $matches ) ) {
		return;
	}
	$files = array_slice( array_unique( array_map( 'rawurldecode', $matches[1] ) ), 0, 200 );
	$table = clc_search_table();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; values are prepared.
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value IN (" . implode( ',', array_fill( 0, count( $files ), '%s' ) ) . ')',
			$files
		)
	);
	if ( $ids ) {
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET link_post = %d WHERE kind = 'pdf' AND link_post = 0 AND object_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')',
				$post->ID
			)
		);
	}
	// phpcs:enable
}

/**
 * Keep posts and pages current as they are saved.
 *
 * @param int     $post_id Post id.
 * @param WP_Post $post    Post.
 */
function clc_search_on_save( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( 'attachment' === $post->post_type ) {
		clc_search_queue_pdf( $post_id );
		return;
	}
	clc_search_index_post( $post );
}
add_action( 'save_post', 'clc_search_on_save', 20, 2 );
add_action( 'deleted_post', 'clc_search_forget' );

/**
 * A PDF was added or replaced: drop its row so the next batch reads it again.
 *
 * @param int $attachment_id Attachment id.
 */
function clc_search_queue_pdf( $attachment_id ) {
	if ( 'application/pdf' !== get_post_mime_type( $attachment_id ) ) {
		return;
	}
	clc_search_forget( $attachment_id );
	clc_search_schedule_soon();
}
add_action( 'add_attachment', 'clc_search_queue_pdf' );
add_action( 'edit_attachment', 'clc_search_queue_pdf' );

/**
 * Typed-in text for a PDF changed: read the PDF again.
 *
 * A PDF that is only page pictures has no text to read. Its words can be stored in the post meta
 * field `_clc_search_text` (for example from OCR), and search then uses them in place of the file.
 *
 * @param int    $meta_id   Meta id (unused).
 * @param int    $object_id Post id.
 * @param string $meta_key  Meta key.
 */
function clc_search_text_meta_changed( $meta_id, $object_id, $meta_key ) {
	if ( '_clc_search_text' === $meta_key ) {
		clc_search_queue_pdf( (int) $object_id );
	}
}
add_action( 'added_post_meta', 'clc_search_text_meta_changed', 10, 3 );
add_action( 'updated_post_meta', 'clc_search_text_meta_changed', 10, 3 );
add_action( 'deleted_post_meta', 'clc_search_text_meta_changed', 10, 3 );

/**
 * The post that offers a PDF to readers: its parent if published, else a published post or page
 * whose content links to the file.
 *
 * @param int    $attachment_id Attachment id.
 * @param string $file          File path.
 * @return int
 */
function clc_search_pdf_home( $attachment_id, $file ) {
	global $wpdb;
	$parent = wp_get_post_parent_id( $attachment_id );
	if ( $parent && 'publish' === get_post_status( $parent ) ) {
		return (int) $parent;
	}
	$uploads  = wp_get_upload_dir();
	$relative = ltrim( str_replace( wp_normalize_path( $uploads['basedir'] ), '', wp_normalize_path( $file ) ), '/' );
	if ( '' === $relative ) {
		return 0;
	}
	$found = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- one lookup while indexing.
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page') AND post_content LIKE %s ORDER BY post_type = 'page' DESC, ID ASC LIMIT 1",
			'%' . $wpdb->esc_like( '/' . $relative ) . '%'
		)
	);
	return (int) $found;
}

/**
 * Store a PDF row's file hash and whether a published post or page links to that exact file.
 *
 * @param int    $attachment_id Attachment id.
 * @param string $file          File path.
 */
function clc_search_pdf_fingerprint( $attachment_id, $file ) {
	global $wpdb;
	$hash = ( $file && is_readable( $file ) ) ? md5_file( $file ) : false;
	$hash = $hash ? $hash : 'none';
	$linked   = 0;
	$uploads  = wp_get_upload_dir();
	$relative = $file ? ltrim( str_replace( wp_normalize_path( $uploads['basedir'] ), '', wp_normalize_path( $file ) ), '/' ) : '';
	if ( '' !== $relative ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- one lookup while indexing.
		$linked = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page') AND post_content LIKE %s LIMIT 1",
				'%' . $wpdb->esc_like( '/' . $relative ) . '%'
			)
		) ? 1 : 0;
	}
	$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		clc_search_table(),
		array(
			'file_hash' => $hash,
			'linked'    => $linked,
		),
		array( 'object_id' => (int) $attachment_id ),
		array( '%s', '%d' ),
		array( '%d' )
	);
}

/**
 * Whether a PDF file may contain a font (a scan without a text layer has none).
 *
 * Since PDF 1.5 the font objects can sit inside compressed object streams, where '/Font' is not
 * visible in the raw bytes; scanned issues with an OCR text layer are often saved that way. A file
 * with an object stream is therefore read, and the letter count decides whether it held text.
 *
 * @param string $file Path.
 * @return bool
 */
function clc_search_pdf_has_fonts( $file ) {
	$handle = fopen( $file, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- read-only scan.
	if ( ! $handle ) {
		return false;
	}
	$found = false;
	$tail  = '';
	while ( ! feof( $handle ) ) {
		$chunk = $tail . fread( $handle, 1048576 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
		if ( false !== strpos( $chunk, '/Font' ) || false !== strpos( $chunk, '/ObjStm' ) ) {
			$found = true;
			break;
		}
		$tail = substr( $chunk, -8 );
	}
	fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	return $found;
}

/**
 * The text of a PDF file, unlocking a copy first when the file is locked only against changes.
 *
 * @param string $file Path.
 * @return string|null Text, or null when the file can't be read.
 */
function clc_search_pdf_text( $file ) {
	$config = new \Smalot\PdfParser\Config();
	$config->setRetainImageContent( false );
	$config->setDecodeMemoryLimit( 64 * 1048576 );
	$parser = new \Smalot\PdfParser\Parser( array(), $config );
	try {
		return (string) $parser->parseFile( $file )->getText();
	} catch ( \Throwable $e ) {
		if ( false === stripos( $e->getMessage(), 'secured' ) ) {
			return null;
		}
	}
	$plain = clc_search_pdf_decrypt( $file );
	if ( '' === $plain ) {
		return null;
	}
	try {
		$parser = new \Smalot\PdfParser\Parser( array(), $config );
		$text   = (string) $parser->parseFile( $plain )->getText();
	} catch ( \Throwable $e ) {
		$text = null;
	}
	wp_delete_file( $plain );
	return $text;
}

/**
 * Read the text of one PDF attachment and store it.
 *
 * @param int $attachment_id Attachment id.
 * @return string Status stored.
 */
function clc_search_index_pdf( $attachment_id ) {
	$file  = get_attached_file( $attachment_id );
	$title = html_entity_decode( get_the_title( $attachment_id ), ENT_QUOTES, 'UTF-8' );
	if ( ! $file || ! is_readable( $file ) ) {
		clc_search_put( $attachment_id, 'pdf', $title, '', 'missing' );
		return 'missing';
	}
	$home  = clc_search_pdf_home( $attachment_id, $file );
	$typed = (string) get_post_meta( $attachment_id, '_clc_search_text', true );
	if ( '' === trim( $typed ) ) {
		if ( filesize( $file ) > CLC_SEARCH_MAX_PDF_MB * 1048576 ) {
			clc_search_put( $attachment_id, 'pdf', $title, '', 'too-big', $home );
			return 'too-big';
		}
		if ( ! clc_search_pdf_has_fonts( $file ) ) {
			clc_search_put( $attachment_id, 'pdf', $title, '', 'scan', $home );
			return 'scan';
		}
		// Mark it first: if reading runs out of time, the next batch moves on instead of retrying forever.
		clc_search_put( $attachment_id, 'pdf', $title, '', 'working', $home );
		$text = clc_search_pdf_text( $file );
		if ( null === $text ) {
			clc_search_put( $attachment_id, 'pdf', $title, '', 'error', $home );
			return 'error';
		}
	} else {
		$text = $typed;
	}
	$text = mb_convert_encoding( (string) $text, 'UTF-8', 'UTF-8' );
	$text = trim( (string) preg_replace( '/[\s\x{00A0}\x{FEFF}]+/u', ' ', (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', ' ', $text ) ) );
	$letters = (int) preg_match_all( '/\p{L}/u', $text );
	$status  = $letters >= 100 ? 'ok' : 'empty';
	clc_search_put( $attachment_id, 'pdf', $title, 'ok' === $status ? $text : '', $status, $home );
	clc_search_pdf_fingerprint( $attachment_id, $file );
	return $status;
}

/**
 * Index what is missing: all posts and pages, then as many PDFs as fit in the time budget.
 *
 * @param int $seconds Time budget for PDFs.
 * @return array Counts: posts, pdfs (read this run), pdfs_left.
 */
function clc_search_build( $seconds = 20 ) {
	global $wpdb;
	clc_search_install();
	$start = microtime( true );
	$table = clc_search_table();
	$done  = array(
		'posts'     => 0,
		'pdfs'      => 0,
		'pdfs_left' => 0,
	);

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table, no user input.
	$posts = $wpdb->get_col(
		"SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$table} s ON s.object_id = p.ID
		WHERE p.post_type IN ('post','page') AND p.post_status = 'publish'
		AND ( s.object_id IS NULL OR s.indexed_at < p.post_modified_gmt ) LIMIT 2000"
	);
	foreach ( $posts as $id ) {
		clc_search_index_post( (int) $id );
		++$done['posts'];
	}
	$wpdb->query(
		"DELETE s FROM {$table} s LEFT JOIN {$wpdb->posts} p ON p.ID = s.object_id
		WHERE s.kind = 'post' AND ( p.ID IS NULL OR p.post_status <> 'publish' )"
	);
	// A PDF whose page was unpublished or deleted: look for another page that offers it.
	$moved = $wpdb->get_col(
		"SELECT s.object_id FROM {$table} s LEFT JOIN {$wpdb->posts} p ON p.ID = s.link_post
		WHERE s.kind = 'pdf' AND s.link_post > 0 AND ( p.ID IS NULL OR p.post_status <> 'publish' ) LIMIT 200"
	);
	foreach ( $moved as $id ) {
		$file = get_attached_file( (int) $id );
		$wpdb->update( $table, array( 'link_post' => clc_search_pdf_home( (int) $id, $file ? $file : '' ) ), array( 'object_id' => (int) $id ), array( '%d' ), array( '%d' ) );
	}
	// A PDF left "working" for an hour stopped the run that read it: record it as unreadable.
	$wpdb->query( "UPDATE {$table} SET status = 'error' WHERE status = 'working' AND indexed_at < UTC_TIMESTAMP() - INTERVAL 1 HOUR" );

	$pdf_sql = "FROM {$wpdb->posts} p LEFT JOIN {$table} s ON s.object_id = p.ID
		WHERE p.post_type = 'attachment' AND p.post_mime_type = 'application/pdf' AND s.object_id IS NULL";
	$pdfs    = $wpdb->get_col( "SELECT p.ID {$pdf_sql} ORDER BY p.ID DESC LIMIT 200" );
	foreach ( $pdfs as $id ) {
		if ( microtime( true ) - $start > $seconds ) {
			break;
		}
		clc_search_index_pdf( (int) $id );
		++$done['pdfs'];
	}
	// Rows stored before version 4 have no file hash yet: fill those in with the time that is left.
	$unhashed = "FROM {$table} WHERE kind = 'pdf' AND status = 'ok' AND file_hash = ''";
	foreach ( $wpdb->get_col( "SELECT object_id {$unhashed} LIMIT 500" ) as $id ) {
		if ( microtime( true ) - $start > $seconds ) {
			break;
		}
		clc_search_pdf_fingerprint( (int) $id, (string) get_attached_file( (int) $id ) );
	}
	$done['pdfs_left'] = (int) $wpdb->get_var( "SELECT COUNT(*) {$pdf_sql}" ) + (int) $wpdb->get_var( "SELECT COUNT(*) {$unhashed}" );
	// phpcs:enable
	return $done;
}

/**
 * Cron: run a batch, and come back soon while PDFs are left.
 */
function clc_search_cron() {
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- background batch.
	}
	$done = clc_search_build( 120 );
	if ( $done['pdfs_left'] > 0 ) {
		clc_search_schedule_soon();
	}
}
add_action( 'clc_search_build_event', 'clc_search_cron' );

/**
 * Run a batch in a minute (once).
 */
function clc_search_schedule_soon() {
	if ( ! wp_next_scheduled( 'clc_search_build_event' ) ) {
		wp_schedule_single_event( time() + 60, 'clc_search_build_event' );
	}
}

/**
 * Make sure a daily catch-up batch is scheduled.
 */
function clc_search_schedule_daily() {
	if ( ! wp_next_scheduled( 'clc_search_daily_event' ) ) {
		wp_schedule_event( time() + 300, 'daily', 'clc_search_daily_event' );
	}
}
add_action( 'init', 'clc_search_schedule_daily' );
add_action( 'clc_search_daily_event', 'clc_search_cron' );

/**
 * Words too common to search for (MySQL ignores them too).
 *
 * @return string[]
 */
function clc_search_stopwords() {
	return array( 'a', 'about', 'an', 'and', 'are', 'as', 'at', 'be', 'by', 'com', 'de', 'en', 'for', 'from', 'how', 'i', 'in', 'is', 'it', 'la', 'of', 'on', 'or', 'that', 'the', 'this', 'to', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'und', 'www' );
}

/**
 * Split a search into phrases ("in quotes") and words.
 *
 * @param string $query Search text.
 * @return array{phrases: string[], words: string[]}
 */
function clc_search_parse( $query ) {
	$query   = trim( (string) $query );
	$phrases = array();
	if ( preg_match_all( '/"([^"]+)"/u', $query, $m ) ) {
		foreach ( $m[1] as $phrase ) {
			$phrase = trim( (string) preg_replace( '/[^\p{L}\p{N}\s\']+/u', ' ', $phrase ) );
			if ( '' !== $phrase ) {
				$phrases[] = (string) preg_replace( '/\s+/u', ' ', $phrase );
			}
		}
		$query = (string) preg_replace( '/"[^"]*"/u', ' ', $query );
	}
	$words = array();
	foreach ( preg_split( '/[^\p{L}\p{N}\']+/u', mb_strtolower( $query ) ) as $word ) {
		$word = trim( $word, "'" );
		if ( mb_strlen( $word ) >= 3 && ! in_array( $word, clc_search_stopwords(), true ) ) {
			$words[] = $word;
		}
	}
	return array(
		'phrases' => $phrases,
		'words'   => array_values( array_unique( $words ) ),
	);
}

/**
 * Search posts, pages and PDF text.
 *
 * @param string $query Search text.
 * @param array  $args  kind ('' all, 'post', 'pdf'), page, per_page.
 * @return array{total: int, counts: array, items: array, terms: string[]}
 */
function clc_search( $query, $args = array() ) {
	global $wpdb;
	$args   = wp_parse_args(
		$args,
		array(
			'kind'     => '',
			'page'     => 1,
			'per_page' => 10,
		)
	);
	$parsed = clc_search_parse( $query );
	$terms  = array_merge( $parsed['phrases'], $parsed['words'] );
	$result = array(
		'total'  => 0,
		'counts' => array(
			'post' => 0,
			'pdf'  => 0,
		),
		'items'  => array(),
		'terms'  => $terms,
	);
	if ( ! $terms ) {
		return $result;
	}

	$boolean = array();
	foreach ( $parsed['phrases'] as $phrase ) {
		$boolean[] = '+"' . $phrase . '"';
	}
	foreach ( $parsed['words'] as $word ) {
		$boolean[] = '+' . $word . '*';
	}
	$boolean = implode( ' ', $boolean );
	$natural = implode( ' ', $terms );
	$table   = clc_search_table();

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table; values are prepared.
	$where = $wpdb->prepare( "status = 'ok' AND MATCH(title, body) AGAINST (%s IN BOOLEAN MODE)", $boolean );
	/**
	 * Whether search lists PDFs that no published post or page offers (loose uploads and duplicates).
	 *
	 * @param bool $show Default false.
	 */
	$visible = '';
	if ( ! apply_filters( 'clc_search_show_unlinked_pdfs', false ) ) {
		$where  .= " AND ( kind = 'post' OR link_post > 0 )";
		$visible = ' AND d.link_post > 0';
	}
	// List identical copies of a PDF once: hide a copy when another listed copy is linked from a page
	// and this one is not, or both are alike and the other is older.
	$where .= " AND NOT ( kind = 'pdf' AND file_hash NOT IN ('', 'none') AND EXISTS (
		SELECT 1 FROM {$table} d WHERE d.file_hash = {$table}.file_hash AND d.object_id <> {$table}.object_id
		AND d.kind = 'pdf' AND d.status = 'ok'{$visible}
		AND ( d.linked > {$table}.linked OR ( d.linked = {$table}.linked AND d.object_id < {$table}.object_id ) ) ) )";
	$counts = $wpdb->get_results( "SELECT kind, COUNT(*) AS n FROM {$table} WHERE {$where} GROUP BY kind", OBJECT_K );
	foreach ( array( 'post', 'pdf' ) as $kind ) {
		$result['counts'][ $kind ] = isset( $counts[ $kind ] ) ? (int) $counts[ $kind ]->n : 0;
	}
	$kind = in_array( $args['kind'], array( 'post', 'pdf' ), true ) ? $args['kind'] : '';
	if ( $kind ) {
		$where        .= $wpdb->prepare( ' AND kind = %s', $kind );
		$result['total'] = $result['counts'][ $kind ];
	} else {
		$result['total'] = $result['counts']['post'] + $result['counts']['pdf'];
	}
	if ( ! $result['total'] ) {
		return $result;
	}
	$per    = max( 1, (int) $args['per_page'] );
	$offset = ( max( 1, (int) $args['page'] ) - 1 ) * $per;
	$rows   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT object_id, kind, link_post, title,
				MATCH(title) AGAINST (%s) * 3 + MATCH(title, body) AGAINST (%s) AS score
			FROM {$table} WHERE {$where} ORDER BY score DESC, object_id DESC LIMIT %d OFFSET %d",
			$natural,
			$natural,
			$per,
			$offset
		)
	);
	foreach ( $rows as $row ) {
		$body = (string) $wpdb->get_var( $wpdb->prepare( "SELECT body FROM {$table} WHERE object_id = %d", $row->object_id ) );
		$result['items'][] = array(
			'id'        => (int) $row->object_id,
			'kind'      => $row->kind,
			'link_post' => (int) $row->link_post,
			'title'     => $row->title,
			'snippet'   => clc_search_snippet( $body, $terms ),
		);
	}
	// phpcs:enable
	return $result;
}

/**
 * A short excerpt around the best match, HTML-escaped, with the search terms in <mark>.
 *
 * The excerpt starts near the place where the most different search terms sit close together, so
 * "advent devotion" shows a passage about Advent rather than the first stray "devotion". The links
 * that older devotions carry at the top (Past Devotions, Print Edition, the survey) are skipped.
 *
 * @param string   $body  Text.
 * @param string[] $terms Phrases and words.
 * @return string HTML.
 */
function clc_search_snippet( $body, $terms ) {
	$body = (string) preg_replace( '/^(?:\s|-|Past Devotions|Print Edition|Take the Daily Devotion Survey Here|Daily Devotion(?=\s))+/iu', '', $body );
	$hits = array();
	foreach ( $terms as $index => $term ) {
		$offset = 0;
		$count  = 0;
		while ( $count < 40 ) {
			$found = mb_stripos( $body, $term, $offset );
			if ( false === $found ) {
				break;
			}
			$hits[] = array( $found, $index );
			$offset = $found + max( 1, mb_strlen( $term ) );
			++$count;
		}
	}
	usort(
		$hits,
		static function ( $a, $b ) {
			return $a[0] - $b[0];
		}
	);
	$pos  = false;
	$best = 0;
	foreach ( $hits as $hit ) {
		$seen = array();
		foreach ( $hits as $other ) {
			if ( $other[0] >= $hit[0] && $other[0] <= $hit[0] + 180 ) {
				$seen[ $other[1] ] = true;
			}
		}
		if ( count( $seen ) > $best ) {
			$best = count( $seen );
			$pos  = $hit[0];
		}
	}
	$start   = false === $pos ? 0 : max( 0, $pos - 110 );
	$excerpt = mb_substr( $body, $start, 300 );
	if ( $start > 0 ) {
		$space   = mb_strpos( $excerpt, ' ' );
		$excerpt = '… ' . ( false !== $space && $space < 20 ? mb_substr( $excerpt, $space + 1 ) : $excerpt );
	}
	if ( mb_strlen( $body ) > $start + 300 ) {
		$cut     = mb_strrpos( $excerpt, ' ' );
		$excerpt = ( false !== $cut && $cut > 200 ? mb_substr( $excerpt, 0, $cut ) : $excerpt ) . ' …';
	}
	$html     = esc_html( $excerpt );
	$patterns = array();
	foreach ( $terms as $term ) {
		$patterns[] = preg_quote( esc_html( $term ), '/' );
	}
	usort(
		$patterns,
		static function ( $a, $b ) {
			return strlen( $b ) - strlen( $a );
		}
	);
	return (string) preg_replace( '/\b(' . implode( '|', $patterns ) . ')/iu', '<mark>$1</mark>', $html );
}

/**
 * How far indexing has got, by kind and status.
 *
 * @return array
 */
function clc_search_stats() {
	global $wpdb;
	$table = clc_search_table();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table.
	$rows  = $wpdb->get_results( "SELECT kind, status, COUNT(*) AS n FROM {$table} GROUP BY kind, status" );
	$left  = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN {$table} s ON s.object_id = p.ID
		WHERE p.post_type = 'attachment' AND p.post_mime_type = 'application/pdf' AND s.object_id IS NULL"
	);
	// phpcs:enable
	$stats = array(
		'pdfs_left'  => $left,
		'pdf:hidden' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE kind = 'pdf' AND status = 'ok' AND link_post = 0" ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table.
	);
	foreach ( $rows as $row ) {
		$stats[ $row->kind . ':' . $row->status ] = (int) $row->n;
	}
	return $stats;
}
