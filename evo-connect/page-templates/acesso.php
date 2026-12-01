<?php
/**
 * Template Name: Tela de acesso (login e cadastro)
 * Template Post Type: page
 *
 * Tela dividida: painel azul com a marca à esquerda e o formulário à direita.
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'evo-auth-page' ); ?>>
<?php wp_body_open(); ?>
<div class="evo-auth-layout">
	<aside class="evo-auth-brand">
		<canvas class="evo-auth-canvas" data-evo-molecules aria-hidden="true"></canvas>
		<a class="evo-auth-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<?php echo preg_replace( '/<\?xml.*?\?>/', '', (string) file_get_contents( get_template_directory() . '/assets/img/logo-evo.svg' ) ); // phpcs:ignore ?>
		</a>
		<div class="evo-auth-brand-text">
			<p class="evo-auth-kicker"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
			<p class="evo-auth-claim"><?php esc_html_e( 'Aulas, casos clínicos e congressos com base científica, num só lugar.', 'evo-connect' ); ?></p>
		</div>
		<p class="evo-auth-legal"><?php esc_html_e( 'Conteúdo destinado exclusivamente a profissionais de saúde habilitados.', 'evo-connect' ); ?></p>
	</aside>
	<main class="evo-auth-main" id="evo-main">
		<?php
		while ( have_posts() ) {
			the_post();
			the_content();
		}
		?>
	</main>
</div>
<?php wp_footer(); ?>
</body>
</html>
