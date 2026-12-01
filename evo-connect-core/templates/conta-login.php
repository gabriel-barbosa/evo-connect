<?php
/**
 * Formulário de login.
 *
 * @var string $redirect
 */

defined( 'ABSPATH' ) || exit;

use EvoConnect\Account;
use EvoConnect\Settings;

$cadastro = Settings::page_url( 'register_page' );
?>
<div class="evo-auth">
	<h1 class="evo-auth-title"><?php esc_html_e( 'Entrar', 'evo-connect' ); ?></h1>
	<p class="evo-auth-lead"><?php esc_html_e( 'Acesse as aulas científicas da EVO com seu e-mail e senha.', 'evo-connect' ); ?></p>

	<?php echo Account::notices( 'login' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<form class="evo-form" method="post" novalidate>
		<input type="hidden" name="evo_action" value="login">
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect ); ?>">
		<?php wp_nonce_field( 'evo_login', '_evo_nonce' ); ?>

		<label class="evo-field">
			<span><?php esc_html_e( 'E-mail', 'evo-connect' ); ?></span>
			<input type="email" name="email" id="evo-login-email" autocomplete="username" required value="<?php echo esc_attr( Account::old( 'email' ) ); ?>">
		</label>
		<label class="evo-field">
			<span><?php esc_html_e( 'Senha', 'evo-connect' ); ?></span>
			<span class="evo-pass">
				<input type="password" name="senha" id="evo-login-senha" autocomplete="current-password" required>
				<button type="button" class="evo-pass-toggle" data-evo-pass-toggle aria-label="<?php esc_attr_e( 'Mostrar senha', 'evo-connect' ); ?>"><?php esc_html_e( 'Mostrar', 'evo-connect' ); ?></button>
			</span>
		</label>
		<div class="evo-form-row">
			<label class="evo-check"><input type="checkbox" name="lembrar" id="evo-login-lembrar" value="1" checked> <?php esc_html_e( 'Manter conectado', 'evo-connect' ); ?></label>
			<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Esqueci minha senha', 'evo-connect' ); ?></a>
		</div>
		<button type="submit" class="evo-btn evo-btn--primary evo-btn--block"><?php esc_html_e( 'Entrar', 'evo-connect' ); ?></button>
	</form>

	<?php if ( $cadastro ) : ?>
		<p class="evo-auth-alt"><?php esc_html_e( 'Ainda não tem acesso?', 'evo-connect' ); ?> <a href="<?php echo esc_url( $cadastro ); ?>"><?php esc_html_e( 'Primeiro acesso', 'evo-connect' ); ?></a></p>
	<?php endif; ?>
</div>
