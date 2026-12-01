<?php
/**
 * Painel de usuários: colunas de acesso, campos no perfil e aviso de
 * clientes com segmento não classificado.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Admin_Users {

	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_filter( 'manage_users_columns', array( __CLASS__, 'columns' ) );
		add_filter( 'manage_users_custom_column', array( __CLASS__, 'column' ), 10, 3 );
		add_action( 'show_user_profile', array( __CLASS__, 'fields' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'fields' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice_unclassified' ) );
	}

	public static function columns( array $cols ): array {
		$cols['evo_acesso'] = __( 'Acesso EVO Connect', 'evo-connect' );
		return $cols;
	}

	public static function column( $out, string $col, int $user_id ) {
		if ( 'evo_acesso' !== $col ) {
			return $out;
		}
		$state = Membership::state( $user_id );
		$labels = array(
			'ativo'       => __( 'Ativo', 'evo-connect' ),
			'pendente'    => __( 'Aguardando confirmação do e-mail', 'evo-connect' ),
			'bloqueado'   => __( 'Bloqueado', 'evo-connect' ),
			'expirado'    => __( 'Vencido', 'evo-connect' ),
			'reconfirmar' => __( 'Precisa reconfirmar o e-mail', 'evo-connect' ),
			'livre'       => __( 'Sem controle de validade', 'evo-connect' ),
		);
		$txt = $labels[ $state['code'] ] ?? '';
		if ( $state['until'] ) {
			$txt .= '<br><small>' . esc_html( sprintf( __( 'até %s', 'evo-connect' ), Membership::format_date( $state['until'] ) ) ) . '</small>';
		}
		return $txt;
	}

	public static function fields( \WP_User $user ): void {
		if ( ! current_user_can( 'edit_users' ) ) {
			return;
		}
		$uid     = $user->ID;
		$state   = Membership::state( $uid );
		$history = array_reverse( (array) get_user_meta( $uid, '_evo_history', true ) );
		wp_nonce_field( 'evo_user_' . $uid, '_evo_user_nonce' );
		?>
		<h2>EVO Connect</h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="evo-u-status">Situação</label></th>
				<td>
					<select name="evo_status" id="evo-u-status">
						<option value="" <?php selected( Membership::meta( $uid, 'status' ), '' ); ?>>Sem controle de validade (acesso pela função)</option>
						<option value="ativo" <?php selected( Membership::meta( $uid, 'status' ), 'ativo' ); ?>>Ativo</option>
						<option value="pendente" <?php selected( Membership::meta( $uid, 'status' ), 'pendente' ); ?>>Aguardando confirmação do e-mail</option>
						<option value="bloqueado" <?php selected( Membership::meta( $uid, 'status' ), 'bloqueado' ); ?>>Bloqueado</option>
					</select>
					<p class="description">Situação calculada agora: <strong><?php echo esc_html( $state['code'] ); ?></strong>. Médico, HOF ou Colaborador se escolhe no campo "Função" acima.</p>
				</td>
			</tr>
			<tr>
				<th><label for="evo-u-until">Acesso válido até</label></th>
				<td>
					<input type="date" name="evo_access_until" id="evo-u-until" value="<?php echo esc_attr( (string) Membership::meta( $uid, 'access_until' ) ); ?>">
					<p class="description">Clientes. Para colaboradores vale a data da última confirmação de e-mail: <?php echo esc_html( Membership::format_date( (string) Membership::meta( $uid, 'colab_confirmed' ) ) ?: '–' ); ?>.</p>
				</td>
			</tr>
			<tr>
				<th><label for="evo-u-doc">CPF/CNPJ da compra</label></th>
				<td><input type="text" name="evo_documento" id="evo-u-doc" value="<?php echo esc_attr( (string) Membership::meta( $uid, 'documento' ) ); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="evo-u-tel">Telefone</label></th>
				<td><input type="text" name="evo_telefone" id="evo-u-tel" value="<?php echo esc_attr( (string) Membership::meta( $uid, 'telefone' ) ); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th>Mercos</th>
				<td>
					<p>ID do cliente: <code><?php echo esc_html( (string) Membership::meta( $uid, 'mercos_id', '–' ) ); ?></code> · Segmento: <code><?php echo esc_html( (string) Membership::meta( $uid, 'segmento', '–' ) ); ?></code> · Último pedido: <code><?php echo esc_html( (string) Membership::meta( $uid, 'last_order', '–' ) ); ?></code> <?php echo esc_html( Membership::format_date( (string) Membership::meta( $uid, 'last_order_date' ) ) ); ?></p>
					<label><input type="checkbox" name="evo_check_now" value="1"> Verificar compras no Mercos ao salvar</label>
					<?php if ( Membership::PENDENTE === Membership::meta( $uid, 'status' ) ) : ?>
						<br><label><input type="checkbox" name="evo_resend" value="1"> Reenviar e-mail de confirmação ao salvar</label>
					<?php endif; ?>
				</td>
			</tr>
			<?php if ( $history ) : ?>
				<tr>
					<th>Histórico</th>
					<td>
						<ul style="margin:0">
							<?php foreach ( array_slice( $history, 0, 15 ) as $h ) : ?>
								<li><code><?php echo esc_html( (string) ( $h['t'] ?? '' ) ); ?></code> <?php echo esc_html( (string) ( $h['e'] ?? '' ) ); ?> <?php echo esc_html( (string) ( $h['d'] ?? '' ) ); ?></li>
							<?php endforeach; ?>
						</ul>
					</td>
				</tr>
			<?php endif; ?>
		</table>
		<?php
	}

	public static function save( int $uid ): void {
		if ( ! current_user_can( 'edit_users' ) || ! isset( $_POST['_evo_user_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_evo_user_nonce'] ) ), 'evo_user_' . $uid ) ) {
			return;
		}
		$status = sanitize_key( wp_unslash( $_POST['evo_status'] ?? '' ) );
		if ( in_array( $status, array( '', 'ativo', 'pendente', 'bloqueado' ), true ) ) {
			if ( '' === $status ) {
				delete_user_meta( $uid, '_evo_status' );
			} elseif ( Membership::meta( $uid, 'status' ) !== $status ) {
				Membership::set( $uid, 'status', $status );
				Membership::log( $uid, 'admin', 'Situação alterada para ' . $status . ' por ' . wp_get_current_user()->user_login );
			}
		}

		$until = sanitize_text_field( wp_unslash( $_POST['evo_access_until'] ?? '' ) );
		if ( '' === $until ) {
			delete_user_meta( $uid, '_evo_access_until' );
		} elseif ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) && Membership::meta( $uid, 'access_until' ) !== $until ) {
			Membership::set( $uid, 'access_until', $until );
			Membership::log( $uid, 'admin', 'Acesso até ' . $until . ' por ' . wp_get_current_user()->user_login );
		}

		$doc = Mercos::digits( sanitize_text_field( wp_unslash( $_POST['evo_documento'] ?? '' ) ) );
		$doc ? Membership::set( $uid, 'documento', $doc ) : delete_user_meta( $uid, '_evo_documento' );
		Membership::set( $uid, 'telefone', sanitize_text_field( wp_unslash( $_POST['evo_telefone'] ?? '' ) ) );

		if ( ! empty( $_POST['evo_check_now'] ) ) {
			delete_user_meta( $uid, '_evo_checked' );
			Membership::check_renewal( $uid );
		}
		if ( ! empty( $_POST['evo_resend'] ) ) {
			Membership::send_confirmation( $uid );
		}
	}

	/** Clientes que entraram com segmento não mapeado. */
	public static function notice_unclassified(): void {
		if ( ! current_user_can( 'list_users' ) ) {
			return;
		}
		$count = get_transient( 'evo_unclassified_count' );
		if ( false === $count ) {
			$count = (int) ( count_users()['avail_roles']['evo_profissional'] ?? 0 );
			set_transient( 'evo_unclassified_count', $count, 10 * MINUTE_IN_SECONDS );
		}
		if ( ! $count ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
			esc_html( sprintf( _n( '%d cliente do EVO Connect entrou com um segmento do Mercos que não é Médico nem HOF e vê só as aulas para todos.', '%d clientes do EVO Connect entraram com um segmento do Mercos que não é Médico nem HOF e veem só as aulas para todos.', $count, 'evo-connect' ), $count ) ),
			esc_url( admin_url( 'users.php?role=evo_profissional' ) ),
			esc_html__( 'Classificar agora', 'evo-connect' )
		);
	}
}
