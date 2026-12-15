<?php
// clc-keycloak 1.0.0: kcsso_create_local_user() and kcsso_person_has_site_access() against small stand-ins for WordPress and
// the Keycloak Admin API (no site, no network).
require_once dirname( __DIR__, 3 ) . '/plugins/clc-keycloak/includes/access-api.php';

// ---- WordPress stand-ins: a user table, options and user meta in globals. ----
$GLOBALS['kcsso_test_users']   = array(); // id => array( login, email, data )
$GLOBALS['kcsso_test_meta']    = array(); // id => array( key => value )
$GLOBALS['kcsso_test_options'] = array( 'default_role' => 'subscriber' );
$GLOBALS['kcsso_test_actions'] = array();
$GLOBALS['kcsso_test_role_caps'] = array(
	'subscriber'    => array( 'read' => true, 'level_0' => true ),
	'administrator' => array( 'read' => true, 'manage_options' => true ),
	'boss'          => array( 'read' => true, 'promote_users' => true ),
);
class WP_User {
	public $ID;
	public $user_login;
	public $user_email;
	public $roles;
	public function __construct( $id, $row ) {
		$this->ID         = $id;
		$this->user_login = $row['user_login'];
		$this->user_email = $row['user_email'];
		$this->roles      = array( $row['role'] );
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action() {}
}
if ( ! function_exists( 'get_role' ) ) {
	function get_role( $role ) {
		if ( isset( $GLOBALS['kcsso_test_role_caps'][ $role ] ) && ( empty( $GLOBALS['kcsso_test_roles'] ) || in_array( $role, $GLOBALS['kcsso_test_roles'], true ) ) ) {
			return (object) array( 'name' => $role, 'capabilities' => $GLOBALS['kcsso_test_role_caps'][ $role ] );
		}
		return in_array( $role, $GLOBALS['kcsso_test_roles'] ?? array(), true ) ? (object) array( 'name' => $role, 'capabilities' => array() ) : null;
	}
}
function get_option( $name, $default = false ) {
	return $GLOBALS['kcsso_test_options'][ $name ] ?? $default;
}
function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['kcsso_test_options'][ $name ] = $value;
	return true;
}
function delete_option( $name ) {
	unset( $GLOBALS['kcsso_test_options'][ $name ] );
	return true;
}
function sanitize_email( $email ) {
	return trim( (string) $email );
}
function is_email( $email ) {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
}
function email_exists( $email ) {
	foreach ( $GLOBALS['kcsso_test_users'] as $id => $row ) {
		if ( strtolower( $row['user_email'] ) === strtolower( $email ) ) {
			return $id;
		}
	}
	return false;
}
function username_exists( $login ) {
	foreach ( $GLOBALS['kcsso_test_users'] as $id => $row ) {
		if ( $row['user_login'] === $login ) {
			return $id;
		}
	}
	return false;
}
function validate_username( $login ) {
	return '' !== $login;
}
function sanitize_user( $login, $strict = false ) {
	$login = (string) preg_replace( '|[^a-z0-9 _.\-@]|i', '', $login );
	return trim( (string) preg_replace( '|\s+|', ' ', $login ) );
}
function sanitize_text_field( $text ) {
	return trim( strip_tags( (string) $text ) );
}
function wp_generate_password( $length = 12, $special = true, $extra = false ) {
	return str_repeat( 'x', $length );
}
function wp_insert_user( $data ) {
	if ( email_exists( $data['user_email'] ) ) {
		return new WP_Error( 'existing_user_email', 'taken' );
	}
	$id                                   = count( $GLOBALS['kcsso_test_users'] ) + 100;
	$GLOBALS['kcsso_test_users'][ $id ]   = $data;
	$GLOBALS['kcsso_test_last_insert']    = $data;
	return $id;
}
function update_user_meta( $id, $key, $value ) {
	$GLOBALS['kcsso_test_meta'][ $id ][ $key ] = $value;
	return true;
}
function get_userdata( $id ) {
	return isset( $GLOBALS['kcsso_test_users'][ $id ] ) ? new WP_User( $id, $GLOBALS['kcsso_test_users'][ $id ] ) : false;
}
function do_action( $hook, ...$args ) {
	$GLOBALS['kcsso_test_actions'][] = array( $hook, $args );
}
require_once dirname( __DIR__, 3 ) . '/plugins/clc-keycloak/includes/create-users.php';

