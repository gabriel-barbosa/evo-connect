<?php
/**
 * Card de aula.
 *
 * @var array $aula     Dados de EvoConnect\Render::card_data().
 * @var bool  $show_new Mostrar a etiqueta "Novo".
 */

$show_new = isset( $show_new ) ? (bool) $show_new : true;

defined( 'ABSPATH' ) || exit;
?>
<a class="evo-card" href="<?php echo esc_url( $aula['url'] ); ?>">
	<span class="evo-thumb">
		<?php echo $aula['thumb']; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML gerado internamente. ?>
		<?php if ( $aula['formato'] || ( $show_new && $aula['is_new'] ) ) : ?>
			<span class="evo-thumb-tags">
				<?php if ( $show_new && $aula['is_new'] ) : ?><span class="evo-thumb-new"><?php esc_html_e( 'Novo', 'evo-connect' ); ?></span><?php endif; ?>
				<?php if ( $aula['formato'] ) : ?><span class="evo-thumb-type"><?php echo esc_html( $aula['formato'] ); ?></span><?php endif; ?>
			</span>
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
	<?php if ( $aula['serie'] ) : ?>
		<span class="evo-card-serie"><?php echo esc_html( sprintf( __( '%1$s · Ep. %2$d', 'evo-connect' ), $aula['serie']['name'], $aula['serie']['ep'] ) ); ?></span>
	<?php endif; ?>
	<span class="evo-card-title"><?php echo esc_html( $aula['title'] ); ?></span>
	<?php echo EvoConnect\Render::chips( $aula['produtos'], $aula['regioes'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</a>
