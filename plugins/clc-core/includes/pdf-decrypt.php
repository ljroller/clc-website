<?php
/**
 * Unlock PDFs that are locked only against changes, so their text can be searched.
 *
 * Some older PDFs on the site carry the "Standard" security handler with an empty open password:
 * anyone can read them, but the PDF reader library refuses any file with an /Encrypt entry. This
 * writes a plain copy to a temporary file. Only the simple RC4 kinds (revisions 2 and 3) without
 * object streams are handled; anything else returns '' and the file stays unindexed.
 *
 * @package CLC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * RC4 stream cipher (OpenSSL 3 no longer offers it by default).
 *
 * @param string $key  Key.
 * @param string $data Data.
 * @return string
 */
function clc_pdf_rc4( $key, $data ) {
	$s   = range( 0, 255 );
	$len = strlen( $key );
	$j   = 0;
	for ( $i = 0; $i < 256; $i++ ) {
		$j       = ( $j + $s[ $i ] + ord( $key[ $i % $len ] ) ) & 255;
		$t       = $s[ $i ];
		$s[ $i ] = $s[ $j ];
		$s[ $j ] = $t;
	}
	$out = '';
	$n   = strlen( $data );
	$i   = 0;
	$j   = 0;
	for ( $k = 0; $k < $n; $k++ ) {
		$i       = ( $i + 1 ) & 255;
		$j       = ( $j + $s[ $i ] ) & 255;
		$t       = $s[ $i ];
		$s[ $i ] = $s[ $j ];
		$s[ $j ] = $t;
		$out    .= chr( ord( $data[ $k ] ) ^ $s[ ( $s[ $i ] + $s[ $j ] ) & 255 ] );
	}
	return $out;
}

/**
 * Read a PDF string token (literal or hex) that starts at $pos.
 *
 * @param string $src Source.
 * @param int    $pos Position of '(' or '<'.
 * @return array{0:string,1:int} Bytes, position after the token.
 */
function clc_pdf_read_string( $src, $pos ) {
	$n = strlen( $src );
	if ( '<' === $src[ $pos ] ) {
		$end = strpos( $src, '>', $pos );
		$end = false === $end ? $n : $end;
		$hex = (string) preg_replace( '/[^0-9A-Fa-f]/', '', substr( $src, $pos + 1, $end - $pos - 1 ) );
		if ( strlen( $hex ) % 2 ) {
			$hex .= '0';
		}
		return array( (string) hex2bin( $hex ), $end + 1 );
	}
	$out   = '';
	$depth = 0;
	$i     = $pos + 1;
	$map   = array(
		'n' => "\n",
		'r' => "\r",
		't' => "\t",
		'b' => "\x08",
		'f' => "\x0C",
	);
	while ( $i < $n ) {
		$c = $src[ $i ];
		if ( '\\' === $c && $i + 1 < $n ) {
			$d = $src[ $i + 1 ];
			if ( isset( $map[ $d ] ) ) {
				$out .= $map[ $d ];
				$i   += 2;
			} elseif ( $d >= '0' && $d <= '7' ) {
				$oct = '';
				$k   = $i + 1;
				while ( $k < $n && strlen( $oct ) < 3 && $src[ $k ] >= '0' && $src[ $k ] <= '7' ) {
					$oct .= $src[ $k ];
					++$k;
				}
				$out .= chr( octdec( $oct ) & 255 );
				$i    = $k;
			} elseif ( "\r" === $d || "\n" === $d ) {
				$i += 2;
				if ( "\r" === $d && $i < $n && "\n" === $src[ $i ] ) {
					++$i;
				}
			} else {
				$out .= $d;
				$i   += 2;
			}
			continue;
		}
		if ( '(' === $c ) {
			++$depth;
		} elseif ( ')' === $c ) {
			if ( 0 === $depth ) {
				return array( $out, $i + 1 );
			}
			--$depth;
		}
		$out .= $c;
		++$i;
	}
	return array( $out, $n );
}

/**
 * Decrypt every string in the dictionary part of one object and write them as hex strings.
 *
 * @param string $src Object text without its stream data.
 * @param string $key Object key.
 * @return string
 */
