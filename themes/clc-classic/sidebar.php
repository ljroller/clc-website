<?php
/**
 * Right sidebar (pages and front page): Devotions list + Site Updates dropdown.
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<aside id="widgets" class="grid col-300 fit" role="complementary">
	<?php
	clc_classic_recent_posts(
		array(
			'id'            => 'rpwe_widget-2',
			'title'         => __( 'Devotions', 'clc-classic' ),
			'query'         => array(
				'tag_id'         => 330,
				'posts_per_page' => 7,
				'orderby'        => 'date',
				'order'          => 'DESC',
			),
			'excerpt'       => true,
			'length'        => 10,
			'date_relative' => true,
			'readmore'      => true,
		)
	);
	clc_classic_archive_dropdown();
	?>
</aside><!-- end of #widgets -->
