<?php
/**
 * Páginas. Páginas montadas no Elementor ocupam a largura toda; as demais
 * usam o container do tema.
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! evo_theme_location( 'single' ) ) :
	while ( have_posts() ) :
		the_post();
		if ( evo_is_elementor_page() ) :
			the_content();
		else :
			?>
			<main class="evo-container evo-page">
				<?php
				$evo_app_page = has_shortcode( get_the_content(), 'evo_catalogo' ) || has_shortcode( get_the_content(), 'evo_home' ) || has_shortcode( get_the_content(), 'evo_perfil' );
				if ( ! has_shortcode( get_the_content(), 'evo_home' ) && ! has_shortcode( get_the_content(), 'evo_perfil' ) ) :
					?>
					<h1 class="evo-page-title"><?php the_title(); ?></h1>
				<?php endif; ?>
				<div class="<?php echo $evo_app_page ? 'evo-app-content' : 'evo-entry-content'; ?>"><?php the_content(); ?></div>
			</main>
			<?php
		endif;
	endwhile;
endif;

get_footer();
