<?php
/**
 * Catálogo de aulas (/aulas) e arquivos de produto, região, formato e categoria.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$term = get_queried_object();

// Página de série: capa, descrição e episódios.
if ( $term instanceof WP_Term && defined( 'EVO_TAX_SERIE' ) && EVO_TAX_SERIE === $term->taxonomy && ! evo_theme_location( 'archive' ) ) {
	echo '<main class="evo-page--aula">' . EvoConnect\Series::page( $term ) . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput
	get_footer();
	return;
}

if ( ! evo_theme_location( 'archive' ) ) :
	$preset = array();
	if ( $term instanceof WP_Term ) {
		$param = array_search( $term->taxonomy, EvoConnect\Catalog::params(), true );
		if ( $param ) {
			$preset[ $param ] = $term->slug;
		}
	}
	?>
	<main class="evo-container evo-page">
		<h1 class="evo-page-title"><?php echo $term instanceof WP_Term ? esc_html( $term->name ) : esc_html__( 'Aulas', 'evo-connect' ); ?></h1>
		<?php if ( $term instanceof WP_Term && $term->description ) : ?>
			<p class="evo-page-lead"><?php echo esc_html( $term->description ); ?></p>
		<?php endif; ?>
		<?php echo EvoConnect\Render::catalog( $preset ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</main>
	<?php
endif;

get_footer();
