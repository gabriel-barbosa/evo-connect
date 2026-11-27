<?php
/**
 * Página inicial.
 * - Se a página inicial for uma página montada no Elementor, ela é exibida.
 * - Senão, mostra a home padrão do EVO Connect (destaque + trilhos).
 */

defined( 'ABSPATH' ) || exit;

get_header();

$front_id = (int) get_option( 'page_on_front' );

if ( 'page' === get_option( 'show_on_front' ) && $front_id && ( evo_is_elementor_page( $front_id ) || trim( (string) get_post_field( 'post_content', $front_id ) ) ) ) {
	while ( have_posts() ) {
		the_post();
		if ( evo_is_elementor_page() ) {
			the_content();
		} else {
			echo '<main class="evo-container evo-page"><div class="evo-entry-content">';
			the_content();
			echo '</div></main>';
		}
	}
} elseif ( class_exists( 'EvoConnect\\Render' ) ) {
	$home = EvoConnect\Render::home();
	// O destaque ocupa a largura toda; os trilhos ficam no container.
	$split = strpos( $home, '<div class="evo-rails">' );
	if ( false !== $split ) {
		echo substr( $home, 0, $split ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<main class="evo-container">' . substr( $home, $split ) . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		echo '<main class="evo-container">' . $home . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

get_footer();
