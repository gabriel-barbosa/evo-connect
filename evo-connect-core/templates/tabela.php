<?php
/**
 * Tabela de aplicação (produtos e quantidades).
 *
 * @var array $rows   regiao, plano, produto, diluicao, unica, esq, dir, total, unidade
 * @var array $totals produto, unidade, total
 * @var array $show   plano, diluicao (colunas opcionais)
 */

defined( 'ABSPATH' ) || exit;

$unit  = fn( string $u ) => '<span class="evo-unit">' . esc_html( $u ) . '</span>';
$prod  = fn( array $r ) => '<span class="evo-chip evo-chip--prod"' . ( $r['cor'] ? ' style="--evo-c:' . esc_attr( $r['cor'] ) . ';--evo-c-ink:' . esc_attr( EvoConnect\Products::ink( $r['cor'] ) ) . '"' : '' ) . '>' . esc_html( $r['produto'] ) . '</span>';
$lead  = 2 + ( $show['plano'] ? 1 : 0 ); // Colunas antes dos números no rodapé: região, (plano), produto.
?>
<div class="evo-table-wrap">
	<table class="evo-apl">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Região', 'evo-connect' ); ?></th>
				<?php if ( $show['plano'] ) : ?><th scope="col"><?php esc_html_e( 'Plano', 'evo-connect' ); ?></th><?php endif; ?>
				<th scope="col"><?php esc_html_e( 'Produto', 'evo-connect' ); ?></th>
				<?php if ( $show['diluicao'] ) : ?><th scope="col"><?php esc_html_e( 'Diluição', 'evo-connect' ); ?></th><?php endif; ?>
				<th scope="col" class="n"><?php esc_html_e( 'Esquerdo', 'evo-connect' ); ?></th>
				<th scope="col" class="n"><?php esc_html_e( 'Direito', 'evo-connect' ); ?></th>
				<th scope="col" class="n"><?php esc_html_e( 'Total', 'evo-connect' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td class="reg"><?php echo esc_html( $r['regiao'] ?: '–' ); ?></td>
					<?php if ( $show['plano'] ) : ?><td class="opt<?php echo $r['plano'] ? '' : ' is-empty'; ?>" data-label="<?php esc_attr_e( 'Plano', 'evo-connect' ); ?>"><?php echo esc_html( $r['plano'] ?: '–' ); ?></td><?php endif; ?>
					<td class="prod"><?php echo $prod( $r ); // phpcs:ignore ?></td>
					<?php if ( $show['diluicao'] ) : ?><td class="opt<?php echo $r['diluicao'] ? '' : ' is-empty'; ?>" data-label="<?php esc_attr_e( 'Diluição', 'evo-connect' ); ?>"><?php echo esc_html( $r['diluicao'] ?: '–' ); ?></td><?php endif; ?>
					<?php if ( $r['unica'] ) : ?>
						<td class="n unica" colspan="2" data-label="<?php esc_attr_e( 'Quantidade', 'evo-connect' ); ?>"><?php echo esc_html( evo_format_number( $r['esq'] ) ) . $unit( $r['unidade'] ); // phpcs:ignore ?></td>
					<?php else : ?>
						<td class="n" data-label="<?php esc_attr_e( 'Esquerdo', 'evo-connect' ); ?>"><?php echo esc_html( evo_format_number( $r['esq'] ) ) . $unit( $r['unidade'] ); // phpcs:ignore ?></td>
						<td class="n" data-label="<?php esc_attr_e( 'Direito', 'evo-connect' ); ?>"><?php echo esc_html( evo_format_number( $r['dir'] ) ) . $unit( $r['unidade'] ); // phpcs:ignore ?></td>
					<?php endif; ?>
					<td class="n tot" data-label="<?php esc_attr_e( 'Total', 'evo-connect' ); ?>"><?php echo esc_html( evo_format_number( $r['total'] ) ) . $unit( $r['unidade'] ); // phpcs:ignore ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
		<tfoot>
			<?php foreach ( $totals as $i => $t ) : ?>
				<tr>
					<td class="lbl" data-first="<?php echo 0 === $i ? '1' : '0'; ?>" colspan="<?php echo (int) ( $lead - 1 ); ?>"><?php echo 0 === $i ? esc_html__( 'Total por produto', 'evo-connect' ) : ''; ?></td>
					<td class="prod"><?php echo $prod( $t ); // phpcs:ignore ?></td>
					<?php if ( $show['diluicao'] ) : ?><td class="gap"></td><?php endif; ?>
					<td class="gap"></td>
					<td class="gap"></td>
					<td class="n tot"><?php echo esc_html( evo_format_number( $t['total'] ) ) . $unit( $t['unidade'] ); // phpcs:ignore ?></td>
				</tr>
			<?php endforeach; ?>
		</tfoot>
	</table>
</div>
