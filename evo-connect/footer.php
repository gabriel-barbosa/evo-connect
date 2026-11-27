<?php
/**
 * Rodapé. Se houver um rodapé no Theme Builder do Elementor Pro, ele é usado no lugar.
 */

defined( 'ABSPATH' ) || exit;
?>
</div><!-- #evo-main -->
<?php if ( ! evo_theme_location( 'footer' ) ) : ?>
	<footer class="evo-footer">
		<div class="evo-footer-inner">
			<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> EVO Pharma · <?php esc_html_e( 'Conteúdo destinado exclusivamente a profissionais de saúde habilitados.', 'evo-connect' ); ?></span>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'rodape',
				'container'      => false,
				'menu_class'     => 'evo-footer-menu',
				'depth'          => 1,
				'fallback_cb'    => false,
			) );
			?>
		</div>
	</footer>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
