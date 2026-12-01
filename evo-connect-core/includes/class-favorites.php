<?php
/**
 * Minha lista: aulas salvas pelo usuário.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Favorites {

	const META = '_evo_minha_lista';

	public static function init(): void {
		add_action( 'rest_api_init', function () {
			register_rest_route( 'evo/v1', '/minha-lista', array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_toggle' ),
				'permission_callback' => fn() => Access::has_access(),
				'args'                => array( 'aula' => array( 'type' => 'integer', 'required' => true ) ),
			) );
		} );
	}

	public static function ids( int $user_id ): array {
		$ids = get_user_meta( $user_id, self::META, true );
		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	public static function has( int $user_id, int $aula_id ): bool {
		return in_array( $aula_id, self::ids( $user_id ), true );
	}

	public static function rest_toggle( \WP_REST_Request $req ) {
		$aula_id = (int) $req['aula'];
		if ( EVO_CPT_AULA !== get_post_type( $aula_id ) ) {
			return new \WP_Error( 'evo_invalid', 'Aula inválida.', array( 'status' => 404 ) );
		}
		$user_id = get_current_user_id();
		$ids     = self::ids( $user_id );
		if ( in_array( $aula_id, $ids, true ) ) {
			$ids   = array_values( array_diff( $ids, array( $aula_id ) ) );
			$saved = false;
		} else {
			array_unshift( $ids, $aula_id );
			$saved = true;
		}
		update_user_meta( $user_id, self::META, $ids );
		return rest_ensure_response( array( 'salvo' => $saved ) );
	}
}