$person = array( 'id' => 'f1e2d3c4-0000-4000-8000-000000000001', 'email' => 'jo@example.com', 'emailVerified' => true, 'firstName' => 'Jo', 'lastName' => 'Smith', 'username' => 'jsmith' );
$GLOBALS['kcsso_test_users'][7] = array( 'user_login' => 'jsmith', 'user_email' => 'someone@example.com', 'role' => 'subscriber' );

$u = kcsso_create_local_user( $person, 'sign-in' );
check( 'create: an account is made', $u instanceof WP_User, true );
$row = $GLOBALS['kcsso_test_last_insert'];
check( 'create: username, email, names, default role', array( $row['user_login'], $row['user_email'], $row['first_name'], $row['last_name'], $row['display_name'], $row['role'] ), array( 'jsmith-2', 'jo@example.com', 'Jo', 'Smith', 'Jo Smith', 'subscriber' ) );
check( 'create: a long random password', strlen( $row['user_pass'] ), 64 );
check( 'create: meta kcsso_created and kcsso_keycloak_id', $GLOBALS['kcsso_test_meta'][ $u->ID ], array( 'kcsso_created' => 'sign-in', 'kcsso_keycloak_id' => 'f1e2d3c4-0000-4000-8000-000000000001' ) );
check( 'create: kcsso_local_user_created fires with the id and person', end( $GLOBALS['kcsso_test_actions'] ), array( 'kcsso_local_user_created', array( $u->ID, $person ) ) );

$e = kcsso_create_local_user( array( 'email' => 'JO@example.com' ) + $person );
check( 'create: an email already used is refused with the account id', array( is_wp_error( $e ) ? $e->get_error_code() : '', is_wp_error( $e ) ? $e->get_error_data() : '' ), array( 'kcsso_exists', $u->ID ) );
$e = kcsso_create_local_user( array( 'email' => '' ) + $person );
check( 'create: no email is refused', is_wp_error( $e ) ? $e->get_error_code() : '', 'kcsso_no_email' );
$e = kcsso_create_local_user( array( 'email' => 'new@example.com', 'emailVerified' => false ) + $person );
check( 'create: an unverified email is refused', is_wp_error( $e ) ? $e->get_error_code() : '', 'kcsso_unverified' );
$e = kcsso_create_local_user( array( 'email' => 'new@example.com', 'emailVerified' => 'true' ) + $person );
check( 'create: "verified" must be really true', is_wp_error( $e ) ? $e->get_error_code() : '', 'kcsso_unverified' );

$GLOBALS['kcsso_test_options']['default_role'] = 'administrator';
$e = kcsso_create_local_user( array( 'email' => 'new@example.com' ) + $person );
check( 'create: a default role of administrator is refused', is_wp_error( $e ) ? $e->get_error_code() : '', 'kcsso_role_refused' );
$GLOBALS['kcsso_test_options']['default_role'] = 'boss';
$e = kcsso_create_local_user( array( 'email' => 'new@example.com' ) + $person );
check( 'create: a default role with powers over users is refused', is_wp_error( $e ) ? $e->get_error_code() : '', 'kcsso_role_refused' );
$GLOBALS['kcsso_test_options']['default_role'] = 'gone';
$u2 = kcsso_create_local_user( array( 'email' => 'Kim@Example.com', 'username' => 'kim@example.com', 'firstName' => '', 'lastName' => '-', 'id' => 'not an id!' ) + $person );
$row = $GLOBALS['kcsso_test_last_insert'];
check( 'create: a missing default role falls back to subscriber', $row['role'], 'subscriber' );
check( 'create: an email-like Keycloak username gives the email\'s first part; no names: the username is shown', array( $row['user_login'], $row['display_name'], $row['last_name'] ), array( 'kim', 'kim', '' ) );
check( 'create: the default is made by the Access roles screen; an odd Keycloak id is not stored', $GLOBALS['kcsso_test_meta'][ $u2->ID ], array( 'kcsso_created' => 'access-screen' ) );
$GLOBALS['kcsso_test_options']['default_role'] = 'subscriber';

