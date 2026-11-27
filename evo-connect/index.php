<?php
/**
 * Template genérico (posts, arquivos e qualquer página sem template próprio).
 */

defined( 'ABSPATH' ) || exit;

get_header();

$location = is_singular() ? 'single' : 'archive';
if ( ! evo_theme_location( $location ) ) :
	?>
	<main class="evo-container evo-page">
		<?php if ( have_posts() ) : ?>
			<?php if ( ! is_singular() ) : ?>
				<h1 class="evo-page-title"><?php the_archive_title(); ?></h1>
			<?php endif; ?>
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'evo-entry' ); ?>>
					<?php if ( is_singular() ) : ?>
						<h1 class="evo-page-title"><?php the_title(); ?></h1>
						<div class="evo-entry-content"><?php the_content(); ?></div>
					<?php else : ?>
						<h2 class="evo-entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="evo-entry-content"><?php the_excerpt(); ?></div>
					<?php endif; ?>
				</article>
			<?php endwhile; ?>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p class="evo-empty"><?php esc_html_e( 'Nada encontrado.', 'evo-connect' ); ?></p>
		<?php endif; ?>
	</main>
	<?php
endif;

get_footer();
