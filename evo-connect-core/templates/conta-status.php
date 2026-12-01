<?php
/**
 * Usuário logado sem acesso ativo: vencido, aguardando nova confirmação (colaborador) ou bloqueado.
 *
 * @var array $state code, until
 */

defined( 'ABSPATH' ) || exit;

use EvoConnect\Account;
use EvoConnect\Membership;
use EvoConnect\Settings;

$contact = (string) Settings::get( 'consultant_contact' );
?>
<div class="evo-auth">
	<span class="evo-auth-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>

	<?php if ( 'expirado' === $state['code'] ) : ?>
		<h1 class="evo-auth-title"><?php esc_html_e( 'Seu acesso venceu', 'evo-connect' ); ?></h1>
		<p class="evo-auth-lead">
			<?php
			echo $state['until']
				? esc_html( sprintf( __( 'O acesso ao EVO Connect valeu até %s.', 'evo-connect' ), Membership::format_date( $state['until'] ) ) )
				: esc_html__( 'Seu acesso ao EVO Connect não está ativo.', 'evo-connect' );
			?>
			<?php echo esc_html( sprintf( __( 'Cada compra EVO no seu CPF/CNPJ libera mais %d meses automaticamente.', 'evo-connect' ), (int) Settings::get( 'access_months' ) ) ); ?>
		</p>
		<?php echo Account::notices( 'status' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<form method="post" class="evo-form">
			<input type="hidden" name="evo_action" value="verificar">
			<?php wp_nonce_field( 'evo_verificar', '_evo_nonce' ); ?>
			<button type="submit" class="evo-btn evo-btn--primary evo-btn--block"><?php esc_html_e( 'Já fiz uma nova compra: verificar agora', 'evo-connect' ); ?></button>
		</form>
		<?php if ( $contact ) : ?>
			<p class="evo-muted"><?php echo esc_html( sprintf( __( 'Fale com seu consultor: %s', 'evo-connect' ), $contact ) ); ?></p>
		<?php endif; ?>

	<?php elseif ( 'reconfirmar' === $state['code'] ) : ?>
		<h1 class="evo-auth-title"><?php esc_html_e( 'Confirme seu e-mail corporativo', 'evo-connect' ); ?></h1>
		<p class="evo-auth-lead"><?php esc_html_e( 'Por segurança, colaboradores confirmam o e-mail de tempos em tempos. Enviaremos um link para o seu e-mail.', 'evo-connect' ); ?></p>
		<?php echo Account::notices( 'status' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<form method="post" class="evo-form">
			<input type="hidden" name="evo_action" value="reconfirmar">
			<?php wp_nonce_field( 'evo_reconfirmar', '_evo_nonce' ); ?>
			<button type="submit" class="evo-btn evo-btn--primary evo-btn--block"><?php esc_html_e( 'Enviar link de confirmação', 'evo-connect' ); ?></button>
		</form>

	<?php else : ?>
		<h1 class="evo-auth-title"><?php esc_html_e( 'Acesso não ativo', 'evo-connect' ); ?></h1>
		<p class="evo-auth-lead"><?php esc_html_e( 'Seu acesso está pendente ou bloqueado. Fale com seu consultor EVO.', 'evo-connect' ); ?></p>
		<?php if ( $contact ) : ?>
			<p class="evo-muted"><?php echo esc_html( $contact ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<p class="evo-auth-alt"><a href="<?php echo esc_url( wp_logout_url( Settings::page_url( 'login_page' ) ?: home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Sair e entrar com outra conta', 'evo-connect' ); ?></a></p>
</div>
