<?php
/**
 * Card de série (linha "Séries" da home).
 *
 * @var WP_Term $term
 * @var array   $progress done, total, next, started
 */

defined( 'ABSPATH' ) || exit;

$pct = $progress['total'] ? (int) round( $progress['done'] / $progress['total'] * 100 ) : 0;
?>
<a class="evo-card evo-serie-card" href="<?php echo esc_url( (string) get_term_link( $term ) ); ?>">
	<span class="evo-thumb evo-serie-thumb">
		<?php echo EvoConnect\Series::cover_html( $term ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="evo-serie-stack" aria-hidden="true"></span>
		<span class="evo-thumb-tags"><span class="evo-thumb-type"><?php esc_html_e( 'Série', 'evo-connect' ); ?></span></span>
		<span class="evo-thumb-dur"><?php echo esc_html( sprintf( _n( '%d aula', '%d aulas', $progress['total'], 'evo-connect' ), $progress['total'] ) ); ?></span>
		<?php if ( $progress['started'] && $pct < 100 ) : ?>
			<span class="evo-thumb-prog"><i style="width:<?php echo (int) max( 4, $pct ); ?>%"></i></span>
		<?php endif; ?>
	</span>
	<span class="evo-card-title"><?php echo esc_html( $term->name ); ?></span>
	<span class="evo-card-meta">
		<?php
		if ( $progress['done'] && $progress['done'] >= $progress['total'] ) {
			esc_html_e( 'Série concluída', 'evo-connect' );
		} elseif ( $progress['started'] ) {
			echo esc_html( sprintf( __( '%1$d de %2$d aulas assistidas', 'evo-connect' ), $progress['done'], $progress['total'] ) );
		} else {
			echo esc_html( wp_trim_words( $term->description, 14 ) );
		}
		?>
	</span>
</a>
