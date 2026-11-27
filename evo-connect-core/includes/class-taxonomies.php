<?php
/**
 * Taxonomias das aulas. Todas são editáveis pelo painel, sem código.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Taxonomies {

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'save_post_' . EVO_CPT_AULA, array( __CLASS__, 'default_publico' ), 20, 2 );
	}

	public static function register(): void {
		$defs = array(
			EVO_TAX_CATEGORIA => array( 'Categorias', 'Categoria', 'categoria', true, true ),
			EVO_TAX_PRODUTO   => array( 'Produtos', 'Produto', 'produto', true, true ),
			EVO_TAX_REGIAO    => array( 'Regiões do corpo', 'Região do corpo', 'regiao', true, true ),
			EVO_TAX_FORMATO   => array( 'Formatos', 'Formato', 'formato', true, true ),
			EVO_TAX_PLANO     => array( 'Planos de aplicação', 'Plano de aplicação', 'plano', false, false ),
			EVO_TAX_PUBLICO   => array( 'Públicos', 'Público', 'publico', true, false ),
		);

		foreach ( $defs as $taxonomy => [ $plural, $singular, $slug, $hierarchical, $public ] ) {
			register_taxonomy( $taxonomy, EVO_CPT_AULA, array(
				'labels'            => array(
					'name'          => $plural,
					'singular_name' => $singular,
					'search_items'  => sprintf( 'Buscar %s', mb_strtolower( $plural ) ),
					'all_items'     => $plural,
					'edit_item'     => sprintf( 'Editar %s', mb_strtolower( $singular ) ),
					'add_new_item'  => sprintf( 'Adicionar %s', mb_strtolower( $singular ) ),
					'new_item_name' => sprintf( 'Nome de %s', mb_strtolower( $singular ) ),
					'menu_name'     => $plural,
					'not_found'     => 'Nada encontrado',
				),
				// Hierárquica = caixas de seleção no painel, em vez de campo de tags.
				'hierarchical'      => $hierarchical,
				'public'            => $public,
				'show_ui'           => true,
				'show_admin_column' => in_array( $taxonomy, array( EVO_TAX_PRODUTO, EVO_TAX_CATEGORIA, EVO_TAX_PUBLICO ), true ),
				'show_in_rest'      => true,
				'rewrite'           => $public ? array( 'slug' => 'aulas/' . $slug, 'with_front' => false, 'hierarchical' => $hierarchical ) : false,
				// O plano só é usado na tabela de aplicação; não precisa de caixa lateral.
				'meta_box_cb'       => EVO_TAX_PLANO === $taxonomy ? false : null,
			) );
		}
	}

	/**
	 * Aula sem público marcado fica visível para todos.
	 */
	public static function default_publico( int $post_id, \WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || 'auto-draft' === $post->post_status ) {
			return;
		}
		$terms = wp_get_object_terms( $post_id, EVO_TAX_PUBLICO, array( 'fields' => 'ids' ) );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			wp_set_object_terms( $post_id, 'todos', EVO_TAX_PUBLICO );
		}
	}
}
