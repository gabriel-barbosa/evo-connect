<?php
/**
 * Página da aula.
 *
 * - Topo numa faixa escura: informações à esquerda, vídeo à direita.
 * - Navegação fixa pelas seções que a aula tiver.
 * - Chart do procedimento ao lado da tabela de produtos e quantidades.
 * - Passo a passo em etapas, materiais, referências e aulas relacionadas.
 *
 * @var int $aula_id
 */

defined( 'ABSPATH' ) || exit;

use EvoConnect\Render;
use EvoConnect\Aula_Meta;
use EvoConnect\Catalog;
use EvoConnect\Products;

$post_obj    = get_post( $aula_id );
$data        = Render::card_data( $aula_id );
$refs        = Aula_Meta::get_referencias( $aula_id );
$materiais   = array_values( array_filter( array_map( 'intval', (array) get_post_meta( $aula_id, '_evo_materiais', true ) ), fn( $a ) => (bool) wp_get_attachment_url( $a ) ) );
$tabela      = Render::tabela( $aula_id );
$etapas      = array_values( array_filter( Aula_Meta::get_etapas( $aula_id ), fn( $e ) => ! empty( $e['passos'] ) || ! empty( $e['titulo'] ) ) );
$continua    = (bool) get_post_meta( $aula_id, '_evo_etapas_continua', true ) || ! metadata_exists( 'post', $aula_id, '_evo_etapas_continua' );
$related     = Catalog::related_ids( $aula_id, 10 );
$catalog_url = EvoConnect\Settings::catalog_url();
$param_of    = array_flip( Catalog::params() );
$chart_id    = (int) get_post_meta( $aula_id, '_evo_chart', true );
$chart_id    = $chart_id && wp_attachment_is_image( $chart_id ) ? $chart_id : 0;

// Série: lista de episódios, posição desta aula e próximo episódio.
$serie     = $data['serie'];
$serie_eps = $serie ? EvoConnect\Series::episodes( $serie['id'] ) : array();
$serie_pos = $serie ? array_search( $aula_id, $serie_eps, true ) : false;
$serie_next = ( false !== $serie_pos && isset( $serie_eps[ $serie_pos + 1 ] ) ) ? $serie_eps[ $serie_pos + 1 ] : 0;
if ( $serie && count( $serie_eps ) < 2 ) {
	$serie = null; // Série com uma aula visível só não precisa da lista.
}
$related = array_values( array_diff( $related, $serie_eps ) );

// Texto da aula: resumo no topo, texto completo em "Ler mais".
$content = trim( (string) $post_obj->post_content ) ? apply_filters( 'the_content', $post_obj->post_content ) : ''; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
$excerpt = has_excerpt( $aula_id ) ? get_the_excerpt( $aula_id ) : wp_trim_words( wp_strip_all_tags( $content ), 32 );
$more    = $content && wp_strip_all_tags( $content ) !== $excerpt && str_word_count( wp_strip_all_tags( $content ) ) > str_word_count( $excerpt ) + 5;

// Etiquetas de objetivo/categoria e formato.
$formatos   = get_the_terms( $aula_id, EVO_TAX_FORMATO );
$formato    = ( $formatos && ! is_wp_error( $formatos ) ) ? $formatos[0] : null;
$categorias = get_the_terms( $aula_id, EVO_TAX_CATEGORIA );
$categorias = ( $categorias && ! is_wp_error( $categorias ) ) ? $categorias : array();
$regioes    = get_the_terms( $aula_id, EVO_TAX_REGIAO );
$regioes    = ( $regioes && ! is_wp_error( $regioes ) ) ? $regioes : array();

