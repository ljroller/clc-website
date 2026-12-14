<?php
/**
 * Plugin Name: CLC Core
 * Description: Site features for the Concordia Lutheran Conference that must not depend on the theme: the Church Year index for devotions, permanent redirects for retired addresses, a stand-in for the old PDF viewer shortcode, a private theme preview, and site search over posts and the text of PDF files.
 * Version: 1.2.7
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Concordia Lutheran Conference
 * License: GPL-2.0-or-later
 * Text Domain: clc-core
 *
 * @package CLC_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLC_CORE_VERSION', '1.2.7' );
define( 'CLC_CORE_DIR', plugin_dir_path( __FILE__ ) );

require_once CLC_CORE_DIR . 'includes/church-year.php';
require_once CLC_CORE_DIR . 'includes/redirects.php';
require_once CLC_CORE_DIR . 'includes/pdf-embed.php';
require_once CLC_CORE_DIR . 'includes/theme-preview.php';
require_once CLC_CORE_DIR . 'includes/pdf-decrypt.php';
require_once CLC_CORE_DIR . 'includes/search.php';

register_activation_hook( __FILE__, 'clc_core_activate' );
/**
 * Register the taxonomy before flushing so its addresses work straight away.
 */
function clc_core_activate() {
	clc_core_register_church_year();
	flush_rewrite_rules( false );
}

register_deactivation_hook( __FILE__, 'clc_core_deactivate' );
/**
 * Drop the taxonomy's rewrite rules when the plugin is switched off.
 */
function clc_core_deactivate() {
	flush_rewrite_rules( false );
}
