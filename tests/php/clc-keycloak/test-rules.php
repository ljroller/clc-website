<?php
// Password logins once the login pages belong to Keycloak.
check( 'switch off: passwords work as before', kcsso_password_login_blocked( false, false, false ), false );
check( 'switch on: a member typing a password is refused', kcsso_password_login_blocked( true, false, false ), true );
check( 'switch on: an administrator may still use the form', kcsso_password_login_blocked( true, false, true ), false );
check( 'switch on: REST, XML-RPC and cron are not form logins', kcsso_password_login_blocked( true, true, false ), false );

// The record sent to Keycloak.
$p = kcsso_keycloak_user_payload( '  Jo.Smith@Example.COM ', 'Jo', 'Smith', 'Jo S' );
check( 'email is lower-cased and trimmed, and is the username', array( $p['email'], $p['username'] ), array( 'jo.smith@example.com', 'jo.smith@example.com' ) );
check( 'names pass through', array( $p['firstName'], $p['lastName'] ), array( 'Jo', 'Smith' ) );
check( 'trusted email, enabled', array( $p['enabled'], $p['emailVerified'] ), array( true, true ) );
$p = kcsso_keycloak_user_payload( 'a@example.com', '', '', 'Anna Maria Lopez' );
check( 'no names: use the display name', array( $p['firstName'], $p['lastName'] ), array( 'Anna', 'Maria Lopez' ) );
$p = kcsso_keycloak_user_payload( 'solo@example.com', '', '', 'Solo' );
check( 'one-word display name still gives both names', array( $p['firstName'], $p['lastName'] ), array( 'Solo', '-' ) );
$p = kcsso_keycloak_user_payload( 'nobody@example.com', '', '', '' );
check( 'nothing at all: name from the email', array( $p['firstName'], $p['lastName'] ), array( 'nobody', '-' ) );

// People get their WordPress username in Keycloak when Keycloak will take it.
check( 'username allowed: plain', kcsso_username_allowed( 'jsmith' ), true );
check( 'username allowed: a space inside', kcsso_username_allowed( 'Jane Smith' ), true );
check( 'username allowed: dots, dashes, plus, @', kcsso_username_allowed( 'j.smith-2+x@y' ), true );
check( 'username refused: too short', kcsso_username_allowed( 'ab' ), false );
check( 'username refused: leading or trailing space', array( kcsso_username_allowed( ' ab c' ), kcsso_username_allowed( 'ab c ' ) ), array( false, false ) );
check( 'username refused: odd characters', array( kcsso_username_allowed( 'a<b>c' ), kcsso_username_allowed( 'a/b' ), kcsso_username_allowed( "a\"b" ) ), array( false, false, false ) );
$p = kcsso_keycloak_user_payload( 'Jo@Example.com', 'Jo', 'Smith', 'Jo Smith', 'Jo Smith' );
check( 'the WordPress username becomes the Keycloak username, lower-cased', $p['username'], 'jo smith' );
check( 'the email is still the email', $p['email'], 'jo@example.com' );
$p = kcsso_keycloak_user_payload( 'jo@example.com', 'Jo', 'Smith', 'Jo Smith', 'a<b>c' );
check( 'an unusable username falls back to the email', $p['username'], 'jo@example.com' );
$p = kcsso_keycloak_user_payload( 'jo@example.com', 'Jo', 'Smith', 'Jo Smith' );
check( 'no username given: the email', $p['username'], 'jo@example.com' );

// Who may use this site: the role in the token, from membership of the site's group in Keycloak.
check( 'access role present', kcsso_has_access_role( array( 'kcsso_roles' => array( 'access' ) ) ), true );
check( 'other roles are not access', kcsso_has_access_role( array( 'kcsso_roles' => array( 'viewer' ) ) ), false );
check( 'no roles field', kcsso_has_access_role( array( 'email' => 'a@b.c' ) ), false );
check( 'a roles field that is not a list', kcsso_has_access_role( array( 'kcsso_roles' => 'access' ) ), false );
check( 'no claims at all', kcsso_has_access_role( null ), false );

// The email to the administrator when someone is waiting.
list( $subj, $body ) = kcsso_waiting_message( 'Party at the Pickle', 'Jo Smith', 'jo@example.org', 'Pickle site', 'https://login.example.test/admin/master/console/#/sites/users/abc/groups' );
check( 'waiting email subject names the site', $subj, 'Party at the Pickle: someone is waiting for access' );
check( 'waiting email names the person and their address', array( false !== strpos( $body, 'Jo Smith' ), false !== strpos( $body, 'jo@example.org' ) ), array( true, true ) );
check( 'waiting email names the group and has the link', array( false !== strpos( $body, '"Pickle site"' ), false !== strpos( $body, 'users/abc/groups' ) ), array( true, true ) );
check( 'waiting email says what happens if the administrator does nothing', false !== strpos( $body, 'cannot sign in to this site until they are in that group' ), true );

// The email to a person once they are let in.
list( $gs, $gb ) = kcsso_granted_message( 'SLuSH Softball', 'Jo Smith', 'https://slushsoftball.com/' );
check( 'granted email subject', $gs, 'You now have access to SLuSH Softball' );
check( 'granted email greets the person, names the site and gives the address', array( 0 === strpos( $gb, 'Hi Jo Smith,' ), false !== strpos( $gb, 'access to SLuSH Softball' ), false !== strpos( $gb, 'https://slushsoftball.com/' ) ), array( true, true, true ) );
