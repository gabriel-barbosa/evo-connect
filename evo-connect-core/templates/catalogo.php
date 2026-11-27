<?php
/**
 * Catálogo: busca, filtros e grade.
 *
 * @var array  $filters
 * @var array  $options param => [label, terms]
 * @var int[]  $ids
 * @var int    $total
 * @var int    $pages
 * @var int    $page
 * @var string $action
 */

defined( 'ABSPATH' ) || exit;

$active = array_filter( $filters );
?>
<div class="evo-catalog" data-evo-catalog>
	<form class="evo-filters" action="<?php echo esc_url( $action ); ?>" method="get" role="search">
		<label class="evo-filter-search">
			<?php echo evo_icon( 'search' ); // phpcs:ignore ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Buscar', 'evo-connect' ); ?></span>
			<input type="search" name="q" id="evo-q" value="<?php echo esc_attr( $filters['q'] ); ?>" placeholder="<?php esc_attr_e( 'Buscar aula, produto, tema, palestrante…', 'evo-connect' ); ?>">
		</label>
		<?php foreach ( $options as $param => $opt ) : ?>
			<?php if ( ! $opt['terms'] ) { continue; } ?>
			<label class="evo-filter">
				<span class="evo-filter-label"><?php echo esc_html( $opt['label'] ); ?></span>
				<select name="<?php echo esc_attr( $param ); ?>" id="evo-f-<?php echo esc_attr( $param ); ?>" class="<?php echo $filters[ $param ] ? 'is-active' : ''; ?>">
					<option value=""><?php esc_html_e( 'Todos', 'evo-connect' ); ?></option>
					<?php foreach ( $opt['terms'] as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $filters[ $param ], $slug ); ?>><?php echo esc_html( str_replace( '  ', '– ', $label ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endforeach; ?>
		<a class="evo-filter-clear" href="<?php echo esc_url( $action ); ?>" data-evo-clear <?php echo $active ? '' : 'hidden'; ?>><?php esc_html_e( 'Limpar filtros', 'evo-connect' ); ?></a>
		<noscript><button type="submit" class="evo-btn evo-btn--small"><?php esc_html_e( 'Filtrar', 'evo-connect' ); ?></button></noscript>
	</form>

	<div class="evo-row-head">
		<h2><?php echo $active ? esc_html__( 'Resultados', 'evo-connect' ) : esc_html__( 'Todas as aulas', 'evo-connect' ); ?></h2>
		<span class="evo-row-note evo-count" data-evo-count><?php echo esc_html( sprintf( _n( '%d aula', '%d aulas', $total, 'evo-connect' ), $total ) ); ?></span>
	</div>

	<div data-evo-results aria-live="polite">
		<?php if ( $ids ) : ?>
			<?php echo EvoConnect\Render::grid( $ids ); // phpcs:ignore ?>
		<?php else : ?>
			<p class="evo-empty"><?php esc_html_e( 'Nenhuma aula encontrada com esses filtros. Tente remover um filtro ou buscar outro termo.', 'evo-connect' ); ?></p>
		<?php endif; ?>
	</div>

	<div class="evo-more-wrap">
		<button type="button" class="evo-btn evo-btn--ghost" data-evo-more data-page="<?php echo (int) $page; ?>" data-pages="<?php echo (int) $pages; ?>" <?php echo $page < $pages ? '' : 'hidden'; ?>><?php esc_html_e( 'Carregar mais aulas', 'evo-connect' ); ?></button>
	</div>
</div>
