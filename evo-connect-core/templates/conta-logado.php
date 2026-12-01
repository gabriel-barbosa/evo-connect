<?php
/**
 * Usuário já conectado abrindo a página de login.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="evo-auth">
	<h1 class="evo-auth-title"><?php echo esc_html( sprintf( __( 'Olá, %s', 'evo-connect' ), wp_get_current_user()->first_name ?: wp_get_current_user()->display_name ) ); ?></h1>
	<p class="evo-auth-lead"><?php esc_html_e( 'Você já está conectado.', 'evo-connect' ); ?></p>
	<a class="evo-btn evo-btn--primary evo-btn--block" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ir para as aulas', 'evo-connect' ); ?></a>
</div>
