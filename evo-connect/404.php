<?php
defined( 'ABSPATH' ) || exit;

get_header();
?>
<main class="evo-container evo-page evo-404">
	<h1 class="evo-page-title"><?php esc_html_e( 'Página não encontrada', 'evo-connect' ); ?></h1>
	<p class="evo-page-lead"><?php esc_html_e( 'O endereço pode ter mudado ou a aula foi removida.', 'evo-connect' ); ?></p>
	<p><a class="evo-btn evo-btn--primary" href="<?php echo esc_url( evo_search_action() ); ?>"><?php esc_html_e( 'Ver todas as aulas', 'evo-connect' ); ?></a></p>
</main>
<?php
get_footer();
