<?php
/**
 * Página da aula: player, descrição, tabela de aplicação, referências,
 * materiais, palestrantes e aulas relacionadas.
 *
 * @var int $aula_id
 */

defined( 'ABSPATH' ) || exit;

use EvoConnect\Render;
use EvoConnect\Aula_Meta;
use EvoConnect\Catalog;

$post_obj     = get_post( $aula_id );
$duration     = (int) evo_aula_meta( $aula_id, 'duration', 0 );
$refs         = Aula_Meta::get_referencias( $aula_id );
$materiais    = array_filter( array_map( 'intval', (array) get_post_meta( $aula_id, '_evo_materiais', true ) ) );
$palestrantes = array_filter( array_map( 'intval', (array) get_post_meta( $aula_id, '_evo_palestrantes', true ) ) );
$tabela       = Render::tabela( $aula_id );
$related      = Catalog::related_ids( $aula_id, 6 );
$content      = apply_filters( 'the_content', $post_obj->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
$tags         = array();
foreach ( array( EVO_TAX_FORMATO, EVO_TAX_CATEGORIA ) as $tax ) {
	$terms = get_the_terms( $aula_id, $tax );
	if ( $terms && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$tags[] = $t;
		}
	}
}
$catalog_url = EvoConnect\Settings::catalog_url();
$param_of    = array_flip( Catalog::params() );
?>
<article class="evo-aula" id="aula-<?php echo (int) $aula_id; ?>">
	<?php echo Render::player( $aula_id ); // phpcs:ignore ?>

	<div class="evo-aula-body">
		<div class="evo-aula-main">
			<?php if ( $tags ) : ?>
				<div class="evo-tags">
					<?php foreach ( $tags as $t ) : ?>
						<a class="evo-pill" href="<?php echo esc_url( add_query_arg( $param_of[ $t->taxonomy ], $t->slug, $catalog_url ) ); ?>"><?php echo esc_html( $t->name ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<h1 class="evo-aula-title"><?php echo esc_html( get_the_title( $aula_id ) ); ?></h1>

			<div class="evo-actions">
				<?php echo Render::save_button( $aula_id ); // phpcs:ignore ?>
			</div>

			<?php if ( trim( wp_strip_all_tags( $content ) ) ) : ?>
				<div class="evo-aula-content"><?php echo $content; // phpcs:ignore ?></div>
			<?php elseif ( has_excerpt( $aula_id ) ) : ?>
				<div class="evo-aula-content"><p><?php echo esc_html( get_the_excerpt( $aula_id ) ); ?></p></div>
			<?php endif; ?>

			<?php if ( $tabela ) : ?>
				<section class="evo-section">
					<h2 class="evo-block-h"><?php esc_html_e( 'Produtos e quantidades', 'evo-connect' ); ?></h2>
					<?php echo $tabela; // phpcs:ignore ?>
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

		<aside class="evo-aula-side">
			<section>
				<h2 class="evo-block-h"><?php esc_html_e( 'Ficha', 'evo-connect' ); ?></h2>
				<dl class="evo-kv">
					<?php
					$ficha = array(
						__( 'Produto', 'evo-connect' ) => evo_term_names( $aula_id, EVO_TAX_PRODUTO ),
						__( 'Região', 'evo-connect' )  => evo_term_names( $aula_id, EVO_TAX_REGIAO ),
						__( 'Duração', 'evo-connect' ) => evo_format_duration( $duration ),
						__( 'Publicado', 'evo-connect' ) => get_the_date( 'M Y', $aula_id ),
					);
					foreach ( $ficha as $label => $value ) :
						if ( ! $value ) {
							continue;
						}
						?>
						<dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd>
					<?php endforeach; ?>
				</dl>
			</section>

			<?php if ( $palestrantes ) : ?>
				<section>
					<h2 class="evo-block-h"><?php echo esc_html( _n( 'Palestrante', 'Palestrantes', count( $palestrantes ), 'evo-connect' ) ); ?></h2>
					<ul class="evo-people">
						<?php foreach ( $palestrantes as $pid ) : ?>
							<?php
							if ( 'publish' !== get_post_status( $pid ) ) {
								continue;
							}
							$sub = array_filter( array( get_post_meta( $pid, '_evo_especialidade', true ), get_post_meta( $pid, '_evo_registro', true ) ) );
							?>
							<li>
								<span class="evo-avatar"><?php echo has_post_thumbnail( $pid ) ? get_the_post_thumbnail( $pid, 'thumbnail', array( 'alt' => '' ) ) : esc_html( mb_substr( get_the_title( $pid ), 0, 1 ) ); // phpcs:ignore ?></span>
								<span><b><?php echo esc_html( get_the_title( $pid ) ); ?></b><?php if ( $sub ) : ?><small><?php echo esc_html( implode( ' · ', $sub ) ); ?></small><?php endif; ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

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
		</aside>
	</div>

	<?php if ( $related ) : ?>
		<section class="evo-section evo-related">
			<?php echo Render::rail( __( 'Aulas relacionadas', 'evo-connect' ), $related ); // phpcs:ignore ?>
		</section>
	<?php endif; ?>
</article>
