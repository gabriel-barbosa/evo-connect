<?php
/**
 * Exibido quando a aula é de outro público.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main class="evo-container evo-no-access">
	<div class="evo-no-access-box">
		<span class="evo-no-access-icon"><?php echo evo_icon( 'lock', 28 ); // phpcs:ignore ?></span>
		<h1><?php esc_html_e( 'Esta aula não está disponível para o seu perfil', 'evo-connect' ); ?></h1>
		<p><?php esc_html_e( 'O conteúdo é direcionado a outro público profissional. Se você acredita que deveria ter acesso, fale com seu consultor EVO.', 'evo-connect' ); ?></p>
		<a class="evo-btn evo-btn--primary" href="<?php echo esc_url( EvoConnect\Settings::catalog_url() ); ?>"><?php esc_html_e( 'Ver aulas disponíveis', 'evo-connect' ); ?></a>
	</div>
</main>
<?php
get_footer();
