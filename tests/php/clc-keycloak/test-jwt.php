<?php
// PKCE: the example from RFC 7636 appendix B.
check( 'PKCE S256 challenge (RFC 7636 example)', kcsso_pkce_challenge( 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk' ), 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM' );
check( 'random strings differ', kcsso_random() === kcsso_random(), false );
check( 'base64url round trip', kcsso_b64url_decode( kcsso_b64url_encode( "\x00\xff\xfe??>>" ) ), "\x00\xff\xfe??>>" );

// A real RSA key pair, a JWKS built from its public half, and tokens signed the way Keycloak signs them.
$res     = openssl_pkey_new( array( 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA ) );
$d       = openssl_pkey_get_details( $res );
$jwks    = array( 'keys' => array(
	array( 'kty' => 'RSA', 'use' => 'sig', 'kid' => 'other', 'n' => kcsso_b64url_encode( random_bytes( 256 ) ), 'e' => 'AQAB' ),
	array( 'kty' => 'RSA', 'use' => 'sig', 'kid' => 'k1', 'n' => kcsso_b64url_encode( $d['rsa']['n'] ), 'e' => kcsso_b64url_encode( $d['rsa']['e'] ) ),
) );
$expect  = array( 'issuer' => 'https://login.example.test/realms/sites', 'client_id' => 'pickle', 'nonce' => 'N1' );
$now     = 1800000000;
$good    = array( 'iss' => $expect['issuer'], 'aud' => 'pickle', 'exp' => $now + 300, 'nonce' => 'N1', 'email' => 'a@example.com', 'email_verified' => true );

function make_token( $res, $claims, $header = array( 'alg' => 'RS256', 'kid' => 'k1' ), $key = null ) {
	$in = kcsso_b64url_encode( json_encode( $header ) ) . '.' . kcsso_b64url_encode( json_encode( $claims ) );
	openssl_sign( $in, $sig, $key ?: $res, OPENSSL_ALGO_SHA256 );
	return $in . '.' . kcsso_b64url_encode( $sig );
}
function verdict( $jwt, $jwks, $expect, $now ) {
	$r = kcsso_verify_id_token( $jwt, $jwks, $expect, $now );
	return $r['ok'] ? 'ok' : $r['error'];
}

check( 'a good token is accepted', verdict( make_token( $res, $good ), $jwks, $expect, $now ), 'ok' );
$r = kcsso_verify_id_token( make_token( $res, $good ), $jwks, $expect, $now );
check( 'claims come back', $r['claims']['email'], 'a@example.com' );
check( 'audience as a list with azp is accepted', verdict( make_token( $res, array_merge( $good, array( 'aud' => array( 'pickle', 'account' ), 'azp' => 'pickle' ) ) ), $jwks, $expect, $now ), 'ok' );
check( 'audience list without our azp is refused', verdict( make_token( $res, array_merge( $good, array( 'aud' => array( 'pickle', 'account' ) ) ) ), $jwks, $expect, $now ), 'wrong authorized party' );
check( 'wrong issuer', verdict( make_token( $res, array_merge( $good, array( 'iss' => 'https://evil.test/realms/sites' ) ) ), $jwks, $expect, $now ), 'wrong issuer' );
check( 'wrong audience', verdict( make_token( $res, array_merge( $good, array( 'aud' => 'softball' ) ) ), $jwks, $expect, $now ), 'wrong audience' );
check( 'expired', verdict( make_token( $res, array_merge( $good, array( 'exp' => $now - 600 ) ) ), $jwks, $expect, $now ), 'token expired' );
check( 'no exp', verdict( make_token( $res, array_diff_key( $good, array( 'exp' => 1 ) ) ), $jwks, $expect, $now ), 'token expired' );
check( 'wrong nonce', verdict( make_token( $res, array_merge( $good, array( 'nonce' => 'N2' ) ) ), $jwks, $expect, $now ), 'wrong nonce' );
check( 'no nonce', verdict( make_token( $res, array_diff_key( $good, array( 'nonce' => 1 ) ) ), $jwks, $expect, $now ), 'wrong nonce' );

$other = openssl_pkey_new( array( 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA ) );
check( 'signed with a different key', verdict( make_token( $res, $good, array( 'alg' => 'RS256', 'kid' => 'k1' ), $other ), $jwks, $expect, $now ), 'bad signature' );
check( 'unknown key id', verdict( make_token( $res, $good, array( 'alg' => 'RS256', 'kid' => 'nope' ) ), $jwks, $expect, $now ), 'signing key not found' );
check( 'alg none refused', verdict( kcsso_b64url_encode( '{"alg":"none"}' ) . '.' . kcsso_b64url_encode( json_encode( $good ) ) . '.' . kcsso_b64url_encode( 'x' ), $jwks, $expect, $now ), 'unexpected signing algorithm' );
check( 'alg HS256 refused', verdict( make_token( $res, $good, array( 'alg' => 'HS256', 'kid' => 'k1' ) ), $jwks, $expect, $now ), 'unexpected signing algorithm' );
$tampered = explode( '.', make_token( $res, $good ) );
$tampered[1] = kcsso_b64url_encode( json_encode( array_merge( $good, array( 'email' => 'admin@example.com' ) ) ) );
check( 'payload changed after signing', verdict( implode( '.', $tampered ), $jwks, $expect, $now ), 'bad signature' );
check( 'garbage', verdict( 'abc', $jwks, $expect, $now ), 'not a token' );
check( 'empty key set', verdict( make_token( $res, $good ), array( 'keys' => array() ), $expect, $now ), 'signing key not found' );

// Who may be let in (Ultimate Member account_status).
check( 'approved may sign in', kcsso_status_allows_login( 'approved' ), true );
check( 'no status may sign in', kcsso_status_allows_login( '' ), true );
check( 'awaiting review may not', kcsso_status_allows_login( 'awaiting_admin_review' ), false );
check( 'rejected may not', kcsso_status_allows_login( 'rejected' ), false );
check( 'inactive may not', kcsso_status_allows_login( 'inactive' ), false );
