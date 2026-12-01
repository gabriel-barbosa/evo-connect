<?php
/**
 * Primeiro acesso (cadastro).
 *
 * @var bool $done Cadastro concluído nesta requisição.
 */

defined( 'ABSPATH' ) || exit;

use EvoConnect\Account;
use EvoConnect\Settings;

$login   = Settings::page_url( 'login_page' ) ?: wp_login_url();
$privacy = Settings::page_url( 'privacy_page' ) ?: get_privacy_policy_url();
?>
<div class="evo-auth">
	<?php if ( $done ) : ?>
		<div class="evo-auth-done">
			<span class="evo-auth-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
			<h1 class="evo-auth-title"><?php esc_html_e( 'Confirme seu e-mail', 'evo-connect' ); ?></h1>
			<p class="evo-auth-lead"><?php esc_html_e( 'Cadastro recebido. Enviamos um link de ativação para o seu e-mail. Clique nele para liberar o acesso.', 'evo-connect' ); ?></p>
			<p class="evo-muted"><?php esc_html_e( 'Não encontrou? Procure na pasta de spam ou lixo eletrônico. O link vale por 48 horas.', 'evo-connect' ); ?></p>
			<a class="evo-btn evo-btn--ghost" href="<?php echo esc_url( $login ); ?>"><?php esc_html_e( 'Ir para o login', 'evo-connect' ); ?></a>
		</div>
	<?php else : ?>
		<h1 class="evo-auth-title"><?php esc_html_e( 'Primeiro acesso', 'evo-connect' ); ?></h1>
		<p class="evo-auth-lead"><?php esc_html_e( 'Crie sua conta com o CPF ou CNPJ usado nas suas compras EVO.', 'evo-connect' ); ?></p>

		<?php echo Account::notices( 'cadastro' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

		<form class="evo-form" method="post" novalidate data-evo-cadastro>
			<input type="hidden" name="evo_action" value="cadastro">
			<?php wp_nonce_field( 'evo_cadastro', '_evo_nonce' ); ?>

			<label class="evo-field">
				<span><?php esc_html_e( 'Nome e sobrenome', 'evo-connect' ); ?></span>
				<input type="text" name="nome" id="evo-c-nome" autocomplete="name" required value="<?php echo esc_attr( Account::old( 'nome' ) ); ?>">
			</label>
			<label class="evo-field">
				<span><?php esc_html_e( 'E-mail', 'evo-connect' ); ?></span>
				<input type="email" name="email" id="evo-c-email" autocomplete="email" required value="<?php echo esc_attr( Account::old( 'email' ) ); ?>">
			</label>
			<div class="evo-form-grid">
				<label class="evo-field">
					<span><?php esc_html_e( 'Telefone', 'evo-connect' ); ?></span>
					<input type="tel" name="telefone" id="evo-c-telefone" autocomplete="tel" inputmode="tel" required data-evo-mask="telefone" value="<?php echo esc_attr( Account::old( 'telefone' ) ); ?>" placeholder="(11) 99999-9999">
				</label>
				<label class="evo-field" data-evo-doc-field>
					<span><?php esc_html_e( 'CPF/CNPJ da compra', 'evo-connect' ); ?></span>
					<input type="text" name="documento" id="evo-c-documento" inputmode="numeric" data-evo-mask="documento" value="<?php echo esc_attr( Account::old( 'documento' ) ); ?>">
				</label>
			</div>
			<p class="evo-colab-hint" data-evo-colab-hint hidden><?php esc_html_e( 'E-mail corporativo identificado: o cadastro será de colaborador, sem CPF/CNPJ.', 'evo-connect' ); ?></p>
			<div class="evo-form-grid">
				<label class="evo-field">
					<span><?php esc_html_e( 'Crie uma senha', 'evo-connect' ); ?></span>
					<input type="password" name="senha" id="evo-c-senha" autocomplete="new-password" minlength="8" required>
					<small><?php esc_html_e( 'Mínimo de 8 caracteres.', 'evo-connect' ); ?></small>
				</label>
				<label class="evo-field">
					<span><?php esc_html_e( 'Repita a senha', 'evo-connect' ); ?></span>
					<input type="password" name="senha2" id="evo-c-senha2" autocomplete="new-password" minlength="8" required>
				</label>
			</div>
			<label class="evo-check evo-check--top">
				<input type="checkbox" name="lgpd" id="evo-c-lgpd" value="1" required>
				<span>
					<?php
					if ( $privacy ) {
						printf(
							/* translators: %s: link da política */
							wp_kses( __( 'Li e aceito a <a href="%s" target="_blank" rel="noopener">política de privacidade</a> e declaro ser profissional de saúde habilitado.', 'evo-connect' ), array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) ) ),
							esc_url( $privacy )
						);
					} else {
						esc_html_e( 'Aceito o uso dos meus dados para acesso à plataforma e declaro ser profissional de saúde habilitado.', 'evo-connect' );
					}
					?>
				</span>
			</label>
			<button type="submit" class="evo-btn evo-btn--primary evo-btn--block"><?php esc_html_e( 'Criar conta', 'evo-connect' ); ?></button>
		</form>
		<p class="evo-auth-alt"><?php esc_html_e( 'Já tem conta?', 'evo-connect' ); ?> <a href="<?php echo esc_url( $login ); ?>"><?php esc_html_e( 'Entrar', 'evo-connect' ); ?></a></p>
	<?php endif; ?>
</div>
