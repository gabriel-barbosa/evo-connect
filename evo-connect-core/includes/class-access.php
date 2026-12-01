<?php
/**
 * Controle de acesso: login obrigatório e segmentação por público
 * (Médicos, HOF, Colaboradores).
 *
 * A validade do acesso (Mercos, 3 meses, renovação) entra na etapa 2
 * pelo filtro "evo_connect_user_has_access".
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Access {

	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'require_login' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'guard_single' ), 5 );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_queries' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
	}

	/**
	 * Slugs do público que o usuário pode ver. null = vê tudo.
	 *
	 * @return string[]|null
	 */
	public static function audiences( ?int $user_id = null ): ?array {
		$user_id = $user_id ?? get_current_user_id();
		if ( $user_id && user_can( $user_id, 'evo_view_all' ) ) {
			return null;
		}
		$allowed = array( 'todos' );
		if ( $user_id ) {
			$user = get_userdata( $user_id );
			$roles = $user ? (array) $user->roles : array();
			if ( in_array( 'evo_medico', $roles, true ) ) {
				$allowed[] = 'medico';
			}
			if ( in_array( 'evo_hof', $roles, true ) ) {
				$allowed[] = 'hof';
			}
		}
		return apply_filters( 'evo_connect_user_audiences', $allowed, $user_id );
	}

	/**
	 * tax_query que restringe aulas ao público do usuário (ou array vazio).
	 */
	public static function tax_query( ?int $user_id = null ): array {
		$aud = self::audiences( $user_id );
		if ( null === $aud ) {
			return array();
		}
		return array(
			'taxonomy' => EVO_TAX_PUBLICO,
			'field'    => 'slug',
			'terms'    => $aud,
		);
	}

	/**
	 * O usuário tem acesso ativo à plataforma? (Etapa 2: validade Mercos.)
	 */
	public static function has_access( ?int $user_id = null ): bool {
		$user_id = $user_id ?? get_current_user_id();
		if ( ! $user_id ) {
			return false;
		}
		return (bool) apply_filters( 'evo_connect_user_has_access', true, $user_id );
	}

	public static function can_view_aula( int $post_id, ?int $user_id = null ): bool {
		$aud = self::audiences( $user_id );
		if ( null === $aud ) {
			return true;
		}
		$terms = wp_get_object_terms( $post_id, EVO_TAX_PUBLICO, array( 'fields' => 'slugs' ) );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return true; // Sem público definido = todos.
		}
		return (bool) array_intersect( $terms, $aud );
	}

	/** Páginas acessíveis sem login. */
	private static function is_public_request(): bool {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return true;
		}
		$login_page = (int) Settings::get( 'login_page' );
		if ( $login_page && is_page( $login_page ) ) {
			return true;
		}
		return (bool) apply_filters( 'evo_connect_is_public_request', false );
	}

	public static function login_url( string $redirect = '' ): string {
		$page = (int) Settings::get( 'login_page' );
		if ( $page ) {
			$url = (string) get_permalink( $page );
			return $redirect ? add_query_arg( 'redirect_to', rawurlencode( $redirect ), $url ) : $url;
		}
		return wp_login_url( $redirect );
	}

	public static function require_login(): void {
		if ( ! Settings::get( 'require_login' ) || self::is_public_request() ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			$current = home_url( add_query_arg( array() ) );
			wp_safe_redirect( self::login_url( $current ) );
			exit;
		}
		// Logado, mas com acesso vencido ou pendente: vai para a página que explica a situação.
		if ( ! self::has_access() ) {
			$page = (int) Settings::get( 'login_page' );
			if ( $page ) {
				wp_safe_redirect( (string) get_permalink( $page ) );
				exit;
			}
			wp_die(
				esc_html__( 'Seu acesso ao EVO Connect não está ativo. Fale com seu consultor EVO.', 'evo-connect' ),
				esc_html__( 'Acesso não ativo', 'evo-connect' ),
				array( 'response' => 403, 'link_url' => wp_logout_url(), 'link_text' => __( 'Sair', 'evo-connect' ) )
			);
		}
	}

	/** Aula de outro público: responde 403 com mensagem amigável. */
	public static function guard_single(): void {
		if ( ! is_singular( EVO_CPT_AULA ) || current_user_can( 'edit_posts' ) ) {
			return;
		}
		if ( ! self::can_view_aula( (int) get_queried_object_id() ) ) {
			status_header( 403 );
			nocache_headers();
			add_filter( 'template_include', fn() => EVO_CONNECT_DIR . 'templates/sem-acesso.php', 99 );
		}
	}

	/** Arquivos, taxonomias e busca do site só listam aulas do público do usuário. */
	public static function filter_queries( \WP_Query $q ): void {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		$is_aula_query = $q->is_post_type_archive( EVO_CPT_AULA )
			|| $q->is_tax( array( EVO_TAX_CATEGORIA, EVO_TAX_PRODUTO, EVO_TAX_REGIAO, EVO_TAX_FORMATO ) );
		if ( ! $is_aula_query ) {
			return;
		}
		$tq = self::tax_query();
		if ( ! $tq ) {
			return;
		}
		$existing   = (array) $q->get( 'tax_query' );
		$existing[] = $tq;
		$q->set( 'tax_query', $existing );
	}

	/** Barra do WordPress só para quem edita conteúdo. */
	public static function admin_bar( bool $show ): bool {
		return $show && current_user_can( 'edit_posts' );
	}
}
