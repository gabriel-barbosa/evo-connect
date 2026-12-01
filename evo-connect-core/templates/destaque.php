<?php
/**
 * Destaques da home (slider quando houver mais de uma aula).
 *
 * @var array[] $slides   dados de Render::card_data() + excerpt + image
 * @var int     $autoplay segundos por slide (0 = não troca sozinho)
 */

defined( 'ABSPATH' ) || exit;

$total = count( $slides );
?>
<section class="evo-hero<?php echo $total > 1 ? ' evo-hero--slider' : ''; ?>" aria-roledescription="carrossel" aria-label="<?php esc_attr_e( 'Destaques', 'evo-connect' ); ?>" data-evo-hero data-autoplay="<?php echo (int) $autoplay; ?>">
	<div class="evo-hero-bg" aria-hidden="true"></div>
	<canvas class="evo-hero-canvas" data-evo-molecules aria-hidden="true"></canvas>

	<div class="evo-hero-track">
		<?php foreach ( $slides as $i => $aula ) : ?>
			<article class="evo-hero-slide<?php echo 0 === $i ? ' is-active' : ''; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( sprintf( __( '%1$d de %2$d', 'evo-connect' ), $i + 1, $total ) ); ?>" <?php echo 0 === $i ? '' : 'aria-hidden="true"'; ?> data-evo-slide>
				<?php if ( $aula['image'] ) : ?>
					<div class="evo-hero-media" aria-hidden="true"><img src="<?php echo esc_url( $aula['image'] ); ?>" alt="" <?php echo 0 === $i ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async"></div>
				<?php endif; ?>
				<div class="evo-hero-inner">
					<div class="evo-eyebrow"><?php esc_html_e( 'Destaque', 'evo-connect' ); ?><?php echo $total > 1 ? esc_html( sprintf( ' · %02d/%02d', $i + 1, $total ) ) : ''; ?></div>
					<h2 class="evo-hero-title"><?php echo esc_html( $aula['title'] ); ?></h2>
					<?php if ( $aula['excerpt'] ) : ?>
						<p class="evo-hero-text"><?php echo esc_html( wp_trim_words( $aula['excerpt'], 40 ) ); ?></p>
					<?php endif; ?>
					<div class="evo-meta-row">
						<?php if ( $aula['produto'] ) : ?><b><?php echo esc_html( $aula['produto'] ); ?></b><?php endif; ?>
						<?php if ( $aula['regiao'] ) : ?><span><?php echo esc_html( $aula['regiao'] ); ?></span><?php endif; ?>
						<?php if ( $aula['formato'] || $aula['duration'] ) : ?><span><?php echo esc_html( trim( $aula['formato'] . ( $aula['formato'] && $aula['duration'] ? ' · ' : '' ) . $aula['duration'] ) ); ?></span><?php endif; ?>
						<?php if ( $aula['refs'] ) : ?><span><?php echo esc_html( sprintf( _n( '%d referência', '%d referências', $aula['refs'], 'evo-connect' ), $aula['refs'] ) ); ?></span><?php endif; ?>
					</div>
					<div class="evo-actions">
						<a class="evo-btn evo-btn--primary" href="<?php echo esc_url( $aula['url'] ); ?>" <?php echo 0 === $i ? '' : 'tabindex="-1"'; ?>><?php echo evo_icon( 'play' ); // phpcs:ignore ?><?php echo $aula['percent'] > 0 && ! $aula['completed'] ? esc_html__( 'Continuar', 'evo-connect' ) : esc_html__( 'Assistir', 'evo-connect' ); ?></a>
						<?php echo str_replace( '<button ', '<button ' . ( 0 === $i ? '' : 'tabindex="-1" ' ), EvoConnect\Render::save_button( (int) $aula['id'] ) ); // phpcs:ignore ?>
					</div>
				</div>
			</article>
		<?php endforeach; ?>
	</div>

	<?php if ( $total > 1 ) : ?>
		<div class="evo-hero-controls">
			<button type="button" class="evo-hero-arrow" data-evo-hero-prev aria-label="<?php esc_attr_e( 'Destaque anterior', 'evo-connect' ); ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg></button>
			<div class="evo-hero-dots" role="tablist" aria-label="<?php esc_attr_e( 'Escolher destaque', 'evo-connect' ); ?>">
				<?php foreach ( $slides as $i => $aula ) : ?>
					<button type="button" role="tab" class="evo-hero-dot<?php echo 0 === $i ? ' is-active' : ''; ?>" data-evo-hero-dot="<?php echo (int) $i; ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( $aula['title'] ); ?>"><i></i></button>
				<?php endforeach; ?>
			</div>
			<button type="button" class="evo-hero-arrow" data-evo-hero-next aria-label="<?php esc_attr_e( 'Próximo destaque', 'evo-connect' ); ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></button>
			<?php if ( $autoplay > 0 ) : ?>
				<button type="button" class="evo-hero-arrow" data-evo-hero-pause aria-label="<?php esc_attr_e( 'Pausar troca automática', 'evo-connect' ); ?>" aria-pressed="false"><svg class="evo-ic-pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg><svg class="evo-ic-play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg></button>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</section>
