<?php
/**
 * Catálogo: consulta de aulas com filtros, busca e restrição por público.
 * Usado pelos trilhos, pela grade do catálogo e pelo endpoint
 * GET /wp-json/evo/v1/aulas (filtros sem recarregar a página).
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Catalog {

	const PER_PAGE = 24;

	/** Mapeia o parâmetro da URL para a taxonomia. */
	public static function params(): array {
		return array(
			'produto'   => EVO_TAX_PRODUTO,
			'regiao'    => EVO_TAX_REGIAO,
			'formato'   => EVO_TAX_FORMATO,
			'categoria' => EVO_TAX_CATEGORIA,
		);
	}

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes(): void {
		$args = array(
			'q'      => array( 'type' => 'string', 'default' => '' ),
			'pagina' => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1 ),
		);
		foreach ( array_keys( self::params() ) as $p ) {
			$args[ $p ] = array( 'type' => 'string', 'default' => '' );
		}
		register_rest_route( 'evo/v1', '/aulas', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'rest_list' ),
			'permission_callback' => fn() => is_user_logged_in() || ! Settings::get( 'require_login' ),
			'args'                => $args,
		) );
	}

	/**
	 * Filtros a partir de um array (GET ou REST).
	 */
	public static function filters_from( array $src ): array {
		$f = array( 'q' => sanitize_text_field( wp_unslash( (string) ( $src['q'] ?? '' ) ) ) );
		foreach ( array_keys( self::params() ) as $p ) {
			$f[ $p ] = sanitize_title( wp_unslash( (string) ( $src[ $p ] ?? '' ) ) );
		}
		return $f;
	}

	public static function rest_list( \WP_REST_Request $req ) {
		$filters = self::filters_from( $req->get_params() );
		$page    = max( 1, (int) $req['pagina'] );
		$query   = self::query( $filters, self::PER_PAGE, $page );

		$html = '';
		foreach ( $query->posts as $post ) {
			$html .= Render::card( $post->ID );
		}
		return rest_ensure_response( array(
			'total'   => (int) $query->found_posts,
			'paginas' => (int) $query->max_num_pages,
			'pagina'  => $page,
			'html'    => $html,
		) );
	}

	/**
	 * Monta a consulta de aulas.
	 *
	 * @param array $filters q, produto, regiao, formato, categoria (slugs)
	 * @param array $extra   argumentos extras do WP_Query (sobrescrevem)
	 */
	public static function query( array $filters, int $per_page = self::PER_PAGE, int $page = 1, array $extra = array() ): \WP_Query {
		$tax_query = array( 'relation' => 'AND' );
		foreach ( self::params() as $param => $taxonomy ) {
			if ( ! empty( $filters[ $param ] ) ) {
				$tax_query[] = array(
					'taxonomy'         => $taxonomy,
					'field'            => 'slug',
					'terms'            => $filters[ $param ],
					'include_children' => true,
				);
			}
		}
		$access = Access::tax_query();
		if ( $access ) {
			$tax_query[] = $access;
		}

		$args = array(
			'post_type'              => EVO_CPT_AULA,
			'post_status'            => 'publish',
			'posts_per_page'         => $per_page,
			'paged'                  => $page,
			'tax_query'              => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
		);

		if ( ! empty( $filters['q'] ) ) {
			$ids              = self::search_ids( $filters['q'] );
			$args['post__in'] = $ids ?: array( 0 );
		}

		return new \WP_Query( array_merge( $args, $extra ) );
	}

	/**
	 * Busca ampla: cada palavra precisa aparecer no título/texto da aula,
	 * no nome de um produto/região/formato/categoria da aula ou no nome
	 * de um palestrante.
	 *
	 * @return int[]
	 */
	public static function search_ids( string $q ): array {
		$words = array_values( array_filter(
			preg_split( '/\s+/u', mb_strtolower( trim( $q ) ) ),
			fn( $w ) => mb_strlen( $w ) >= 2
		) );
		if ( ! $words ) {
			return array();
		}

		$cache_key = 'evo_search_' . md5( implode( ' ', $words ) . '|' . wp_cache_get_last_changed( 'posts' ) . '|' . wp_cache_get_last_changed( 'terms' ) );
		$cached    = wp_cache_get( $cache_key, 'evo_connect' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$result = null;
		foreach ( $words as $word ) {
			$found = self::ids_for_word( $word );
			$result = null === $result ? $found : array_values( array_intersect( $result, $found ) );
			if ( ! $result ) {
				break;
			}
		}
		$result = $result ?: array();
		wp_cache_set( $cache_key, $result, 'evo_connect', 600 );
		return $result;
	}

	private static function ids_for_word( string $word ): array {
		$base = array(
			'post_type'      => EVO_CPT_AULA,
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		);

		// 1. Título, resumo e texto.
		$ids = get_posts( $base + array( 's' => $word, 'suppress_filters' => false ) );

		// 2. Termos (produto, região, formato, categoria).
		$term_ids = get_terms( array(
			'taxonomy'   => array_values( self::params() ),
			'name__like' => $word,
			'hide_empty' => true,
			'fields'     => 'ids',
		) );
		if ( $term_ids && ! is_wp_error( $term_ids ) ) {
			$tax_or = array( 'relation' => 'OR' );
			foreach ( self::params() as $taxonomy ) {
				$tax_or[] = array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $term_ids, 'include_children' => true );
			}
			$ids = array_merge( $ids, get_posts( $base + array( 'tax_query' => $tax_or ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}

		// 3. Palestrantes.
		$people = get_posts( array(
			'post_type'      => EVO_CPT_PALESTRANTE,
			's'              => $word,
			'fields'         => 'ids',
			'posts_per_page' => 50,
			'no_found_rows'  => true,
		) );
		if ( $people ) {
			$ids = array_merge( $ids, get_posts( $base + array(
				'meta_query' => array( array( 'key' => '_evo_palestrante', 'value' => $people, 'compare' => 'IN' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			) ) );
		}

		return array_values( array_unique( array_map( 'intval', $ids ) ) );
	}

	/**
	 * IDs de aulas (respeitando o público) para um trilho.
	 *
	 * @param string $tipo novidades | populares | continuar | minha-lista | categoria | produto | regiao | formato
	 */
	public static function rail_ids( string $tipo, string $termo = '', int $limit = 12 ): array {
		$user_id = get_current_user_id();
		$filters = array();
		$extra   = array( 'fields' => 'ids', 'no_found_rows' => true );

		switch ( $tipo ) {
			case 'continuar':
				$ids = Progress::in_progress_ids( $user_id, $limit );
				return $ids ? self::keep_order( $ids, $limit ) : array();

			case 'minha-lista':
				$ids = Favorites::ids( $user_id );
				return $ids ? self::keep_order( $ids, $limit ) : array();

			case 'populares':
				$ids = Progress::popular_ids( (int) Settings::get( 'popular_days' ), $limit * 2 );
				return $ids ? self::keep_order( $ids, $limit ) : array();

			case 'categoria':
			case 'produto':
			case 'regiao':
			case 'formato':
				if ( ! $termo ) {
					return array();
				}
				$filters[ $tipo ] = $termo;
				break;

			case 'novidades':
			default:
				break;
		}
		return self::query( $filters, $limit, 1, $extra )->posts;
	}

	/** Aplica filtros de acesso a uma lista de IDs mantendo a ordem dada. */
	private static function keep_order( array $ids, int $limit ): array {
		$q = self::query( array(), count( $ids ), 1, array(
			'post__in'      => $ids,
			'orderby'       => 'post__in',
			'fields'        => 'ids',
			'no_found_rows' => true,
		) );
		return array_slice( $q->posts, 0, $limit );
	}

	/** Aula em destaque mais recente que o usuário pode ver. */
	public static function featured_id(): int {
		$q = self::query( array(), 1, 1, array(
			'fields'        => 'ids',
			'no_found_rows' => true,
			'meta_query'    => array( array( 'key' => '_evo_featured', 'value' => '1' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		) );
		if ( $q->posts ) {
			return (int) $q->posts[0];
		}
		$latest = self::rail_ids( 'novidades', '', 1 );
		return $latest ? (int) $latest[0] : 0;
	}

	/** Aulas relacionadas: mesmo produto ou categoria. */
	public static function related_ids( int $aula_id, int $limit = 6 ): array {
		$tax_or = array( 'relation' => 'OR' );
		foreach ( array( EVO_TAX_PRODUTO, EVO_TAX_CATEGORIA ) as $tax ) {
			$terms = wp_get_object_terms( $aula_id, $tax, array( 'fields' => 'ids' ) );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$tax_or[] = array( 'taxonomy' => $tax, 'field' => 'term_id', 'terms' => $terms );
			}
		}
		if ( count( $tax_or ) === 1 ) {
			return array();
		}
		$tax_query = array( 'relation' => 'AND', $tax_or );
		$access    = Access::tax_query();
		if ( $access ) {
			$tax_query[] = $access;
		}
		return get_posts( array(
			'post_type'      => EVO_CPT_AULA,
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'fields'         => 'ids',
			'post__not_in'   => array( $aula_id ),
			'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );
	}
}
