<?php
/**
 * Plugin Name: CLC Access
 * Description: Access roles and officers for the conference site. Registers the Conference admin role and a front-end screen at /manage/roles/ where a Conference admin makes roles (Assign officers, Write posts, Publish posts, Change pages) and gives them to people, and where someone with the Assign officers power gives and takes the roles made there. Each role is a WordPress role and a Keycloak group, changed together through the CLC Keycloak sign-in plugin. Only administrators get the toolbar and wp-admin; everyone else is sent to the Manage area (plugin clc-manage) or home, and lands back where they were after signing in.
 * Version: 1.1.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Concordia Lutheran Conference
 * License: GPL-2.0-or-later
 * Text Domain: clc-access
 *
 * @package CLC_Access
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLC_ACCESS_VERSION', '1.1.0' );
define( 'CLC_ACCESS_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLC_ACCESS_URL', plugin_dir_url( __FILE__ ) );

/** The roles made on the screen: WordPress role => array( label, group, group_id, created ). */
define( 'CLC_ACCESS_OPTION', 'clc_access_roles' );

require_once CLC_ACCESS_DIR . 'includes/rules.php';
require_once CLC_ACCESS_DIR . 'includes/setup.php';
require_once CLC_ACCESS_DIR . 'includes/members.php';
require_once CLC_ACCESS_DIR . 'includes/roles.php';
require_once CLC_ACCESS_DIR . 'includes/routing.php';
require_once CLC_ACCESS_DIR . 'includes/views.php';

register_activation_hook( __FILE__, 'clc_access_activate' );
register_deactivation_hook( __FILE__, 'clc_access_deactivate' );
