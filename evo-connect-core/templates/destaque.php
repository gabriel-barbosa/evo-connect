<?php
/**
 * Destaque da home.
 *
 * @var array  $aula
 * @var string $excerpt
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="evo-hero">
	<div class="evo-hero-bg" aria-hidden="true"></div>
	<canvas class="evo-hero-canvas" data-evo-molecules aria-hidden="true"></canvas>
	<div class="evo-hero-inner">
		<div class="evo-eyebrow"><?php esc_html_e( 'Destaque', 'evo-connect' ); ?></div>
		<h1 class="evo-hero-title"><?php echo esc_html( $aula['title'] ); ?></h1>
		<?php if ( $excerpt ) : ?>
			<p class="evo-hero-text"><?php echo esc_html( wp_trim_words( $excerpt, 40 ) ); ?></p>
		<?php endif; ?>
		<div class="evo-meta-row">
			<?php if ( $aula['produto'] ) : ?><b><?php echo esc_html( $aula['produto'] ); ?></b><?php endif; ?>
			<?php if ( $aula['regiao'] ) : ?><span><?php echo esc_html( $aula['regiao'] ); ?></span><?php endif; ?>
			<?php if ( $aula['formato'] || $aula['duration'] ) : ?><span><?php echo esc_html( trim( $aula['formato'] . ( $aula['formato'] && $aula['duration'] ? ' · ' : '' ) . $aula['duration'] ) ); ?></span><?php endif; ?>
			<?php if ( $aula['refs'] ) : ?><span><?php echo esc_html( sprintf( _n( '%d referência', '%d referências', $aula['refs'], 'evo-connect' ), $aula['refs'] ) ); ?></span><?php endif; ?>
		</div>
		<div class="evo-actions">
			<a class="evo-btn evo-btn--primary" href="<?php echo esc_url( $aula['url'] ); ?>"><?php echo evo_icon( 'play' ); // phpcs:ignore ?><?php echo $aula['percent'] > 0 && ! $aula['completed'] ? esc_html__( 'Continuar', 'evo-connect' ) : esc_html__( 'Assistir', 'evo-connect' ); ?></a>
			<?php echo EvoConnect\Render::save_button( (int) $aula['id'] ); // phpcs:ignore ?>
		</div>
	</div>
</section>
