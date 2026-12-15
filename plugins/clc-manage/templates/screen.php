<?php
/**
 * A Manage page, inside the theme's header and footer. Routed by includes/routing.php, drawn by includes/views.php.
 *
 * @package CLC_Manage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main" class="clc-m">
	<?php do_action( 'clc_manage_nav', clc_manage_current_tab() ); ?>
	<?php clc_manage_render(); ?>
</main>
<?php
get_footer();
