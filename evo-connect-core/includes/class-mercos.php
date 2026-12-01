<?php
/**
 * Consulta ao Mercos através do intermediário da EVO (repositorio.evopharma.com.br).
 *
 * O intermediário já aplica a regra de "cliente com compra válida". O site só
 * pergunta e interpreta a resposta. Quando o intermediário passar a exigir
 * chave, defina EVO_MERCOS_API_KEY no wp-config.php: ela é enviada no
 * cabeçalho Authorization (Bearer) em todas as consultas.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Mercos {

	/** Caminhos no intermediário (podem ser trocados pelo filtro evo_connect_mercos_paths). */
	private static function paths(): array {
		return apply_filters( 'evo_connect_mercos_paths', array(
			'cliente' => '/publico/Mercos_Cliente_Consulta_Base_Dados/get_cliente_evo_connect/%s',
			'pedidos' => '/consultas-publicas/evoconnect-get-pedidos-validos/%s',
		) );
	}

	private static function base_url(): string {
		$base = defined( 'EVO_MERCOS_BASE_URL' ) && EVO_MERCOS_BASE_URL ? EVO_MERCOS_BASE_URL : 'https://repositorio.evopharma.com.br';
		return untrailingslashit( (string) $base );
	}

	/**
	 * Faz a chamada e devolve o JSON decodificado ou WP_Error.
	 *
	 * @return array|\WP_Error
	 */
	private static function get( string $path ) {
		$headers = array( 'Accept' => 'application/json' );
		if ( defined( 'EVO_MERCOS_API_KEY' ) && EVO_MERCOS_API_KEY ) {
			$headers['Authorization'] = 'Bearer ' . EVO_MERCOS_API_KEY;
		}

		$response = wp_remote_get( self::base_url() . $path, array( 'timeout' => 15, 'headers' => $headers ) );
		if ( is_wp_error( $response ) ) {
			Membership::log( 0, 'mercos_erro', $response->get_error_message() );
			return new \WP_Error( 'evo_mercos_conexao', __( 'Não conseguimos validar seu cadastro agora. Tente novamente em alguns minutos.', 'evo-connect' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = trim( (string) wp_remote_retrieve_body( $response ) );
		$json = json_decode( $body, true );

		if ( $code >= 500 || ( 200 !== $code && ! is_array( $json ) ) ) {
			Membership::log( 0, 'mercos_erro', sprintf( 'HTTP %d em %s', $code, preg_replace( '/\d{6,}/', '***', $path ) ) );
			return new \WP_Error( 'evo_mercos_http', __( 'Não conseguimos validar seu cadastro agora. Tente novamente em alguns minutos.', 'evo-connect' ) );
		}
		return is_array( $json ) ? $json : array();
	}

	/** Só dígitos. */
	public static function digits( string $doc ): string {
		return preg_replace( '/\D/', '', $doc );
	}

	/**
	 * Cliente habilitado para o EVO Connect.
	 *
	 * @return array{id:int,segmento_id:int,nome:string}|null|\WP_Error
	 *         array = cliente autorizado, null = não autorizado, WP_Error = falha de comunicação
	 */
	public static function cliente( string $cpf_cnpj ) {
		$doc  = self::digits( $cpf_cnpj );
		$data = self::get( sprintf( self::paths()['cliente'], rawurlencode( $doc ) ) );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( isset( $data['erro'] ) || empty( $data['id'] ) ) {
			return null;
		}
		return array(
			'id'          => (int) $data['id'],
			'segmento_id' => (int) ( $data['segmento_id'] ?? 0 ),
			'nome'        => (string) ( $data['razao_social'] ?? $data['nome'] ?? '' ),
		);
	}

	/**
	 * Pedido válido mais recente do cliente.
	 *
	 * @return array{id:int,data:string}|null|\WP_Error
	 */
	public static function ultimo_pedido( string $cpf_cnpj ) {
		$doc  = self::digits( $cpf_cnpj );
		$data = self::get( sprintf( self::paths()['pedidos'], rawurlencode( $doc ) ) );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$best = null;
		foreach ( $data as $pedido ) {
			if ( ! is_array( $pedido ) || empty( $pedido['id'] ) || empty( $pedido['data_emissao'] ) ) {
				continue;
			}
			$ts = strtotime( (string) $pedido['data_emissao'] );
			if ( ! $ts ) {
				continue;
			}
			if ( ! $best || $ts > $best['ts'] ) {
				$best = array( 'id' => (int) $pedido['id'], 'data' => gmdate( 'Y-m-d', $ts ), 'ts' => $ts );
			}
		}
		if ( ! $best ) {
			return null;
		}
		unset( $best['ts'] );
		return $best;
	}

	/* ------------------------------------------------------------------ */
	/* Validação de documento (antes de consultar o Mercos)                */
	/* ------------------------------------------------------------------ */

	public static function documento_valido( string $doc ): bool {
		$d = self::digits( $doc );
		if ( 11 === strlen( $d ) ) {
			return self::cpf_valido( $d );
		}
		if ( 14 === strlen( $d ) ) {
			return self::cnpj_valido( $d );
		}
		return false;
	}

	private static function cpf_valido( string $c ): bool {
		if ( preg_match( '/^(\d)\1{10}$/', $c ) ) {
			return false;
		}
		for ( $t = 9; $t < 11; $t++ ) {
			$sum = 0;
			for ( $i = 0; $i < $t; $i++ ) {
				$sum += (int) $c[ $i ] * ( ( $t + 1 ) - $i );
			}
			$dv = ( ( 10 * $sum ) % 11 ) % 10;
			if ( (int) $c[ $t ] !== $dv ) {
				return false;
			}
		}
		return true;
	}

	private static function cnpj_valido( string $c ): bool {
		if ( preg_match( '/^(\d)\1{13}$/', $c ) ) {
			return false;
		}
		$weights = array( array( 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2 ), array( 6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2 ) );
		foreach ( $weights as $n => $w ) {
			$sum = 0;
			foreach ( $w as $i => $weight ) {
				$sum += (int) $c[ $i ] * $weight;
			}
			$dv = $sum % 11 < 2 ? 0 : 11 - $sum % 11;
			if ( (int) $c[ 12 + $n ] !== $dv ) {
				return false;
			}
		}
		return true;
	}
}