// ---- kcsso_person_has_site_access(): Admin API stand-ins. ----
$GLOBALS['kcsso_test_requests'] = array();
$GLOBALS['kcsso_test_answers']  = array(); // path start => array( code, body )
function kcsso_config() {
	return array( 'issuer' => 'https://login.example.test/realms/sites', 'client_id' => 'clc-conference', 'secret' => '' );
}
function kcsso_provision_configured() {
	return true;
}
function kcsso_provision_token() {
	return 'tok';
}
function kcsso_kc_request( $method, $path, $token, $json = null ) {
	$GLOBALS['kcsso_test_requests'][] = $method . ' ' . $path;
	foreach ( $GLOBALS['kcsso_test_answers'] as $start => $answer ) {
		if ( 0 === strpos( $path, $start ) ) {
			return array( 'code' => $answer[0], 'body' => wp_json_encode_stub( $answer[1] ) );
		}
	}
	return array( 'code' => 404, 'body' => '' );
}
function wp_json_encode_stub( $data ) {
	return json_encode( $data );
}
function wp_remote_retrieve_response_code( $res ) {
	return $res['code'];
}
function wp_remote_retrieve_body( $res ) {
	return $res['body'];
}

$GLOBALS['kcsso_test_answers'] = array(
	'/clients?'                                           => array( 200, array( array( 'id' => 'client-uuid-1', 'clientId' => 'clc-conference' ) ) ),
	'/users/person-a/role-mappings/clients/client-uuid-1/composite' => array( 200, array( array( 'name' => 'access' ), array( 'name' => 'clc_conference-admin' ) ) ),
	'/users/person-b/role-mappings/clients/client-uuid-1/composite' => array( 200, array() ),
);
check( 'site access: a person with access (through a group)', kcsso_person_has_site_access( 'person-a' ), true );
check( 'site access: the client was looked up once and kept', array( $GLOBALS['kcsso_test_options']['kcsso_client_uuid'] ?? null, $GLOBALS['kcsso_test_requests'][0] ), array( array( 'client_id' => 'clc-conference', 'id' => 'client-uuid-1' ), 'GET /clients?search=false&clientId=clc-conference' ) );
check( 'site access: a person without access', kcsso_person_has_site_access( 'person-b' ), false );
check( 'site access: the kept client id is used, not looked up again', count( preg_grep( '#^GET /clients#', $GLOBALS['kcsso_test_requests'] ) ), 1 );
$e = kcsso_person_has_site_access( 'person-c' );
check( 'site access: Keycloak could not answer: an error, not false', is_wp_error( $e ) ? $e->get_error_code() : 'no error', 'kcsso_access' );
$e = kcsso_person_has_site_access( '../admin' );
check( 'site access: an odd id is refused before asking Keycloak', is_wp_error( $e ) ? $e->get_error_code() : 'no error', 'kcsso_access' );
$GLOBALS['kcsso_test_options'] = array( 'default_role' => 'subscriber' );
$GLOBALS['kcsso_test_answers'] = array( '/clients?' => array( 403, array() ) );
$e = kcsso_person_has_site_access( 'person-a' );
check( 'site access: the helper client may not look the client up: an error', is_wp_error( $e ) ? $e->get_error_code() : 'no error', 'kcsso_access' );
check( 'site access: the log says what to do', false !== strpos( (string) end( $GLOBALS['kcsso_test_log'] ), 'KCSSO_CLIENT_UUID' ), true );
