<?php
/**
 * Instalação: tabela de progresso, perfis de usuário e termos padrão.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Install {

	const DB_VERSION = '1';

	/** Perfis de usuário da plataforma. */
	public static function roles(): array {
		return array(
			'evo_medico'      => __( 'Médico', 'evo-connect' ),
			'evo_hof'         => __( 'HOF', 'evo-connect' ),
			'evo_colaborador' => __( 'Colaborador', 'evo-connect' ),
		);
	}

	public static function activate(): void {
		self::create_tables();
		self::add_roles();
		Post_Types::register();
		Taxonomies::register();
		self::seed_terms();
		update_option( 'evo_connect_db_version', self::DB_VERSION );
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	public static function maybe_upgrade(): void {
		if ( get_option( 'evo_connect_db_version' ) !== self::DB_VERSION ) {
			self::create_tables();
			self::add_roles();
			update_option( 'evo_connect_db_version', self::DB_VERSION );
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
