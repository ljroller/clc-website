<?php
/**
 * Search form (old Responsive markup).
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form method="get" id="searchform" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="s"><?php esc_html_e( 'Search for:', 'clc-classic' ); ?></label>
	<input type="text" class="field" name="s" id="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search here &hellip;', 'clc-classic' ); ?>" />
	<input type="submit" class="submit" name="submit" id="searchsubmit" value="<?php esc_attr_e( 'Go', 'clc-classic' ); ?>" />
</form>
