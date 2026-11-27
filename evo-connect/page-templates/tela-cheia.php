<?php
/**
 * Template Name: Tela cheia (sem título)
 * Template Post Type: page
 *
 * Para páginas montadas no Elementor que devem ocupar a largura toda.
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) {
	the_post();
	the_content();
}
get_footer();
