<?php
/**
 * Plugin Name: CLC Manage
 * Description: The conference site's own Manage area at /manage/, so the people who post never see WordPress's dashboard. Devotions (write, schedule and change daily devotions with their picture, opening verse and church-year day), Posts (sermons, news, Concordia Lutheran articles and papers in any section, with a picture, opening verse, audio and PDF links and PDFs shown on the page), Files (upload PDFs, audio and pictures and copy their links) and Pages (change the text of the site's pages). The Roles tab is the CLC Access screen. Only administrators keep wp-admin and the toolbar; everyone else who opens wp-admin is sent to the Manage area, and Edit links on the site open the Manage area too.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Concordia Lutheran Conference
 * License: GPL-2.0-or-later
 * Text Domain: clc-manage
 *
 * @package CLC_Manage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLC_MANAGE_VERSION', '1.0.0' );
define( 'CLC_MANAGE_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLC_MANAGE_URL', plugin_dir_url( __FILE__ ) );

require_once CLC_MANAGE_DIR . 'includes/rules.php';
require_once CLC_MANAGE_DIR . 'includes/gate.php';
require_once CLC_MANAGE_DIR . 'includes/routing.php';
require_once CLC_MANAGE_DIR . 'includes/save.php';
require_once CLC_MANAGE_DIR . 'includes/views.php';
require_once CLC_MANAGE_DIR . 'includes/views-forms.php';

register_activation_hook( __FILE__, 'clc_manage_activate' );
register_deactivation_hook( __FILE__, 'clc_manage_deactivate' );
