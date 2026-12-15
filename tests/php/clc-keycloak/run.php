<?php
/**
 * CLC Keycloak Sign-in (clc-keycloak) tests that run without a site: PKCE, ID token checking, the Ultimate Member status
 * rule, role sync, each site's profile and access role groups, and accounts made at first sign-in. Run by the "Release
 * packages" workflow's checks job (.github/workflows/release.yml); a failure stops the release.
 *   php tests/php/clc-keycloak/run.php
 */
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__, 3 ) . '/plugins/clc-keycloak/includes/jwt.php';
require dirname( __DIR__, 3 ) . '/plugins/clc-keycloak/includes/rules.php';
require dirname( __DIR__, 3 ) . '/plugins/clc-keycloak/includes/profile.php';

// The few WordPress pieces the profile and access checks use. A test sets $GLOBALS['kcsso_test_filters'][ hook ] to a
// callback to stand in for add_filter().
$GLOBALS['kcsso_test_filters'] = array();
function apply_filters( $hook, $value, ...$args ) {
	$cb = $GLOBALS['kcsso_test_filters'][ $hook ] ?? null;
	return $cb ? $cb( $value, ...$args ) : $value;
}
function kcsso_log( $why ) {
	$GLOBALS['kcsso_test_log'][] = $why;
}
class WP_Error {
	public $code;
	public $message;
	public $data;
	public function __construct( $code = '', $message = '', $data = '' ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}
	public function get_error_data() {
		return $this->data;
	}
	public function get_error_code() {
		return $this->code;
	}
	public function get_error_message() {
		return $this->message;
	}
}
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

$GLOBALS['t'] = array( 'pass' => 0, 'fail' => array() );
function check( $name, $got, $want ) {
	if ( $got === $want ) {
		$GLOBALS['t']['pass']++;
	} else {
		$GLOBALS['t']['fail'][] = "$name\n  got:  " . var_export( $got, true ) . "\n  want: " . var_export( $want, true );
	}
}

foreach ( glob( __DIR__ . '/test-*.php' ) as $file ) {
	require $file;
}

$t = $GLOBALS['t'];
if ( $t['fail'] ) {
	echo count( $t['fail'] ) . ' failed, ' . $t['pass'] . " passed:\n\n" . implode( "\n\n", $t['fail'] ) . "\n";
	exit( 1 );
}
echo 'CLC Keycloak Sign-in: all ' . $t['pass'] . " checks passed.\n";
