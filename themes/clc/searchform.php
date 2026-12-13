<?php
/**
 * Search form.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$clc_search_id = wp_unique_id( 'search-' );
?>
<form class="search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $clc_search_id ); ?>"><?php esc_html_e( 'Search the site', 'clc' ); ?></label>
	<input id="<?php echo esc_attr( $clc_search_id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search the site', 'clc' ); ?>">
	<button type="submit"><?php esc_html_e( 'Search', 'clc' ); ?></button>
</form>
