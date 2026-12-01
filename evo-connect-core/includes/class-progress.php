<?php
/**
 * Tempo assistido.
 *
 * O player do Panda envia eventos (panda_timeupdate) para a página via
 * postMessage. O script player.js acumula o tempo e envia para
 * POST /wp-json/evo/v1/progresso a cada 15 segundos, ao pausar e ao sair.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Progress {

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'deleted_user', array( __CLASS__, 'delete_user' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'delete_aula' ) );
	}

	public static function routes(): void {
		register_rest_route( 'evo/v1', '/progresso', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'rest_save' ),
			'permission_callback' => fn() => Access::has_access(),
			'args'                => array(
				'aula'     => array( 'type' => 'integer', 'required' => true ),
				'posicao'  => array( 'type' => 'number', 'required' => true ),
				'duracao'  => array( 'type' => 'number', 'required' => false, 'default' => 0 ),
				'assistido'=> array( 'type' => 'number', 'required' => false, 'default' => 0 ),
			),
		) );
	}

	public static function rest_save( \WP_REST_Request $req ) {
		$aula_id = (int) $req['aula'];
		if ( EVO_CPT_AULA !== get_post_type( $aula_id ) || ! Access::can_view_aula( $aula_id ) ) {
			return new \WP_Error( 'evo_invalid', 'Aula inválida.', array( 'status' => 404 ) );
		}
		$row = self::save(
			get_current_user_id(),
			$aula_id,
			(int) $req['posicao'],
			(int) $req['duracao'],
			(int) $req['assistido']
		);
		return rest_ensure_response( $row );
	}

	/**
	 * Grava a posição atual.
	 *
	 * @param int $watched_delta Segundos efetivamente assistidos desde o último envio.
	 */
	public static function save( int $user_id, int $aula_id, int $position, int $duration, int $watched_delta = 0 ): array {
		global $wpdb;
		$table = Install::progress_table();

		// A duração informada pelo player completa o cadastro da aula, se faltar.
		$stored = (int) evo_aula_meta( $aula_id, 'duration', 0 );
		if ( $duration > 0 && ( ! $stored || abs( $stored - $duration ) > 5 ) && $duration < 6 * HOUR_IN_SECONDS ) {
			update_post_meta( $aula_id, '_evo_duration', $duration );
			$stored = $duration;
		}
		$duration = $stored ?: $duration;

		$position      = max( 0, $duration ? min( $position, $duration ) : $position );
		$watched_delta = max( 0, min( $watched_delta, 120 ) ); // Envios a cada ~15 s; limita abuso.
		$percent       = $duration ? (int) min( 100, floor( $position / $duration * 100 ) ) : 0;
		$completed     = $percent >= (int) Settings::get( 'complete_percent' ) ? 1 : 0;
		$now           = current_time( 'mysql', true );

		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND aula_id = %d", $user_id, $aula_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $existing ) {
			$wpdb->update(
				$table,
				array(
					'position'   => $position,
					'duration'   => $duration,
					'watched'    => (int) $existing['watched'] + $watched_delta,
					'percent'    => $percent,
					// Concluída continua concluída mesmo se a pessoa voltar ao início.
					'completed'  => max( (int) $existing['completed'], $completed ),
					'updated_at' => $now,
				),
				array( 'user_id' => $user_id, 'aula_id' => $aula_id ),
				array( '%d', '%d', '%d', '%d', '%d', '%s' ),
				array( '%d', '%d' )
			);
		} else {
			$wpdb->insert(
				$table,
				array(
					'user_id'    => $user_id,
					'aula_id'    => $aula_id,
					'position'   => $position,
					'duration'   => $duration,
					'watched'    => $watched_delta,
					'percent'    => $percent,
					'completed'  => $completed,
					'started_at' => $now,
					'updated_at' => $now,
				),
				array( '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s' )
			);
		}
		wp_cache_delete( 'evo_progress_' . $user_id, 'evo_connect' );

		return self::get( $user_id, $aula_id ) ?? array();
	}

	/** Progresso de uma aula. */
	public static function get( int $user_id, int $aula_id ): ?array {
		$all = self::for_user( $user_id );
		return $all[ $aula_id ] ?? null;
	}

	/**
	 * Todo o progresso do usuário, indexado pelo ID da aula (com cache por requisição).
	 */
	public static function for_user( int $user_id ): array {
		if ( ! $user_id ) {
			return array();
		}
		$cached = wp_cache_get( 'evo_progress_' . $user_id, 'evo_connect' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$table = Install::progress_table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT aula_id, position, duration, watched, percent, completed, updated_at FROM {$table} WHERE user_id = %d", $user_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( (array) $rows as $r ) {
			$out[ (int) $r['aula_id'] ] = array_map( fn( $v ) => is_numeric( $v ) ? (int) $v : $v, $r );
		}
		wp_cache_set( 'evo_progress_' . $user_id, $out, 'evo_connect', 300 );
		return $out;
	}

	/**
	 * IDs das aulas em andamento (começadas e não concluídas), mais recentes primeiro.
	 */
	public static function in_progress_ids( int $user_id, int $limit = 12 ): array {
		$rows = array_filter( self::for_user( $user_id ), fn( $r ) => ! $r['completed'] && $r['position'] >= 10 );
		uasort( $rows, fn( $a, $b ) => strcmp( (string) $b['updated_at'], (string) $a['updated_at'] ) );
		return array_slice( array_keys( $rows ), 0, $limit );
	}

	/** Aulas concluídas pelo usuário. */
	public static function completed_ids( int $user_id ): array {
		return array_keys( array_filter( self::for_user( $user_id ), fn( $r ) => (bool) $r['completed'] ) );
	}

	/**
	 * Aulas com mais espectadores no período (base do trilho "Mais assistidas").
	 */
	public static function popular_ids( int $days, int $limit = 12 ): array {
		$key = 'evo_popular_' . $days . '_' . $limit;
		$ids = get_transient( $key );
		if ( is_array( $ids ) ) {
			return $ids;
		}
		global $wpdb;
		$table = Install::progress_table();
		$since = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$ids   = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT aula_id FROM {$table} WHERE updated_at >= %s GROUP BY aula_id ORDER BY COUNT(*) DESC, SUM(watched) DESC LIMIT %d", $since, $limit ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		set_transient( $key, $ids, $ids ? HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
		return $ids;
	}

	public static function delete_user( int $user_id ): void {
		global $wpdb;
		$wpdb->delete( Install::progress_table(), array( 'user_id' => $user_id ), array( '%d' ) );
	}

	public static function delete_aula( int $post_id ): void {
		if ( EVO_CPT_AULA !== get_post_type( $post_id ) ) {
			return;
		}
		global $wpdb;
		$wpdb->delete( Install::progress_table(), array( 'aula_id' => $post_id ), array( '%d' ) );
	}
}
