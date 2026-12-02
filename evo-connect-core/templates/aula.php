<?php
/**
 * Página da aula em "modo cinema": player numa faixa escura no topo,
 * conteúdo abaixo e, no desktop, materiais e aulas relacionadas ao lado.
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
$materiais   = array_filter( array_map( 'intval', (array) get_post_meta( $aula_id, '_evo_materiais', true ) ) );
$tabela      = Render::tabela( $aula_id );
$procedimento= (string) get_post_meta( $aula_id, '_evo_procedimento', true );
$chart_id    = (int) get_post_meta( $aula_id, '_evo_chart', true );
$chart_id    = $chart_id && wp_attachment_is_image( $chart_id ) ? $chart_id : 0;
$related     = Catalog::related_ids( $aula_id, 8 );
$content     = apply_filters( 'the_content', $post_obj->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
$catalog_url = EvoConnect\Settings::catalog_url();
$param_of    = array_flip( Catalog::params() );
$has_side    = $materiais || $related;

$tags = array();
foreach ( array( EVO_TAX_FORMATO, EVO_TAX_CATEGORIA ) as $tax ) {
	$terms = get_the_terms( $aula_id, $tax );
	if ( $terms && ! is_wp_error( $terms ) ) {
		$tags = array_merge( $tags, $terms );
	}
}
$regioes = get_the_terms( $aula_id, EVO_TAX_REGIAO );
$regioes = ( $regioes && ! is_wp_error( $regioes ) ) ? $regioes : array();
$meta    = array_filter( array( $data['duration'] ) );
?>
<article class="evo-aula" id="aula-<?php echo (int) $aula_id; ?>">
	<div class="evo-theater">
		<div class="evo-theater-inner">
			<?php echo Render::player( $aula_id ); // phpcs:ignore ?>
		</div>
	</div>

	<div class="evo-aula-wrap">
		<div class="evo-aula-body<?php echo $has_side ? ' has-side' : ''; ?>">
			<div class="evo-aula-main">
				<?php if ( $tags ) : ?>
					<div class="evo-tags">
						<?php foreach ( $tags as $t ) : ?>
							<a class="evo-pill" href="<?php echo esc_url( add_query_arg( $param_of[ $t->taxonomy ], $t->slug, $catalog_url ) ); ?>"><?php echo esc_html( $t->name ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<h1 class="evo-aula-title"><?php echo esc_html( get_the_title( $aula_id ) ); ?></h1>

				<div class="evo-aula-meta">
					<span class="evo-chips">
						<?php foreach ( $data['produtos'] as $p ) : ?>
							<?php echo Products::chip( $p, 'a', add_query_arg( 'produto', $p->slug, $catalog_url ) ); // phpcs:ignore ?>
						<?php endforeach; ?>
						<?php foreach ( $regioes as $r ) : ?>
							<a class="evo-chip evo-chip--reg" href="<?php echo esc_url( add_query_arg( 'regiao', $r->slug, $catalog_url ) ); ?>"><?php echo esc_html( $r->name ); ?></a>
						<?php endforeach; ?>
					</span>
					<?php if ( $meta ) : ?>
						<span class="evo-aula-when"><?php echo esc_html( implode( ' · ', $meta ) ); ?></span>
					<?php endif; ?>
					<span class="evo-aula-actions"><?php echo Render::save_button( $aula_id ); // phpcs:ignore ?></span>
				</div>

				<?php if ( trim( wp_strip_all_tags( $content ) ) ) : ?>
					<div class="evo-aula-content"><?php echo $content; // phpcs:ignore ?></div>
				<?php elseif ( has_excerpt( $aula_id ) ) : ?>
					<div class="evo-aula-content"><p><?php echo esc_html( get_the_excerpt( $aula_id ) ); ?></p></div>
				<?php endif; ?>

				<?php if ( $chart_id ) : ?>
					<section class="evo-section">
						<h2 class="evo-block-h"><?php esc_html_e( 'Chart do procedimento', 'evo-connect' ); ?></h2>
						<figure class="evo-chart">
							<button type="button" class="evo-chart-open" data-evo-zoom="<?php echo esc_url( (string) wp_get_attachment_image_url( $chart_id, 'full' ) ); ?>" aria-label="<?php esc_attr_e( 'Ampliar o chart do procedimento', 'evo-connect' ); ?>">
								<?php echo wp_get_attachment_image( $chart_id, 'large', false, array( 'class' => 'evo-chart-img', 'alt' => esc_attr( sprintf( __( 'Chart do procedimento: %s', 'evo-connect' ), get_the_title( $aula_id ) ) ), 'loading' => 'lazy' ) ); ?>
								<span class="evo-chart-hint"><?php echo evo_icon( 'search', 14 ); // phpcs:ignore ?><?php esc_html_e( 'Clique para ampliar', 'evo-connect' ); ?></span>
							</button>
						</figure>
					</section>
				<?php endif; ?>

				<?php if ( $tabela ) : ?>
					<section class="evo-section">
						<h2 class="evo-block-h"><?php esc_html_e( 'Produtos e quantidades', 'evo-connect' ); ?></h2>
						<?php echo $tabela; // phpcs:ignore ?>
					</section>
				<?php endif; ?>

				<?php if ( trim( wp_strip_all_tags( $procedimento ) ) ) : ?>
					<section class="evo-section">
						<h2 class="evo-block-h"><?php esc_html_e( 'Procedimento técnico', 'evo-connect' ); ?></h2>
						<div class="evo-procedimento"><?php echo wp_kses_post( wpautop( $procedimento ) ); ?></div>
					</section>
				<?php endif; ?>

				<?php if ( $refs ) : ?>
					<section class="evo-section">
						<h2 class="evo-block-h"><?php esc_html_e( 'Referências bibliográficas', 'evo-connect' ); ?></h2>
						<ol class="evo-refs">
							<?php foreach ( $refs as $ref ) : ?>
								<li><span><?php echo Render::format_reference( $ref ); // phpcs:ignore ?></span></li>
							<?php endforeach; ?>
						</ol>
					</section>
				<?php endif; ?>
			</div>

			<?php if ( $has_side ) : ?>
				<aside class="evo-aula-side">
					<?php if ( $materiais ) : ?>
						<section>
							<h2 class="evo-block-h"><?php esc_html_e( 'Materiais', 'evo-connect' ); ?></h2>
							<div class="evo-files">
								<?php foreach ( $materiais as $att ) : ?>
									<?php $url = wp_get_attachment_url( $att ); ?>
									<?php if ( $url ) : ?>
										<a class="evo-file" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo evo_icon( 'file' ); // phpcs:ignore ?><span><?php echo esc_html( get_the_title( $att ) ); ?></span></a>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						</section>
					<?php endif; ?>

					<?php if ( $related ) : ?>
						<section>
							<h2 class="evo-block-h"><?php esc_html_e( 'Aulas relacionadas', 'evo-connect' ); ?></h2>
							<div class="evo-mini-list">
								<?php foreach ( $related as $rid ) : ?>
									<?php $r = Render::card_data( (int) $rid ); ?>
									<a class="evo-mini" href="<?php echo esc_url( $r['url'] ); ?>">
										<span class="evo-thumb evo-mini-thumb">
											<?php echo $r['thumb']; // phpcs:ignore ?>
											<?php if ( $r['duration'] ) : ?><span class="evo-thumb-dur"><?php echo esc_html( $r['duration'] ); ?></span><?php endif; ?>
											<?php if ( $r['percent'] > 0 && ! $r['completed'] ) : ?><span class="evo-thumb-prog"><i style="width:<?php echo (int) $r['percent']; ?>%"></i></span><?php endif; ?>
										</span>
										<span class="evo-mini-body">
											<span class="evo-mini-title"><?php echo esc_html( $r['title'] ); ?></span>
											<?php echo Render::chips( $r['produtos'], array(), 1, 0 ); // phpcs:ignore ?>
											<?php if ( $r['formato'] ) : ?><span class="evo-mini-meta"><?php echo esc_html( $r['formato'] ); ?></span><?php endif; ?>
										</span>
									</a>
								<?php endforeach; ?>
							</div>
						</section>
					<?php endif; ?>
				</aside>
			<?php endif; ?>
		</div>
	</div>
</article>
<dialog class="evo-zoom" data-evo-zoom-dialog aria-label="<?php esc_attr_e( 'Chart do procedimento ampliado', 'evo-connect' ); ?>">
	<button type="button" class="evo-zoom-close" data-evo-zoom-close aria-label="<?php esc_attr_e( 'Fechar', 'evo-connect' ); ?>"><?php echo evo_icon( 'x', 20 ); // phpcs:ignore ?></button>
	<img src="" alt="">
</dialog>