function clc_pdf_decrypt_strings( $src, $key ) {
	$out = '';
	$n   = strlen( $src );
	$i   = 0;
	while ( $i < $n ) {
		$c = $src[ $i ];
		if ( '(' === $c || ( '<' === $c && ( $i + 1 >= $n || '<' !== $src[ $i + 1 ] ) ) ) {
			list( $bytes, $next ) = clc_pdf_read_string( $src, $i );
			$out                 .= '<' . bin2hex( clc_pdf_rc4( $key, $bytes ) ) . '>';
			$i                    = $next;
			continue;
		}
		if ( '<' === $c ) {
			$out .= '<<';
			$i   += 2;
			continue;
		}
		$out .= $c;
		++$i;
	}
	return $out;
}

/**
 * Write a plain copy of a PDF that is locked only against changes.
 *
 * @param string $file Path.
 * @return string Path of the temporary copy (the caller deletes it), or '' when it can't be done.
 */
function clc_search_pdf_decrypt( $file ) {
	$src = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
	if ( '' === $src || false !== strpos( $src, '/ObjStm' ) || preg_match( '#/Type\s*/XRef\b#', $src ) ) {
		return '';
	}
	// Trailers: a later one overrides an earlier one, key by key (a linearized file puts /Root
	// and /ID in the first trailer and only /Encrypt in the last).
	if ( ! preg_match_all( '#trailer\s*<<(.*?)>>\s*startxref#s', $src, $trailers ) ) {
		return '';
	}
	$enc  = array();
	$root = array();
	$info = '';
	$id0  = null;
	foreach ( $trailers[1] as $trailer ) {
		if ( preg_match( '#/Encrypt\s+(\d+)\s+(\d+)\s+R#', $trailer, $m ) ) {
			$enc = $m;
		}
		if ( preg_match( '#/Root\s+(\d+\s+\d+\s+R)#', $trailer, $m ) ) {
			$root = $m;
		}
		if ( preg_match( '#/Info\s+(\d+\s+\d+\s+R)#', $trailer, $m ) ) {
			$info = $m[1];
		}
		if ( preg_match( '#/ID\s*\[\s*(<[0-9A-Fa-f\s]*>|\()#', $trailer, $m, PREG_OFFSET_CAPTURE ) ) {
			list( $id0 ) = clc_pdf_read_string( $trailer, $m[1][1] );
		}
	}
	if ( ! $enc || ! $root || null === $id0 ) {
		return '';
	}

	// Objects: the last definition of each number counts.
	if ( ! preg_match_all( '#(?<![0-9])(\d+)\s+(\d+)\s+obj\b#', $src, $heads, PREG_OFFSET_CAPTURE ) ) {
		return '';
	}
	$objects = array();
	foreach ( $heads[0] as $k => $head ) {
		$start = $head[1] + strlen( $head[0] );
		$end   = strpos( $src, 'endobj', $start );
		if ( false === $end ) {
			continue;
		}
		$objects[ (int) $heads[1][ $k ][0] ] = array( (int) $heads[2][ $k ][0], substr( $src, $start, $end - $start ) );
	}
	$enc_num = (int) $enc[1];
	if ( ! isset( $objects[ $enc_num ] ) ) {
		return '';
	}
	$dict = $objects[ $enc_num ][1];
	if ( ! preg_match( '#/Filter\s*/Standard#', $dict ) || ! preg_match( '#/V\s+(\d)#', $dict, $v ) || ! preg_match( '#/R\s+(\d)#', $dict, $r ) || ! preg_match( '#/P\s+(-?\d+)#', $dict, $p ) || ! preg_match( '#/O\s*(<|\()#', $dict, $o, PREG_OFFSET_CAPTURE ) ) {
		return '';
	}
	$v = (int) $v[1];
	$r = (int) $r[1];
	if ( ! in_array( $v, array( 1, 2 ), true ) || ! in_array( $r, array( 2, 3 ), true ) ) {
		return '';
	}
	$length      = ( 2 === $v && preg_match( '#/Length\s+(\d+)#', $dict, $lm ) ) ? (int) $lm[1] : 40;
	$n           = 2 === $r ? 5 : (int) ( $length / 8 );
	list( $own ) = clc_pdf_read_string( $dict, $o[1][1] );
	$pad         = "\x28\xBF\x4E\x5E\x4E\x75\x8A\x41\x64\x00\x4E\x56\xFF\xFA\x01\x08\x2E\x2E\x00\xB6\xD0\x68\x3E\x80\x2F\x0C\xA9\xFE\x64\x53\x69\x7A";
	$key         = substr( md5( $pad . substr( $own, 0, 32 ) . pack( 'V', (int) $p[1] & 0xFFFFFFFF ) . $id0, true ), 0, $n );
	if ( 3 === $r ) {
		for ( $i = 0; $i < 50; $i++ ) {
			$key = substr( md5( $key, true ), 0, $n );
		}
	}
	// Check the key against /U, so a file with an open password is left alone.
	if ( preg_match( '#/U\s*(<|\()#', $dict, $um, PREG_OFFSET_CAPTURE ) ) {
		list( $user ) = clc_pdf_read_string( $dict, $um[1][1] );
		if ( 2 === $r ) {
			$ok = clc_pdf_rc4( $key, $pad ) === substr( $user, 0, 32 );
		} else {
			$x = clc_pdf_rc4( $key, md5( $pad . $id0, true ) );
			for ( $i = 1; $i <= 19; $i++ ) {
				$k2 = '';
				for ( $b = 0; $b < $n; $b++ ) {
					$k2 .= chr( ord( $key[ $b ] ) ^ $i );
				}
				$x = clc_pdf_rc4( $k2, $x );
			}
			$ok = substr( $x, 0, 16 ) === substr( $user, 0, 16 );
		}
		if ( ! $ok ) {
			return '';
		}
	}

	ksort( $objects );
	$out     = ( preg_match( '#^%PDF-(\d\.\d)#', $src, $hm ) ? '%PDF-' . $hm[1] : '%PDF-1.4' ) . "\n%\xE2\xE3\xCF\xD3\n";
	$offsets = array();
	foreach ( $objects as $num => $obj ) {
		if ( $num === $enc_num ) {
			continue;
		}
		list( $gen, $body ) = $obj;
		$okey               = substr( md5( $key . substr( pack( 'V', $num ), 0, 3 ) . substr( pack( 'V', $gen ), 0, 2 ), true ), 0, min( $n + 5, 16 ) );
		$data               = '';
		$at                 = strpos( $body, 'stream' );
		if ( false !== $at && preg_match( '#stream\r?\n#', $body, $sm, PREG_OFFSET_CAPTURE, $at ) && $sm[0][1] === $at ) {
			$from = $at + strlen( $sm[0][0] );
			$to   = strrpos( $body, 'endstream' );
			$to   = false === $to || $to < $from ? strlen( $body ) : $to;
			$raw  = substr( $body, $from, $to - $from );
			if ( preg_match( '#/Length\s+(\d+)\b(?!\s+\d+\s+R)#', substr( $body, 0, $at ), $lm ) && (int) $lm[1] <= strlen( $raw ) ) {
				$raw = substr( $raw, 0, (int) $lm[1] );
			} else {
				$raw = (string) preg_replace( '#\r?\n$#', '', $raw );
			}
			$data = "stream\n" . clc_pdf_rc4( $okey, $raw ) . "\nendstream\n";
			$body = substr( $body, 0, $at );
		}
		$offsets[ $num ] = array( strlen( $out ), $gen );
		$out            .= $num . ' ' . $gen . " obj\n" . clc_pdf_decrypt_strings( $body, $okey ) . $data . "endobj\n";
	}
	$size = max( array_keys( $objects ) ) + 1;
	$xref = strlen( $out );
	$out .= "xref\n0 " . $size . "\n0000000000 65535 f \n";
	for ( $i = 1; $i < $size; $i++ ) {
		$out .= isset( $offsets[ $i ] ) ? sprintf( "%010d %05d n \n", $offsets[ $i ][0], $offsets[ $i ][1] ) : "0000000000 65535 f \n";
	}
	$out .= 'trailer << /Size ' . $size . ' /Root ' . $root[1] . ( $info ? ' /Info ' . $info : '' ) . " >>\nstartxref\n" . $xref . "\n%%EOF\n";

	$tmp = tempnam( get_temp_dir(), 'clc-pdf' ); // wp_tempnam() lives in wp-admin and is missing in scheduled runs.
	if ( ! $tmp || false === file_put_contents( $tmp, $out ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- temporary copy.
		return '';
	}
	return $tmp;
}
