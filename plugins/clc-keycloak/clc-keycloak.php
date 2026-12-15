<?php
/**
 * Plugin Name:       CLC Keycloak Sign-in
 * Description:       Single sign-on for the Concordia Lutheran Conference site through the shared Keycloak sign-in (one account for every congregation's members, the conference and the other sites). People sign in there and are matched to their account here by verified email. Who may sign in is decided in Keycloak: with KCSSO_REQUIRE_ACCESS on, only people with the sign-in client's "access" role (members of a congregation's members group or of the "Conference site" group) get in. With KCSSO_CREATE_USERS also on, someone who has that access but no account here yet gets a plain account (the site's default role, never administrator) at their first sign-in. At each sign-in the conference's access roles are set from Keycloak (role sync: report only unless KCSSO_ROLE_SYNC is 'on'; administrators are never touched): the built-in role Conference admin (clc_conference-admin, from the "Conference admins" group) and roles made on the Access roles screen (groups named "Conference access: ..."). That screen (the clc-access plugin) changes only the conference's own groups in Keycloak. Settings live in wp-config.php (see below). Until KCSSO_REPLACE_LOGIN is on, the normal login page is untouched and sign-in starts at /?kcsso=start. This is the conference's own copy of the Keycloak Sign-in plugin (keycloak-sso 0.8.0); function, option, meta and hook names are kept the same so fixes can be carried between the copies.
 * Version:           1.0.0
 * Author:            Concordia Lutheran Conference
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * License:           GPL-2.0-or-later
 * Text Domain:       clc-keycloak
 *
 * wp-config.php:
 *     define( 'KCSSO_ISSUER', 'https://login.example.org/realms/sites' );   // the Keycloak realm
 *     define( 'KCSSO_CLIENT_ID', 'clc-conference' );   // also picks the site's profile: clc-conference (the conference; also any unknown id), stlukes-clc, partyatthepickle, slushsoftball
 *     define( 'KCSSO_CLIENT_SECRET', '...' );          // never in git
 *     define( 'KCSSO_REPLACE_LOGIN', false );          // true: the login, password-reset pages and wp-login.php go to Keycloak
 *     define( 'KCSSO_PROVISION_CLIENT_ID', 'wp-provisioner-conference' );   // the helper client that reads and changes people and groups in Keycloak
 *     define( 'KCSSO_PROVISION_CLIENT_SECRET', '...' );                      // never in git
 *     define( 'KCSSO_ACCESS_GROUP', 'Conference site' );  // the Keycloak group that lets people in directly (people in no congregation group)
 *     define( 'KCSSO_REQUIRE_ACCESS', true );           // true: only people with the "access" role on this site's client may sign in here
 *     define( 'KCSSO_CREATE_USERS', true );             // true (with KCSSO_REQUIRE_ACCESS): someone with access but no account here gets one at first sign-in (default false)
 *     define( 'KCSSO_ROLE_SYNC', 'on' );                // report (default): only record what role sync would change (Users > Role sync); 'on': set this site's access roles from Keycloak at sign-in; 'off'
 *     define( 'KCSSO_NOTIFY_EMAIL', 'admin@example.org' );    // optional: who is emailed when someone is waiting for access (default: the site's admin email)
 *     define( 'KCSSO_AUTO_GROUP', false );                     // optional: true: people approved here are put in KCSSO_ACCESS_GROUP straight away
 *     define( 'KCSSO_ROLE_MAP', array( 'clc_conference-admin' => 'clc_conference-admin' ) );   // optional: Keycloak client role => WordPress role, in place of the profile's built-in roles
 *     define( 'KCSSO_CLIENT_UUID', '...' );             // optional: the Keycloak id of this site's client, if the helper client may not look it up (see includes/create-users.php)
 * An administrator can always use the WordPress login form at /wp-login.php?local=1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KCSSO_VERSION', '1.0.0' );
define( 'KCSSO_DIR', plugin_dir_path( __FILE__ ) );

require_once KCSSO_DIR . 'includes/jwt.php';
require_once KCSSO_DIR . 'includes/rules.php';
require_once KCSSO_DIR . 'includes/profile.php';
require_once KCSSO_DIR . 'includes/flow.php';
require_once KCSSO_DIR . 'includes/provision.php';
require_once KCSSO_DIR . 'includes/role-sync.php';
require_once KCSSO_DIR . 'includes/access-api.php';
require_once KCSSO_DIR . 'includes/create-users.php';
