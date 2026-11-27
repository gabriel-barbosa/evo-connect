<?php
/**
 * Página da aula. Se houver um template "Single" para aulas no Elementor Pro,
 * ele é usado (insira o shortcode [evo_aula] nele).
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! evo_theme_location( 'single' ) ) :
	?>
	<main class="evo-container evo-page evo-page--aula">
		<?php
		while ( have_posts() ) :
			the_post();
			echo EvoConnect\Render::aula( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput
		endwhile;
		?>
	</main>
	<?php
endif;

get_footer();
