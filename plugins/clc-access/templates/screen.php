<?php
/**
 * The Access roles screen, inside the theme's header and footer. Routed by includes/routing.php, drawn by includes/views.php.
 *
 * @package CLC_Access
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main" class="clc-acc">
	<?php do_action( 'clc_manage_nav', 'roles' ); ?>
	<?php clc_access_render(); ?>
</main>
<?php
get_footer();
