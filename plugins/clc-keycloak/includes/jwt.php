<?php
/**
 * The parts of Keycloak sign-in that need no WordPress: PKCE, reading and
 * checking an ID token (RS256 against the realm's published keys), and the
 * rule for who may be let in. Kept apart so they can be tested on their own
 * (tests/php/keycloak-sso/run.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function kcsso_b64url_encode( $bin ) {
	return rtrim( strtr( base64_encode( $bin ), '+/', '-_' ), '=' );
}

function kcsso_b64url_decode( $text ) {
	$pad = strlen( $text ) % 4;
	if ( $pad ) {
		$text .= str_repeat( '=', 4 - $pad );
	}
	return base64_decode( strtr( $text, '-_', '+/' ), true );
}

/** A random URL-safe string, for state, nonce and the PKCE verifier. */
function kcsso_random( $bytes = 32 ) {
	return kcsso_b64url_encode( random_bytes( $bytes ) );
}

/** PKCE S256: base64url(sha256(verifier)). */
function kcsso_pkce_challenge( $verifier ) {
	return kcsso_b64url_encode( hash( 'sha256', $verifier, true ) );
}

function kcsso_der( $tag, $content ) {
	$len = strlen( $content );
	if ( $len < 128 ) {
		$l = chr( $len );
	} else {
		$b = ltrim( pack( 'N', $len ), "\0" );
		$l = chr( 0x80 | strlen( $b ) ) . $b;
	}
	return chr( $tag ) . $l . $content;
}

function kcsso_der_int( $bin ) {
	if ( '' === $bin ) {
		$bin = "\0";
	}
	if ( ord( $bin[0] ) & 0x80 ) {
		$bin = "\0" . $bin;
	}
	return kcsso_der( 0x02, $bin );
}

/** An RSA public key in a JWK (n, e) as a PEM that openssl_verify() accepts. */
function kcsso_jwk_to_pem( $n_b64, $e_b64 ) {
	$n = kcsso_b64url_decode( $n_b64 );
	$e = kcsso_b64url_decode( $e_b64 );
	if ( false === $n || false === $e || '' === $n || '' === $e ) {
		return '';
	}
	$rsa  = kcsso_der( 0x30, kcsso_der_int( $n ) . kcsso_der_int( $e ) );
	$alg  = hex2bin( '300d06092a864886f70d0101010500' );
	$spki = kcsso_der( 0x30, $alg . kcsso_der( 0x03, "\0" . $rsa ) );
	return "-----BEGIN PUBLIC KEY-----\n" . chunk_split( base64_encode( $spki ), 64, "\n" ) . "-----END PUBLIC KEY-----\n";
}

/**
 * Check an ID token and return its claims.
 *
 * $expect: issuer, client_id, nonce. $jwks: the realm's key set (decoded JSON).
 * Returns array( 'ok' => true, 'claims' => array ) or array( 'ok' => false, 'error' => string ).
 */
function kcsso_verify_id_token( $jwt, $jwks, $expect, $now = null, $leeway = 60 ) {
	$now   = null === $now ? time() : $now;
	$fail  = function ( $why ) {
		return array( 'ok' => false, 'error' => $why );
	};
	$parts = explode( '.', (string) $jwt );
	if ( 3 !== count( $parts ) ) {
		return $fail( 'not a token' );
	}
	$header = json_decode( (string) kcsso_b64url_decode( $parts[0] ), true );
	$claims = json_decode( (string) kcsso_b64url_decode( $parts[1] ), true );
	$sig    = kcsso_b64url_decode( $parts[2] );
	if ( ! is_array( $header ) || ! is_array( $claims ) || false === $sig || '' === $sig ) {
		return $fail( 'unreadable token' );
	}
	if ( ( $header['alg'] ?? '' ) !== 'RS256' ) {
		return $fail( 'unexpected signing algorithm' ); // also refuses "none" and HMAC tricks
	}

	$pem = '';
	foreach ( (array) ( $jwks['keys'] ?? array() ) as $key ) {
		if ( ( $key['kty'] ?? '' ) !== 'RSA' || ( isset( $key['use'] ) && 'sig' !== $key['use'] ) ) {
			continue;
		}
		if ( isset( $header['kid'] ) && ( $key['kid'] ?? null ) !== $header['kid'] ) {
			continue;
		}
		$pem = kcsso_jwk_to_pem( $key['n'] ?? '', $key['e'] ?? '' );
		if ( $pem ) {
			break;
		}
	}
	if ( ! $pem ) {
		return $fail( 'signing key not found' );
	}
	if ( 1 !== openssl_verify( $parts[0] . '.' . $parts[1], $sig, $pem, OPENSSL_ALGO_SHA256 ) ) {
		return $fail( 'bad signature' );
	}

	if ( ( $claims['iss'] ?? '' ) !== $expect['issuer'] ) {
		return $fail( 'wrong issuer' );
	}
	$aud = (array) ( $claims['aud'] ?? array() );
	if ( ! in_array( $expect['client_id'], $aud, true ) ) {
		return $fail( 'wrong audience' );
	}
	if ( count( $aud ) > 1 && ( $claims['azp'] ?? '' ) !== $expect['client_id'] ) {
		return $fail( 'wrong authorized party' );
	}
	if ( ! isset( $claims['exp'] ) || $claims['exp'] + $leeway < $now ) {
		return $fail( 'token expired' );
	}
	if ( isset( $claims['nbf'] ) && $claims['nbf'] - $leeway > $now ) {
		return $fail( 'token not valid yet' );
	}
	if ( ! isset( $claims['nonce'] ) || ! hash_equals( (string) $expect['nonce'], (string) $claims['nonce'] ) ) {
		return $fail( 'wrong nonce' );
	}
	return array( 'ok' => true, 'claims' => $claims );
}

/**
 * Ultimate Member keeps who is let in as the user meta account_status
 * ("approved", "awaiting_admin_review", "rejected", "inactive", ...). A user
 * with no status at all (never went through Ultimate Member) is let in.
 */
function kcsso_status_allows_login( $status ) {
	return '' === $status || null === $status || false === $status || 'approved' === $status;
}
