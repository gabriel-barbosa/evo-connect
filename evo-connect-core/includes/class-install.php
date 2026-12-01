<?php
/**
 * Instalação: tabela de progresso, perfis de usuário e termos padrão.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Install {

	const DB_VERSION = '3';

	/** Perfis de usuário da plataforma. */
	public static function roles(): array {
		return array(
			'evo_medico'      => __( 'Médico', 'evo-connect' ),
			'evo_hof'         => __( 'HOF', 'evo-connect' ),
			'evo_colaborador' => __( 'Colaborador', 'evo-connect' ),
			// Cliente de segmento não mapeado: vê só aulas para todos até alguém classificar.
			'evo_profissional'=> __( 'Profissional (a classificar)', 'evo-connect' ),
		);
	}

	public static function activate(): void {
		self::create_tables();
		self::add_roles();
		Post_Types::register();
		Taxonomies::register();
		self::seed_terms();
		self::create_pages();
		update_option( 'evo_connect_db_version', self::DB_VERSION );
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		Membership::unschedule();
		flush_rewrite_rules();
	}

	public static function maybe_upgrade(): void {
		$current = (string) get_option( 'evo_connect_db_version' );
		if ( $current === self::DB_VERSION ) {
			return;
		}
		self::create_tables();
		self::add_roles();
		if ( version_compare( $current ?: '0', '2', '<' ) ) {
			self::migrate_featured();
			add_action( 'init', array( __CLASS__, 'create_pages' ), 20 );
		}
		if ( version_compare( $current ?: '0', '3', '<' ) && $current ) {
			add_action( 'init', array( __CLASS__, 'migrate_v3' ), 20 );
		}
		update_option( 'evo_connect_db_version', self::DB_VERSION );
	}

	/** v2: o antigo "destaque" (uma aula) vira a lista ordenada de destaques. */
	private static function migrate_featured(): void {
		if ( get_option( Featured::OPTION ) ) {
			return;
		}
		$ids = get_posts( array(
			'post_type'      => EVO_CPT_AULA,
			'post_status'    => 'any',
			'fields'         => 'ids',
			'posts_per_page' => 20,
			'meta_key'       => '_evo_featured', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
		) );
		if ( $ids ) {
			update_option( Featured::OPTION, array_map( 'intval', $ids ), false );
		}
	}

	/**
	 * Cria as páginas de acesso que ainda não existem e liga nas configurações.
	 */
	public static function create_pages(): void {
		$opts  = wp_parse_args( (array) get_option( Settings::OPTION, array() ), Settings::defaults() );
		$pages = array(
			'login_page'    => array( 'Entrar', 'entrar', '[evo_login]', 'page-templates/acesso.php' ),
			'register_page' => array( 'Primeiro acesso', 'primeiro-acesso', '[evo_cadastro]', 'page-templates/acesso.php' ),
			'profile_page'  => array( 'Meu perfil', 'meu-perfil', '[evo_perfil]', '' ),
			'catalog_page'  => array( 'Aulas', 'catalogo', '[evo_catalogo]', '' ),
		);
		$changed = false;
		foreach ( $pages as $key => [ $title, $slug, $content, $template ] ) {
			if ( ! empty( $opts[ $key ] ) && get_post_status( (int) $opts[ $key ] ) ) {
				continue;
			}
			$existing = get_page_by_path( $slug );
			$id       = $existing ? $existing->ID : wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => $content,
			) );
			if ( $id && ! is_wp_error( $id ) ) {
				if ( $template && ! $existing ) {
					update_post_meta( $id, '_wp_page_template', $template );
				}
				$opts[ $key ] = (int) $id;
				$changed      = true;
			}
		}
		if ( $changed ) {
			update_option( Settings::OPTION, $opts );
		}
	}

	public static function progress_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'evo_progress';
	}

	private static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::progress_table();
		$charset = $wpdb->get_charset_collate();

		dbDelta( "CREATE TABLE {$table} (
			user_id bigint(20) unsigned NOT NULL,
			aula_id bigint(20) unsigned NOT NULL,
			position int(10) unsigned NOT NULL DEFAULT 0,
			duration int(10) unsigned NOT NULL DEFAULT 0,
			watched int(10) unsigned NOT NULL DEFAULT 0,
			percent tinyint(3) unsigned NOT NULL DEFAULT 0,
			completed tinyint(1) unsigned NOT NULL DEFAULT 0,
			started_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (user_id,aula_id),
			KEY aula_updated (aula_id,updated_at),
			KEY user_updated (user_id,updated_at)
		) {$charset};" );
	}

	private static function add_roles(): void {
		foreach ( self::roles() as $role => $label ) {
			if ( ! get_role( $role ) ) {
				add_role( $role, $label, array( 'read' => true ) );
			}
		}
		// Colaborador vê todo o conteúdo.
		$colab = get_role( 'evo_colaborador' );
		if ( $colab ) {
			$colab->add_cap( 'evo_view_all' );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( 'evo_view_all' );
		}
	}

	/**
	 * Regiões do corpo para todo o portfólio (preenchedores faciais e corporais,
	 * fios, bioestimulador, bioregeneradores, exossomos, drug delivery, toxina).
	 * Grupos grandes com sub-regiões; tudo editável no painel.
	 *
	 * @return array<string,array{0:string,1:array<string,string>}> slug => [nome, filhos slug => nome]
	 */
	public static function region_tree(): array {
		return array(
			'face'           => array( 'Face', array(
				'full-face'         => 'Full face',
				'hemiface'          => 'Hemiface',
				'terco-superior'    => 'Terço superior',
				'terco-medio'       => 'Terço médio',
				'terco-inferior'    => 'Terço inferior',
				'fronte'            => 'Fronte',
				'glabela'           => 'Glabela',
				'supercilios'       => 'Supercílios',
				'temporas'          => 'Têmporas',
				'regiao-orbital'    => 'Região orbital',
				'malar-zigoma'      => 'Malar e zigoma',
				'nariz'             => 'Nariz',
				'sulco-nasolabial'  => 'Sulco nasolabial',
				'labios-perioral'   => 'Lábios e região perioral',
				'sulco-labiomentual'=> 'Sulco lábio-mentual',
				'mento'             => 'Mento',
				'mandibula'         => 'Mandíbula',
				'submento'          => 'Submento',
			) ),
			'pescoco-colo'   => array( 'Pescoço e colo', array(
				'cervical' => 'Cervical',
				'colo'     => 'Colo',
			) ),
			'corpo'          => array( 'Corpo', array(
				'abdomen'     => 'Abdômen',
				'flancos'     => 'Flancos',
				'bracos'      => 'Braços',
				'maos'        => 'Mãos',
				'gluteos'     => 'Glúteos',
				'coxas'       => 'Coxas',
				'joelhos'     => 'Joelhos',
				'panturrilhas'=> 'Panturrilhas',
				'peitoral'    => 'Peitoral',
			) ),
			'couro-cabeludo' => array( 'Couro cabeludo', array() ),
			'regiao-intima'  => array( 'Região íntima', array() ),
		);
	}

	/** Cria (ou reposiciona) as regiões padrão sem apagar as que já existem. */
	public static function seed_regions(): void {
		$order = 0;
		foreach ( self::region_tree() as $slug => [ $name, $children ] ) {
			$parent_id = self::ensure_term( EVO_TAX_REGIAO, $slug, $name, 0 );
			if ( $parent_id && '' === get_term_meta( $parent_id, 'evo_ordem', true ) ) {
				update_term_meta( $parent_id, 'evo_ordem', $order );
			}
			$order++;
			$child_order = 0;
			foreach ( $children as $c_slug => $c_name ) {
				$id = self::ensure_term( EVO_TAX_REGIAO, $c_slug, $c_name, $parent_id );
				if ( $id && '' === get_term_meta( $id, 'evo_ordem', true ) ) {
					update_term_meta( $id, 'evo_ordem', $child_order );
				}
				$child_order++;
			}
		}
	}

	private static function ensure_term( string $taxonomy, string $slug, string $name, int $parent ): int {
		$t = get_term_by( 'slug', $slug, $taxonomy );
		if ( $t ) {
			if ( $parent && ! $t->parent ) {
				wp_update_term( $t->term_id, $taxonomy, array( 'parent' => $parent ) );
			}
			return (int) $t->term_id;
		}
		$r = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug, 'parent' => $parent ) );
		return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
	}

	/** Termos iniciais. Todos podem ser editados ou removidos no painel. */
	private static function seed_terms(): void {
		$seed = array(
			EVO_TAX_PUBLICO => array(
				'todos'  => 'Todos',
				'medico' => 'Médicos',
				'hof'    => 'HOF',
			),
			EVO_TAX_FORMATO => array(
				'protocolos' => 'Protocolos',
				'webinar'    => 'Webinar',
				'eventos'    => 'Eventos',
			),
		);

		foreach ( $seed as $taxonomy => $terms ) {
			foreach ( $terms as $slug => $name ) {
				if ( ! term_exists( $slug, $taxonomy ) ) {
					wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
				}
			}
		}
		self::seed_regions();
	}

	/**
	 * v3: região e plano da tabela viram texto livre; palestrantes saem;
	 * formatos passam a ser Protocolos, Webinar e Eventos; novas regiões.
	 */
	public static function migrate_v3(): void {
		global $wpdb;

		// Tabela: IDs de termo viram texto.
		$name_of = function ( $id ) use ( $wpdb ): string {
			if ( ! is_numeric( $id ) || ! (int) $id ) {
				return is_string( $id ) ? $id : '';
			}
			return (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->terms} WHERE term_id = %d", (int) $id ) );
		};
		$posts = get_posts( array( 'post_type' => EVO_CPT_AULA, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_evo_tabela' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( $posts as $post_id ) {
			$rows = get_post_meta( $post_id, '_evo_tabela', true );
			if ( ! is_array( $rows ) ) {
				continue;
			}
			$has_plano = false;
			foreach ( $rows as &$r ) {
				$r['regiao']   = $name_of( $r['regiao'] ?? '' );
				$r['plano']    = $name_of( $r['plano'] ?? '' );
				$r['diluicao'] = (string) ( $r['diluicao'] ?? '' );
				$has_plano     = $has_plano || '' !== $r['plano'];
			}
			unset( $r );
			update_post_meta( $post_id, '_evo_tabela', $rows );
			update_post_meta( $post_id, '_evo_tabela_cols', array( 'plano' => $has_plano ? 1 : 0, 'diluicao' => 0 ) );
			update_post_meta( $post_id, '_evo_busca', implode( ' ', array_filter( array_merge( array_column( $rows, 'regiao' ), array_column( $rows, 'plano' ) ) ) ) );
		}

		// Formatos antigos com equivalente direto.
		self::seed_terms();
		$map = array( 'discussao-caso' => 'protocolos', 'congresso' => 'eventos', 'live' => 'eventos' );
		foreach ( $map as $old => $new ) {
			$old_t = get_term_by( 'slug', $old, EVO_TAX_FORMATO );
			$new_t = get_term_by( 'slug', $new, EVO_TAX_FORMATO );
			if ( ! $old_t || ! $new_t ) {
				continue;
			}
			$ids = get_objects_in_term( $old_t->term_id, EVO_TAX_FORMATO );
			foreach ( (array) $ids as $obj ) {
				wp_add_object_terms( (int) $obj, $new_t->term_id, EVO_TAX_FORMATO );
			}
			wp_delete_term( $old_t->term_id, EVO_TAX_FORMATO );
		}
		// Formatos antigos sem uso saem; os que ainda têm aulas ficam para revisão manual.
		foreach ( array( 'aula-magna', 'artigo-comentado' ) as $old ) {
			$t = get_term_by( 'slug', $old, EVO_TAX_FORMATO );
			if ( $t && 0 === (int) $t->count ) {
				wp_delete_term( $t->term_id, EVO_TAX_FORMATO );
			}
		}
	}
}
