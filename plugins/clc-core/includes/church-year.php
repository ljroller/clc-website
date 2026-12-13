<?php
/**
 * "Church Year" index: a hierarchical taxonomy for devotions (season or week > day),
 * replacing the old per-day categories such as "8-Trinity---Tuesday".
 *
 * Addresses: /church-year/<term>/ , e.g. /church-year/8-trinity/8-trinity-tuesday/.
 *
 * @package CLC_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'clc_core_register_church_year' );

/**
 * Register the church_year taxonomy on posts.
 */
function clc_core_register_church_year() {
	register_taxonomy(
		'church_year',
		array( 'post' ),
		array(
			'labels'            => array(
				'name'          => __( 'Church Year', 'clc-core' ),
				'singular_name' => __( 'Church Year day', 'clc-core' ),
				'menu_name'     => __( 'Church Year', 'clc-core' ),
				'all_items'     => __( 'All Church Year days', 'clc-core' ),
				'edit_item'     => __( 'Edit Church Year day', 'clc-core' ),
				'add_new_item'  => __( 'Add Church Year day', 'clc-core' ),
				'parent_item'   => __( 'Season or week', 'clc-core' ),
				'search_items'  => __( 'Search Church Year', 'clc-core' ),
				'not_found'     => __( 'No Church Year days found.', 'clc-core' ),
			),
			'description'       => __( 'Where a devotion falls in the church year (season or week, then day).', 'clc-core' ),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'         => 'church-year',
				'with_front'   => false,
				'hierarchical' => true,
			),
		)
	);
}
