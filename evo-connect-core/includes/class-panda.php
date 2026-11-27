<?php
/**
 * Integração com o Panda Video.
 *
 * - O editor cola o link de incorporação (ou o código <iframe>) do Panda.
 *   O plugin extrai o domínio do player e o ID do vídeo.
 * - Se houver chave da API, busca duração e thumbnail automaticamente.
 * - Sem chave, a duração é preenchida pelo próprio player na primeira reprodução.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Panda {

	const API_BASE = 'https://api-v2.pandavideo.com.br';

	public static function init(): void {
		add_action( 'evo_connect_aula_saved', array( __CLASS__, 'sync_metadata' ), 10, 2 );
	}

	/**
	 * Interpreta o que o editor colou: link do player, código <iframe> ou só o ID.
	 *
	 * @return array{id:string,host:string}
	 */
	public static function parse_input( string $raw ): array {
		$raw = trim( wp_unslash( $raw ) );
		if ( '' === $raw ) {
			return array( 'id' => '', 'host' => '' );
		}

		if ( preg_match( '#src=["\']([^"\']+)["\']#i', $raw, $m ) ) {
			$raw = html_entity_decode( $m[1] );
		}

		if ( preg_match( '#^https?://#i', $raw ) ) {
			$parts = wp_parse_url( $raw );
			$host  = $parts['host'] ?? '';
			$query = array();
			parse_str( $parts['query'] ?? '', $query );
			$id = isset( $query['v'] ) ? (string) $query['v'] : '';
			return array(
				'id'   => self::clean_id( $id ),
				'host' => preg_match( '/pandavideo\.com(\.br)?$/i', $host ) ? strtolower( $host ) : '',
			);
		}

		return array( 'id' => self::clean_id( $raw ), 'host' => '' );
	}

	private static function clean_id( string $id ): string {
		return preg_replace( '/[^A-Za-z0-9\-_]/', '', $id );
	}

	/**
	 * URL do iframe do player para a aula.
	 */
	public static function embed_url( int $post_id ): string {
		$id = (string) evo_aula_meta( $post_id, 'panda_id' );
		if ( ! $id ) {
			return '';
		}
		$host = (string) evo_aula_meta( $post_id, 'panda_host' );
		if ( ! $host ) {
			$host = (string) Settings::get( 'panda_player_host' );
		}
		if ( ! $host ) {
			return '';
		}
		return add_query_arg( 'v', rawurlencode( $id ), 'https://' . $host . '/embed/' );
	}

	/**
	 * Origem do player, para validar as mensagens recebidas no navegador.
	 */
	public static function player_origin( int $post_id ): string {
		$url = self::embed_url( $post_id );
		if ( ! $url ) {
			return '';
		}
		$p = wp_parse_url( $url );
		return 'https://' . $p['host'];
	}

	/**
	 * Busca duração e thumbnail na API quando o vídeo muda.
	 */
	public static function sync_metadata( int $post_id, bool $video_changed ): void {
		if ( ! $video_changed ) {
			return;
		}
		$data = self::fetch_video( (string) evo_aula_meta( $post_id, 'panda_id' ) );
		if ( ! $data ) {
			return;
		}

		$length = (int) round( (float) ( $data['length'] ?? $data['duration'] ?? 0 ) );
		if ( $length > 0 ) {
			update_post_meta( $post_id, '_evo_duration', $length );
		}

		$thumb = (string) ( $data['thumbnail'] ?? $data['thumbnail_url'] ?? '' );
		if ( $thumb && filter_var( $thumb, FILTER_VALIDATE_URL ) ) {
			update_post_meta( $post_id, '_evo_thumb_url', esc_url_raw( $thumb ) );
		}

		if ( ! evo_aula_meta( $post_id, 'panda_host' ) && ! empty( $data['video_player'] ) ) {
			$parsed = self::parse_input( (string) $data['video_player'] );
			if ( $parsed['host'] ) {
				update_post_meta( $post_id, '_evo_panda_host', $parsed['host'] );
			}
		}
	}

	/**
	 * GET /videos/{id} na API do Panda. Retorna null se não houver chave ou em caso de erro.
	 */
	public static function fetch_video( string $video_id ): ?array {
		$key = (string) Settings::get( 'panda_api_key' );
		if ( ! $key || ! $video_id ) {
			return null;
		}

		$response = wp_remote_get(
			self::API_BASE . '/videos/' . rawurlencode( $video_id ),
			array(
				'timeout' => 10,
				'headers' => array(
					'Authorization' => $key,
					'Accept'        => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			self::log( 'Erro ao consultar o Panda: ' . $response->get_error_message() );
			return null;
		}
		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			self::log( sprintf( 'Panda respondeu HTTP %d para o vídeo %s', $code, $video_id ) );
			return null;
		}
		$json = json_decode( wp_remote_retrieve_body( $response ), true );
		return is_array( $json ) ? $json : null;
	}

	private static function log( string $msg ): void {
		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			error_log( '[EVO Connect] ' . $msg ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
	}
}
