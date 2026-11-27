<?php
/**
 * Cabeçalho: barra fixa no azul institucional EVO.
 * Se houver um cabeçalho criado no Theme Builder do Elementor Pro, ele é usado no lugar.
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="evo-skip" href="#evo-main"><?php esc_html_e( 'Pular para o conteúdo', 'evo-connect' ); ?></a>
<?php
if ( ! evo_theme_location( 'header' ) ) {
	get_template_part( 'template-parts/header-bar' );
}
?>
<div id="evo-main" class="evo-site-main">
