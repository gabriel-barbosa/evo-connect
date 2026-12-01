<?php
/**
 * Instalação: tabela de progresso, perfis de usuário e termos padrão.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Install {

	const DB_VERSION = '2';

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

	/** Termos iniciais. Todos podem ser editados ou removidos no painel. */
	private static function seed_terms(): void {
		$seed = array(
			EVO_TAX_PUBLICO => array(
				'todos'  => 'Todos',
				'medico' => 'Médicos',
				'hof'    => 'HOF',
			),
			EVO_TAX_FORMATO => array(
				'aula-magna'      => 'Aula magna',
				'discussao-caso'  => 'Discussão de caso',
				'webinar'         => 'Webinar',
				'congresso'       => 'Congresso',
				'artigo-comentado'=> 'Artigo comentado',
				'live'            => 'Live',
			),
			EVO_TAX_PLANO => array(
				'intradermico'    => 'Intradérmico',
				'subcutaneo'      => 'Subcutâneo',
				'supraperiosteal' => 'Supraperiosteal',
				'submucoso'       => 'Submucoso',
			),
		);

		foreach ( $seed as $taxonomy => $terms ) {
			foreach ( $terms as $slug => $name ) {
				if ( ! term_exists( $slug, $taxonomy ) ) {
					wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
				}
			}
		}
	}
}
