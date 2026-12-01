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
	 * Busca duração e thumbnail na API quando o vídeo muda ou quando a
	 * duração ainda está vazia (assim, salvar a aula de novo tenta outra vez).
	 */
	public static function sync_metadata( int $post_id, bool $video_changed ): void {
		$video_id = (string) evo_aula_meta( $post_id, 'panda_id' );
		if ( ! $video_id ) {
			delete_post_meta( $post_id, '_evo_panda_status' );
			return;
		}
		if ( ! $video_changed && (int) evo_aula_meta( $post_id, 'duration', 0 ) > 0 ) {
			return;
		}

		$result = self::fetch_video( $video_id );
		if ( is_string( $result ) ) {
			update_post_meta( $post_id, '_evo_panda_status', $result );
			return;
		}

		$length = (int) round( (float) ( $result['length'] ?? $result['duration'] ?? 0 ) );
		if ( $length > 0 ) {
			update_post_meta( $post_id, '_evo_duration', $length );
		}

		$thumb = (string) ( $result['thumbnail'] ?? $result['thumbnail_url'] ?? '' );
		if ( $thumb && filter_var( $thumb, FILTER_VALIDATE_URL ) ) {
			update_post_meta( $post_id, '_evo_thumb_url', esc_url_raw( $thumb ) );
		}

		if ( ! evo_aula_meta( $post_id, 'panda_host' ) && ! empty( $result['video_player'] ) ) {
			$parsed = self::parse_input( (string) $result['video_player'] );
			if ( $parsed['host'] ) {
				update_post_meta( $post_id, '_evo_panda_host', $parsed['host'] );
			}
		}

		update_post_meta(
			$post_id,
			'_evo_panda_status',
			$length > 0 ? 'ok' : 'O Panda respondeu, mas sem a duração (o vídeo ainda pode estar sendo processado). Salve a aula de novo mais tarde.'
		);
	}

	/**
	 * Consulta o vídeo na API do Panda.
	 *
	 * O ID que vem do link do player é o ID público (external_id). A API
	 * aceita esse ID em GET /videos/{id}?external_id; se falhar, tenta como ID interno.
	 *
	 * @return array|string Dados do vídeo ou mensagem de erro para o painel.
	 */
	public static function fetch_video( string $video_id ) {
		$key = (string) Settings::get( 'panda_api_key' );
		if ( ! $key ) {
			return 'Chave da API do Panda não configurada (EVO_PANDA_API_KEY no wp-config.php).';
		}
		if ( ! $video_id ) {
			return 'Vídeo sem ID.';
		}

		$base     = self::API_BASE . '/videos/' . rawurlencode( $video_id );
		$attempts = array( $base . '?external_id', $base );
		$last     = '';

		foreach ( $attempts as $url ) {
			$response = wp_remote_get(
				$url,
				array(
					'timeout' => 12,
					'headers' => array(
						'Authorization' => $key,
						'Accept'        => 'application/json',
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				$last = 'Não foi possível conectar ao Panda: ' . $response->get_error_message();
				self::log( $last );
				continue;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( 200 === $code ) {
				$json = json_decode( wp_remote_retrieve_body( $response ), true );
				// Algumas respostas vêm dentro de "video" ou "data".
				if ( is_array( $json ) ) {
					foreach ( array( 'video', 'data' ) as $wrap ) {
						if ( isset( $json[ $wrap ] ) && is_array( $json[ $wrap ] ) && ! isset( $json['length'] ) ) {
							$json = $json[ $wrap ];
						}
					}
					return $json;
				}
				$last = 'O Panda respondeu em um formato inesperado.';
				continue;
			}

			if ( 401 === $code || 403 === $code ) {
				// Chave errada: não adianta tentar de outro jeito.
				$last = sprintf( 'O Panda recusou a chave da API (HTTP %d). Confira a EVO_PANDA_API_KEY.', $code );
				self::log( $last );
				break;
			}

			$last = sprintf( 'O Panda não encontrou o vídeo %s (HTTP %d).', $video_id, $code );
			self::log( $last . ' URL: ' . $url );
		}

		return $last ?: 'Erro desconhecido ao consultar o Panda.';
	}

	private static function log( string $msg ): void {
		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			error_log( '[EVO Connect] ' . $msg ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
	}
}
