<?php
/**
 * Tabela de aplicação (produtos e quantidades).
 *
 * @var array $rows   regiao, plano, produto, esq, dir, total, unidade
 * @var array $totals produto, unidade, total
 */

defined( 'ABSPATH' ) || exit;

$unit = fn( string $u ) => '<span class="evo-unit">' . esc_html( $u ) . '</span>';
?>
<div class="evo-table-wrap">
	<table class="evo-apl">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Região', 'evo-connect' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Plano', 'evo-connect' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Produto', 'evo-connect' ); ?></th>
				<th scope="col" class="n"><?php esc_html_e( 'Esquerdo', 'evo-connect' ); ?></th>
				<th scope="col" class="n"><?php esc_html_e( 'Direito', 'evo-connect' ); ?></th>
				<th scope="col" class="n"><?php esc_html_e( 'Total', 'evo-connect' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td class="reg"><?php echo esc_html( $r['regiao'] ); ?></td>
					<td><?php echo esc_html( $r['plano'] ); ?></td>
					<td class="prod"><?php echo esc_html( $r['produto'] ); ?></td>
					<td class="n"><?php echo esc_html( evo_format_number( $r['esq'] ) ) . $unit( $r['unidade'] ); // phpcs:ignore ?></td>
					<td class="n"><?php echo esc_html( evo_format_number( $r['dir'] ) ) . $unit( $r['unidade'] ); // phpcs:ignore ?></td>
					<td class="n tot"><?php echo esc_html( evo_format_number( $r['total'] ) ) . $unit( $r['unidade'] ); // phpcs:ignore ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
		<tfoot>
			<?php foreach ( $totals as $i => $t ) : ?>
				<tr>
					<td class="lbl" colspan="2"><?php echo 0 === $i ? esc_html__( 'Total por produto', 'evo-connect' ) : ''; ?></td>
					<td class="prod"><?php echo esc_html( $t['produto'] ); ?></td>
					<td></td>
					<td></td>
					<td class="n tot"><?php echo esc_html( evo_format_number( $t['total'] ) ) . $unit( $t['unidade'] ); // phpcs:ignore ?></td>
				</tr>
			<?php endforeach; ?>
		</tfoot>
	</table>
</div>
