<?php
/**
 * Página da série: capa, descrição, progresso e lista de episódios.
 *
 * @var WP_Term $term
 * @var int[]   $episodes
 * @var array   $progress done, total, next, started
 */

defined( 'ABSPATH' ) || exit;

use EvoConnect\Render;
use EvoConnect\Series;

$pct       = $progress['total'] ? (int) round( $progress['done'] / $progress['total'] * 100 ) : 0;
$next      = $progress['next'];
$total_sec = 0;
foreach ( $episodes as $id ) {
	$total_sec += (int) evo_aula_meta( $id, 'duration', 0 );
}
$produtos = array();
foreach ( $episodes as $id ) {
	foreach ( Render::card_data( $id )['produtos'] as $p ) {
		$produtos[ $p->term_id ] = $p;
	}
}
?>
<div class="evo-serie">
	<header class="evo-serie-hero">
		<div class="evo-serie-hero-inner">
			<div class="evo-serie-cover"><?php echo Series::cover_html( $term, 'large' ); // phpcs:ignore ?></div>
			<div class="evo-serie-info">
				<div class="evo-aula-crumb"><span><?php esc_html_e( 'Série', 'evo-connect' ); ?></span><span aria-hidden="true">·</span><span><?php echo esc_html( sprintf( _n( '%d aula', '%d aulas', $progress['total'], 'evo-connect' ), $progress['total'] ) ); ?><?php echo $total_sec ? esc_html( ' · ' . evo_format_duration( $total_sec ) ) : ''; ?></span></div>
				<h1 class="evo-aula-title"><?php echo esc_html( $term->name ); ?></h1>
				<?php if ( $produtos ) : ?>
					<div class="evo-chips evo-aula-chips"><?php foreach ( array_slice( $produtos, 0, 6 ) as $p ) { echo EvoConnect\Products::chip( $p ); } // phpcs:ignore ?></div>
				<?php endif; ?>
				<?php if ( $term->description ) : ?>
					<div class="evo-aula-lead"><?php echo wp_kses_post( wpautop( $term->description ) ); ?></div>
				<?php endif; ?>
				<?php if ( $next ) : ?>
					<div class="evo-aula-actions">
						<a class="evo-btn evo-btn--light" href="<?php echo esc_url( (string) get_permalink( $next ) ); ?>"><?php echo evo_icon( 'play' ); // phpcs:ignore ?>
							<?php
							if ( ! $progress['started'] ) {
								esc_html_e( 'Começar a série', 'evo-connect' );
							} elseif ( $progress['done'] >= $progress['total'] ) {
								esc_html_e( 'Assistir de novo', 'evo-connect' );
							} else {
								echo esc_html( sprintf( __( 'Continuar: episódio %d', 'evo-connect' ), array_search( $next, $episodes, true ) + 1 ) );
							}
							?>
						</a>
					</div>
				<?php endif; ?>
				<?php if ( $progress['started'] ) : ?>
					<div class="evo-serie-progress" role="img" aria-label="<?php echo esc_attr( sprintf( __( '%1$d de %2$d aulas assistidas', 'evo-connect' ), $progress['done'], $progress['total'] ) ); ?>">
						<span><i style="width:<?php echo (int) $pct; ?>%"></i></span>
						<small><?php echo esc_html( sprintf( __( '%1$d de %2$d aulas assistidas', 'evo-connect' ), $progress['done'], $progress['total'] ) ); ?></small>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</header>

	<div class="evo-aula-wrap">
		<section class="evo-aula-sec">
			<h2 class="evo-sec-title"><?php esc_html_e( 'Episódios', 'evo-connect' ); ?></h2>
			<ol class="evo-episodes">
				<?php foreach ( $episodes as $i => $id ) : ?>
					<?php $d = Render::card_data( $id ); ?>
					<li>
						<a class="evo-episode<?php echo $id === $next && $progress['started'] ? ' is-next' : ''; ?>" href="<?php echo esc_url( $d['url'] ); ?>">
							<span class="evo-episode-num"><?php echo (int) ( $i + 1 ); ?></span>
							<span class="evo-thumb evo-episode-thumb">
								<?php echo $d['thumb']; // phpcs:ignore ?>
								<?php if ( $d['completed'] ) : ?><span class="evo-thumb-done"><?php echo evo_icon( 'check', 14 ); // phpcs:ignore ?></span><?php endif; ?>
								<?php if ( $d['duration'] ) : ?><span class="evo-thumb-dur"><?php echo esc_html( $d['duration'] ); ?></span><?php endif; ?>
								<?php if ( $d['percent'] > 0 && ! $d['completed'] ) : ?><span class="evo-thumb-prog"><i style="width:<?php echo (int) $d['percent']; ?>%"></i></span><?php endif; ?>
							</span>
							<span class="evo-episode-body">
								<span class="evo-episode-title"><?php echo esc_html( $d['title'] ); ?><?php if ( $d['is_new'] ) : ?> <span class="evo-badge-new"><?php esc_html_e( 'Novo', 'evo-connect' ); ?></span><?php endif; ?></span>
								<?php $ex = has_excerpt( $id ) ? get_the_excerpt( $id ) : ''; ?>
								<?php if ( $ex ) : ?><span class="evo-episode-text"><?php echo esc_html( wp_trim_words( $ex, 26 ) ); ?></span><?php endif; ?>
								<?php echo Render::chips( $d['produtos'], $d['regioes'], 2, 2 ); // phpcs:ignore ?>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
	</div>
</div>
