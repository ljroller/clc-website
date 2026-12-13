<?php
/**
 * Search results: posts, pages and the text inside PDF files (CLC Core search index).
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! clc_search_ready() ) {
	require get_template_directory() . '/index.php';
	return;
}

$clc_query   = get_search_query( false );
$clc_kind    = clc_search_kind();
$clc_page    = clc_search_page();
$clc_per     = 15;
$clc_results = clc_search(
	$clc_query,
	array(
		'kind'     => $clc_kind,
		'page'     => $clc_page,
		'per_page' => $clc_per,
	)
);
$clc_all     = $clc_results['counts']['post'] + $clc_results['counts']['pdf'];
$clc_tabs    = array(
	''     => array( __( 'All', 'clc' ), $clc_all ),
	'post' => array( __( 'Articles and pages', 'clc' ), $clc_results['counts']['post'] ),
	'pdf'  => array( __( 'PDF issues and papers', 'clc' ), $clc_results['counts']['pdf'] ),
);

get_header();
?>
<main id="main">
	<header class="listing-head">
		<div class="wrap">
			<?php clc_breadcrumbs(); ?>
			<p class="eyebrow"><?php esc_html_e( 'Search', 'clc' ); ?></p>
			<h1>
				<?php
				if ( '' !== trim( $clc_query ) ) {
					/* translators: %s: search terms. */
					printf( esc_html__( 'Results for “%s”', 'clc' ), esc_html( $clc_query ) );
				} else {
					esc_html_e( 'Search the site', 'clc' );
				}
				?>
			</h1>
			<?php get_search_form(); ?>
			<p class="search-help"><?php esc_html_e( 'Searches articles, devotions and pages, and the text inside the PDF issues. Put words in quotes to find an exact phrase.', 'clc' ); ?></p>
		</div>
	</header>

	<div class="wrap listing">
		<?php if ( $clc_all ) : ?>
			<nav class="search-tabs" aria-label="<?php esc_attr_e( 'Show results from', 'clc' ); ?>">
				<?php foreach ( $clc_tabs as $clc_key => $clc_tab ) : ?>
					<a href="<?php echo esc_url( clc_search_url( $clc_key ) ); ?>"<?php echo $clc_key === $clc_kind ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $clc_tab[0] ); ?> <span class="count"><?php echo esc_html( number_format_i18n( $clc_tab[1] ) ); ?></span></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<?php if ( $clc_results['items'] ) : ?>
			<ol class="entries search-results">
				<?php foreach ( $clc_results['items'] as $clc_item ) : ?>
					<?php if ( 'pdf' === $clc_item['kind'] ) : ?>
						<?php $clc_pdf = clc_search_pdf_display( $clc_item ); ?>
						<li class="entry is-pdf">
							<p class="eyebrow"><?php esc_html_e( 'PDF', 'clc' ); ?></p>
							<h2><a href="<?php echo esc_url( $clc_pdf['url'] ); ?>"><?php echo esc_html( $clc_pdf['title'] ); ?></a></h2>
							<?php if ( $clc_pdf['home_url'] ) : ?>
								<p class="post-meta">
									<?php
									printf(
										/* translators: %s: link to the page that lists the PDF. */
										esc_html__( 'Listed in %s', 'clc' ),
										'<a href="' . esc_url( $clc_pdf['home_url'] ) . '">' . esc_html( $clc_pdf['home_label'] ) . '</a>'
									);
									?>
								</p>
							<?php endif; ?>
							<p class="summary"><?php echo wp_kses( $clc_item['snippet'], array( 'mark' => array() ) ); ?></p>
						</li>
					<?php else : ?>
						<?php
						$clc_post = get_post( $clc_item['id'] );
						if ( ! $clc_post ) {
							continue;
						}
						setup_postdata( $GLOBALS['post'] = $clc_post ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- loop over own results.
						?>
						<li id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
							<?php clc_post_eyebrow(); ?>
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<?php if ( 'post' === get_post_type() ) : ?>
								<?php clc_post_meta(); ?>
							<?php endif; ?>
							<p class="summary"><?php echo wp_kses( $clc_item['snippet'], array( 'mark' => array() ) ); ?></p>
						</li>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php wp_reset_postdata(); ?>
			</ol>
			<?php
			$clc_pages = (int) ceil( $clc_results['total'] / $clc_per );
			if ( $clc_pages > 1 ) :
				?>
				<nav class="navigation pagination" aria-label="<?php esc_attr_e( 'More results', 'clc' ); ?>">
					<div class="nav-links">
						<?php
						$clc_gap = false;
						for ( $clc_i = 1; $clc_i <= $clc_pages; $clc_i++ ) {
							if ( $clc_i > 2 && $clc_i < $clc_pages - 1 && abs( $clc_i - $clc_page ) > 1 ) {
								if ( ! $clc_gap ) {
									echo '<span class="page-numbers dots">…</span>';
									$clc_gap = true;
								}
								continue;
							}
							$clc_gap = false;
							if ( $clc_i === $clc_page ) {
								echo '<span aria-current="page" class="page-numbers current">' . esc_html( number_format_i18n( $clc_i ) ) . '</span>';
							} else {
								echo '<a class="page-numbers" href="' . esc_url( clc_search_url( $clc_kind, $clc_i ) ) . '">' . esc_html( number_format_i18n( $clc_i ) ) . '</a>';
							}
						}
						?>
					</div>
				</nav>
			<?php endif; ?>
		<?php elseif ( '' !== trim( $clc_query ) ) : ?>
			<div class="empty">
				<p>
					<?php
					if ( ! $clc_results['terms'] ) {
						esc_html_e( 'Please use words of three letters or more.', 'clc' );
					} else {
						esc_html_e( 'Nothing matched every word. Try fewer or different words.', 'clc' );
					}
					?>
				</p>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
