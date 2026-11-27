<?php
/**
 * Card de aula.
 *
 * @var array $aula Dados de EvoConnect\Render::card_data().
 */

defined( 'ABSPATH' ) || exit;
?>
<a class="evo-card" href="<?php echo esc_url( $aula['url'] ); ?>">
	<span class="evo-thumb">
		<?php echo $aula['thumb']; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML gerado internamente. ?>
		<?php if ( $aula['formato'] ) : ?>
			<span class="evo-thumb-type"><?php echo esc_html( $aula['formato'] ); ?></span>
		<?php endif; ?>
		<?php if ( $aula['completed'] ) : ?>
			<span class="evo-thumb-done" title="<?php esc_attr_e( 'Concluída', 'evo-connect' ); ?>"><?php echo evo_icon( 'check', 14 ); // phpcs:ignore ?></span>
		<?php endif; ?>
		<?php if ( $aula['duration'] ) : ?>
			<span class="evo-thumb-dur"><?php echo esc_html( $aula['duration'] ); ?></span>
		<?php endif; ?>
		<?php if ( $aula['percent'] > 0 && ! $aula['completed'] ) : ?>
			<span class="evo-thumb-prog" aria-label="<?php echo esc_attr( sprintf( __( '%d%% assistido', 'evo-connect' ), $aula['percent'] ) ); ?>"><i style="width:<?php echo (int) $aula['percent']; ?>%"></i></span>
		<?php endif; ?>
	</span>
	<span class="evo-card-title"><?php echo esc_html( $aula['title'] ); ?></span>
	<span class="evo-card-sub">
		<?php if ( $aula['produto'] ) : ?><em><?php echo esc_html( $aula['produto'] ); ?></em><?php endif; ?>
		<?php if ( $aula['regiao'] ) : ?><span><?php echo esc_html( $aula['regiao'] ); ?></span><?php endif; ?>
		<?php if ( $aula['refs'] ) : ?><span><?php echo esc_html( sprintf( _n( '%d ref.', '%d ref.', $aula['refs'], 'evo-connect' ), $aula['refs'] ) ); ?></span><?php endif; ?>
	</span>
</a>
