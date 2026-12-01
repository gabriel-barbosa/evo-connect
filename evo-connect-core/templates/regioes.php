<?php
/**
 * Navegação por região: abas com os grupos (Face, Corpo…) e círculos das sub-regiões.
 *
 * @var array  $tree  [ [ term, children[] ], ... ]
 * @var string $title
 * @var string $url   URL do catálogo
 */

defined( 'ABSPATH' ) || exit;

use EvoConnect\Regions;

$link = fn( WP_Term $t ) => add_query_arg( 'regiao', $t->slug, $url );
?>
<section class="evo-regions" data-evo-regions>
	<div class="evo-row-head">
		<h2><?php echo esc_html( $title ); ?></h2>
	</div>
	<div class="evo-region-tabs" role="tablist" aria-label="<?php echo esc_attr( $title ); ?>">
		<?php foreach ( $tree as $i => $node ) : ?>
			<button type="button" role="tab" class="evo-region-tab<?php echo 0 === $i ? ' is-active' : ''; ?>" id="evo-rt-<?php echo (int) $node['term']->term_id; ?>" aria-controls="evo-rp-<?php echo (int) $node['term']->term_id; ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>" data-evo-region-tab><?php echo esc_html( $node['term']->name ); ?></button>
		<?php endforeach; ?>
	</div>
	<?php foreach ( $tree as $i => $node ) : ?>
		<div class="evo-region-panel" role="tabpanel" id="evo-rp-<?php echo (int) $node['term']->term_id; ?>" aria-labelledby="evo-rt-<?php echo (int) $node['term']->term_id; ?>" <?php echo 0 === $i ? '' : 'hidden'; ?>>
			<div class="evo-region-list">
				<a class="evo-region evo-region--all" href="<?php echo esc_url( $link( $node['term'] ) ); ?>">
					<span class="evo-region-circle"><?php echo Regions::circle( $node['term'] ); // phpcs:ignore ?></span>
					<span class="evo-region-name"><?php echo esc_html( $node['children'] ? __( 'Todas', 'evo-connect' ) : $node['term']->name ); ?></span>
				</a>
				<?php foreach ( $node['children'] as $child ) : ?>
					<a class="evo-region" href="<?php echo esc_url( $link( $child ) ); ?>">
						<span class="evo-region-circle"><?php echo Regions::circle( $child ); // phpcs:ignore ?></span>
						<span class="evo-region-name"><?php echo esc_html( $child->name ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
</section>
