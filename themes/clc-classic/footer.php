<?php
/**
 * Footer: three widget columns, social icon, copyright, as on the old site.
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	</div><!-- end of #wrapper -->
</div><!-- end of #container -->

<footer id="footer" class="clearfix" role="contentinfo">
	<div id="footer-wrapper">
		<div id="content-outer">
			<div id="footer_widget" class="grid col-940">

				<div id="text-14" class="grid col-300 widget_text"><div class="widget-wrapper">
					<div class="textwidget">
						<p><a href="https://mobile-text-alerts.com/clc" target="_blank" rel="noreferrer"><strong><?php esc_html_e( 'Daily Devotion Subscribe / Unsubscribe', 'clc-classic' ); ?></strong></a></p>
						<p><a href="<?php echo esc_url( home_url( '/2016/05/02/morning-evening-prayer/' ) ); ?>"><strong><?php esc_html_e( 'Morning & Evening Prayer', 'clc-classic' ); ?></strong></a></p>
					</div>
				</div></div>

				<?php
				clc_classic_recent_posts(
					array(
						'id'     => 'rpwe_widget-8',
						'title'  => __( 'Outlines of Doctrinal Theology – Contents', 'clc-classic' ),
						'footer' => true,
						'query'  => array(
							'cat'            => 338,
							'posts_per_page' => 250,
							'orderby'        => 'date',
							'order'          => 'DESC',
						),
					)
				);
				?>

				<div id="pages-2" class="fit grid col-300 widget_pages"><div class="fit widget-wrapper"><div class="widget-title"><h3><?php esc_html_e( 'Pages', 'clc-classic' ); ?></h3></div>
					<ul>
						<?php
						wp_list_pages(
							array(
								'title_li'    => '',
								'sort_column' => 'post_title',
							)
						);
						?>
					</ul>
				</div></div>

			</div><!-- end of #footer-widget -->
		</div>

		<div id="content-outer">
			<div class="grid col-940">
				<div class="grid col-540">
					<?php
					if ( has_nav_menu( 'footer-menu' ) ) {
						wp_nav_menu(
							array(
								'container'       => 'nav',
								'container_class' => 'footer-menu-container',
								'container_id'    => 'footer-menu-container',
								'fallback_cb'     => false,
								'menu_class'      => 'footer-menu',
								'theme_location'  => 'footer-menu',
							)
						);
					}
					?>
				</div><!-- end of col-540 -->
				<div class="grid col-380 fit">
					<ul class="social-icons"><li class="facebook-icon"><a href="https://www.facebook.com/concordialutheranconference"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/icons/facebook-icon.png' ); ?>" width="24" height="24" alt="Facebook"></a></li></ul><!-- .social-icons -->
				</div><!-- end of col-380 fit -->
			</div><!-- end of col-940 -->

			<div class="grid col-300 copyright default">
				&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?><a id="copyright_link" href="<?php echo esc_url( home_url( '/' ) ); ?>" title="<?php echo esc_attr( get_bloginfo( 'name', 'display' ) ); ?>"> <?php esc_html_e( 'Concordia Lutheran Conference', 'clc-classic' ); ?> </a>
			</div><!-- end of .copyright -->
			<div class="grid col-300 fit powered">
				<a href="https://cyberchimps.com/responsive-theme/" title="Responsive Theme" rel="noindex, nofollow">Responsive Theme</a> <?php esc_html_e( 'powered by', 'clc-classic' ); ?> <a href="https://wordpress.org/" title="WordPress">WordPress</a>
			</div><!-- end .powered -->
		</div>

	</div><!-- end #footer-wrapper -->
</footer><!-- end #footer -->

<div id="mobile-fullscreen" class="clr">
	<div id="mobile-fullscreen-inner" class="clr">
		<a href="#" class="close">
			<div class="close-icon-wrap">
				<div class="close-icon-inner"></div>
			</div>
		</a>
		<nav class="clr">
			<?php clc_classic_main_nav(); ?>
		</nav>
	</div>
</div>

<?php wp_footer(); ?>
</body>
</html>