// Seções presentes (para a navegação).
$sections = array();
if ( $serie ) {
	$sections['serie'] = __( 'Série', 'evo-connect' );
}
if ( $chart_id || $tabela ) {
	$sections['ficha'] = $chart_id && $tabela ? __( 'Chart e quantidades', 'evo-connect' ) : ( $tabela ? __( 'Quantidades', 'evo-connect' ) : __( 'Chart', 'evo-connect' ) );
}
if ( $etapas ) {
	$sections['passo-a-passo'] = __( 'Passo a passo', 'evo-connect' );
}
if ( $materiais ) {
	$sections['materiais'] = __( 'Materiais', 'evo-connect' );
}
if ( $refs ) {
	$sections['referencias'] = __( 'Referências', 'evo-connect' );
}
if ( $related ) {
	$sections['relacionadas'] = __( 'Relacionadas', 'evo-connect' );
}

/** Passo com rótulo antes dos dois-pontos em negrito ("Registro fotográfico: capture..."). */
$step_html = function ( string $t ): string {
	if ( preg_match( '/^([^:]{2,48}):\s+(.+)$/u', $t, $m ) ) {
		return '<b>' . esc_html( $m[1] ) . ':</b> ' . esc_html( $m[2] );
	}
	return esc_html( $t );
};
?>
<article class="evo-aula" id="aula-<?php echo (int) $aula_id; ?>">

	<header class="evo-aula-hero">
		<div class="evo-aula-hero-inner">
			<div class="evo-aula-info">
				<?php if ( $formato ) : ?>
					<div class="evo-aula-crumb">
						<a href="<?php echo esc_url( add_query_arg( 'formato', $formato->slug, $catalog_url ) ); ?>"><?php echo esc_html( $formato->name ); ?></a>
						<?php if ( $regioes ) : ?><span aria-hidden="true">/</span><span><?php echo esc_html( implode( ', ', wp_list_pluck( array_slice( $regioes, 0, 3 ), 'name' ) ) ); ?></span><?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( $serie ) : ?>
					<a class="evo-aula-serie" href="<?php echo esc_url( $serie['url'] ); ?>">
						<?php echo esc_html( sprintf( __( 'Série %1$s · Episódio %2$d de %3$d', 'evo-connect' ), $serie['name'], (int) $serie_pos + 1, count( $serie_eps ) ) ); ?>
					</a>
				<?php endif; ?>

				<h1 class="evo-aula-title"><?php echo esc_html( get_the_title( $aula_id ) ); ?></h1>

				<?php if ( $data['produtos'] || $categorias ) : ?>
					<div class="evo-chips evo-aula-chips">
						<?php foreach ( $data['produtos'] as $p ) : ?>
							<?php echo Products::chip( $p, 'a', add_query_arg( 'produto', $p->slug, $catalog_url ) ); // phpcs:ignore ?>
						<?php endforeach; ?>
						<?php foreach ( $categorias as $c ) : ?>
							<a class="evo-chip evo-chip--obj" href="<?php echo esc_url( add_query_arg( $param_of[ EVO_TAX_CATEGORIA ], $c->slug, $catalog_url ) ); ?>"><?php echo esc_html( $c->name ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( $excerpt ) : ?>
					<div class="evo-aula-lead" data-evo-lead>
						<p class="evo-aula-excerpt"><?php echo esc_html( $excerpt ); ?></p>
						<?php if ( $more ) : ?>
							<div class="evo-aula-full" hidden><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
							<button type="button" class="evo-aula-more" data-evo-lead-toggle aria-expanded="false"><?php esc_html_e( 'Ler mais', 'evo-connect' ); ?></button>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="evo-aula-actions">
					<?php if ( $serie && $serie_next ) : ?>
						<a class="evo-btn evo-btn--light" href="<?php echo esc_url( (string) get_permalink( $serie_next ) ); ?>"><?php esc_html_e( 'Próximo episódio', 'evo-connect' ); ?><?php echo evo_icon( 'chevron', 15 ); // phpcs:ignore ?></a>
					<?php endif; ?>
					<?php echo Render::save_button( $aula_id ); // phpcs:ignore ?>
				</div>
			</div>

			<div class="evo-aula-video">
				<?php echo Render::player( $aula_id ); // phpcs:ignore ?>
			</div>
		</div>
	</header>

	<?php if ( count( $sections ) > 1 ) : ?>
		<nav class="evo-aula-nav" aria-label="<?php esc_attr_e( 'Seções da aula', 'evo-connect' ); ?>" data-evo-pagenav>
			<div class="evo-aula-nav-inner">
				<?php foreach ( $sections as $id => $label ) : ?>
					<a href="#<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</div>
		</nav>
	<?php endif; ?>

	<div class="evo-aula-wrap">

		<?php if ( $serie ) : ?>
			<section class="evo-aula-sec" id="serie">
				<div class="evo-row-head">
					<h2 class="evo-sec-title"><?php echo esc_html( $serie['name'] ); ?></h2>
					<span class="evo-row-note"><?php echo esc_html( sprintf( __( 'Episódio %1$d de %2$d', 'evo-connect' ), (int) $serie_pos + 1, count( $serie_eps ) ) ); ?></span>
					<a class="evo-rail-more" href="<?php echo esc_url( $serie['url'] ); ?>"><?php esc_html_e( 'Ver a série', 'evo-connect' ); ?> <?php echo evo_icon( 'chevron', 14 ); // phpcs:ignore ?></a>
				</div>
				<div class="evo-rail evo-rail--eps" tabindex="0" data-evo-eps>
					<?php foreach ( $serie_eps as $i => $eid ) : ?>
						<?php $d = Render::card_data( $eid ); ?>
						<a class="evo-card evo-ep-card<?php echo $eid === $aula_id ? ' is-current' : ''; ?>" href="<?php echo esc_url( $d['url'] ); ?>" <?php echo $eid === $aula_id ? 'aria-current="page"' : ''; ?>>
							<span class="evo-thumb">
								<?php echo $d['thumb']; // phpcs:ignore ?>
								<span class="evo-thumb-tags"><span class="evo-thumb-type"><?php echo $eid === $aula_id ? esc_html__( 'Assistindo', 'evo-connect' ) : esc_html( sprintf( __( 'Ep. %d', 'evo-connect' ), $i + 1 ) ); ?></span></span>
								<?php if ( $d['completed'] ) : ?><span class="evo-thumb-done"><?php echo evo_icon( 'check', 14 ); // phpcs:ignore ?></span><?php endif; ?>
								<?php if ( $d['duration'] ) : ?><span class="evo-thumb-dur"><?php echo esc_html( $d['duration'] ); ?></span><?php endif; ?>
								<?php if ( $d['percent'] > 0 && ! $d['completed'] ) : ?><span class="evo-thumb-prog"><i style="width:<?php echo (int) $d['percent']; ?>%"></i></span><?php endif; ?>
							</span>
							<span class="evo-card-title"><?php echo esc_html( $d['title'] ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( isset( $sections['ficha'] ) ) : ?>
			<section class="evo-aula-sec" id="ficha">
				<h2 class="evo-sec-title"><?php echo esc_html( $sections['ficha'] ); ?></h2>
				<div class="evo-ficha<?php echo $chart_id && $tabela ? ' has-chart' : ''; ?>">
					<?php if ( $chart_id ) : ?>
						<figure class="evo-chart">
							<button type="button" class="evo-chart-open" data-evo-zoom="<?php echo esc_url( (string) wp_get_attachment_image_url( $chart_id, 'full' ) ); ?>" aria-label="<?php esc_attr_e( 'Ampliar o chart do procedimento', 'evo-connect' ); ?>">
								<?php echo wp_get_attachment_image( $chart_id, 'large', false, array( 'class' => 'evo-chart-img', 'alt' => esc_attr( sprintf( __( 'Chart do procedimento: %s', 'evo-connect' ), get_the_title( $aula_id ) ) ), 'loading' => 'lazy' ) ); ?>
								<span class="evo-chart-hint"><?php echo evo_icon( 'search', 14 ); // phpcs:ignore ?><?php esc_html_e( 'Ampliar', 'evo-connect' ); ?></span>
							</button>
						</figure>
					<?php endif; ?>
					<?php if ( $tabela ) : ?>
						<div class="evo-ficha-table"><?php echo $tabela; // phpcs:ignore ?></div>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $etapas ) : ?>
			<section class="evo-aula-sec" id="passo-a-passo">
				<h2 class="evo-sec-title"><?php esc_html_e( 'Passo a passo', 'evo-connect' ); ?></h2>
				<div class="evo-steps<?php echo 1 === count( $etapas ) ? ' is-single' : ''; ?>">
					<?php $n = 0; ?>
					<?php foreach ( $etapas as $etapa ) : ?>
						<?php $n = $continua ? $n : 0; ?>
						<div class="evo-stage">
							<?php if ( ! empty( $etapa['titulo'] ) ) : ?>
								<h3 class="evo-stage-title"><?php echo esc_html( $etapa['titulo'] ); ?></h3>
							<?php endif; ?>
							<?php if ( ! empty( $etapa['passos'] ) ) : ?>
								<ol class="evo-stage-list" start="<?php echo (int) $n + 1; ?>">
									<?php foreach ( $etapa['passos'] as $passo ) : ?>
										<?php $n++; ?>
										<li class="evo-step"><span class="evo-step-num" aria-hidden="true"><?php echo (int) $n; ?></span><span class="evo-step-txt"><?php echo $step_html( (string) $passo ); // phpcs:ignore ?></span></li>
									<?php endforeach; ?>
								</ol>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $materiais ) : ?>
			<section class="evo-aula-sec" id="materiais">
				<h2 class="evo-sec-title"><?php esc_html_e( 'Materiais', 'evo-connect' ); ?></h2>
				<div class="evo-files evo-files--grid">
					<?php foreach ( $materiais as $att ) : ?>
						<a class="evo-file" href="<?php echo esc_url( (string) wp_get_attachment_url( $att ) ); ?>" target="_blank" rel="noopener"><?php echo evo_icon( 'file' ); // phpcs:ignore ?><span><?php echo esc_html( get_the_title( $att ) ); ?></span></a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $refs ) : ?>
			<section class="evo-aula-sec" id="referencias">
				<h2 class="evo-sec-title"><?php esc_html_e( 'Referências bibliográficas', 'evo-connect' ); ?></h2>
				<ol class="evo-refs">
					<?php foreach ( $refs as $ref ) : ?>
						<li><span><?php echo Render::format_reference( $ref ); // phpcs:ignore ?></span></li>
					<?php endforeach; ?>
				</ol>
			</section>
		<?php endif; ?>

		<?php if ( $tabela || $etapas ) : ?>
			<p class="evo-aula-notice"><?php echo evo_icon( 'lock', 15 ); // phpcs:ignore ?><span><?php esc_html_e( 'Conteúdo técnico destinado exclusivamente a profissionais de saúde habilitados. As quantidades são referência do protocolo e devem ser ajustadas à anatomia de cada paciente.', 'evo-connect' ); ?></span></p>
		<?php endif; ?>

		<?php if ( $related ) : ?>
			<section class="evo-aula-sec" id="relacionadas">
				<?php echo Render::rail( __( 'Aulas relacionadas', 'evo-connect' ), $related ); // phpcs:ignore ?>
			</section>
		<?php endif; ?>
	</div>
</article>
<dialog class="evo-zoom" data-evo-zoom-dialog aria-label="<?php esc_attr_e( 'Chart do procedimento ampliado', 'evo-connect' ); ?>">
	<button type="button" class="evo-zoom-close" data-evo-zoom-close aria-label="<?php esc_attr_e( 'Fechar', 'evo-connect' ); ?>"><?php echo evo_icon( 'x', 20 ); // phpcs:ignore ?></button>
	<img src="" alt="">
</dialog>
