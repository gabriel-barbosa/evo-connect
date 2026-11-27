<?php
/**
 * Tipos de conteúdo: Aulas e Palestrantes.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Post_Types {

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register(): void {
		register_post_type( EVO_CPT_AULA, array(
			'labels'        => array(
				'name'               => __( 'Aulas', 'evo-connect' ),
				'singular_name'      => __( 'Aula', 'evo-connect' ),
				'add_new'            => __( 'Adicionar aula', 'evo-connect' ),
				'add_new_item'       => __( 'Adicionar nova aula', 'evo-connect' ),
				'edit_item'          => __( 'Editar aula', 'evo-connect' ),
				'new_item'           => __( 'Nova aula', 'evo-connect' ),
				'view_item'          => __( 'Ver aula', 'evo-connect' ),
				'search_items'       => __( 'Buscar aulas', 'evo-connect' ),
				'not_found'          => __( 'Nenhuma aula encontrada', 'evo-connect' ),
				'not_found_in_trash' => __( 'Nenhuma aula na lixeira', 'evo-connect' ),
				'all_items'          => __( 'Todas as aulas', 'evo-connect' ),
				'menu_name'          => __( 'EVO Connect', 'evo-connect' ),
			),
			'public'        => true,
			'has_archive'   => 'aulas',
			'rewrite'       => array( 'slug' => 'aula', 'with_front' => false ),
			'menu_icon'     => 'dashicons-video-alt3',
			'menu_position' => 5,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'show_in_rest'  => true,
		) );

		register_post_type( EVO_CPT_PALESTRANTE, array(
			'labels'        => array(
				'name'          => __( 'Palestrantes', 'evo-connect' ),
				'singular_name' => __( 'Palestrante', 'evo-connect' ),
				'add_new_item'  => __( 'Adicionar palestrante', 'evo-connect' ),
				'edit_item'     => __( 'Editar palestrante', 'evo-connect' ),
				'all_items'     => __( 'Palestrantes', 'evo-connect' ),
			),
			'public'        => true,
			'show_in_menu'  => 'edit.php?post_type=' . EVO_CPT_AULA,
			'rewrite'       => array( 'slug' => 'palestrante', 'with_front' => false ),
			'supports'      => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest'  => true,
		) );
	}
}
