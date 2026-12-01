<?php
/**
 * Shortcodes. Funcionam em qualquer página e no widget "Shortcode" do
 * Elementor enquanto os widgets nativos (etapa 3) não chegam.
 *
 *   [evo_home]                         Destaque + todos os trilhos padrão
 *   [evo_destaque]                     Só o slider de destaques (ou ids="12,34")
 *   [evo_trilho tipo="novidades"]      Um trilho. tipo: novidades | populares | continuar | minha-lista |
 *                                      categoria | produto | regiao | formato (com termo="slug")
 *   [evo_catalogo]                     Busca + filtros + grade
 *   [evo_aula id="123"]                Bloco completo de uma aula (para templates do Elementor Pro)
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Shortcodes {

	public static function init(): void {
		add_shortcode( 'evo_home', fn() => self::wrap( Render::home() ) );
		add_shortcode( 'evo_destaque', fn( $atts ) => self::wrap( Render::hero( array_filter( array_map( 'intval', explode( ',', (string) ( ( (array) $atts )['ids'] ?? '' ) ) ) ) ) ) );
		add_shortcode( 'evo_catalogo', fn() => self::wrap( Render::catalog() ) );
		add_shortcode( 'evo_trilho', array( __CLASS__, 'trilho' ) );
		add_shortcode( 'evo_aula', array( __CLASS__, 'aula' ) );
	}

	private static function wrap( string $html ): string {
		return '<div class="evo-connect">' . $html . '</div>';
	}

	public static function trilho( $atts ): string {
		$atts = shortcode_atts( array(
			'tipo'   => 'novidades',
			'termo'  => '',
			'titulo' => '',
			'limite' => 12,
		), $atts, 'evo_trilho' );

		$tipo   = sanitize_key( $atts['tipo'] );
		$termo  = sanitize_title( $atts['termo'] );
		$titulo = $atts['titulo'];
		if ( ! $titulo ) {
			$defaults = array(
				'novidades'   => __( 'Novidades', 'evo-connect' ),
				'populares'   => __( 'Mais assistidas', 'evo-connect' ),
				'continuar'   => __( 'Continue assistindo', 'evo-connect' ),
				'minha-lista' => __( 'Minha lista', 'evo-connect' ),
			);
			$titulo = $defaults[ $tipo ] ?? '';
			if ( ! $titulo && $termo ) {
				$tax  = Catalog::params()[ $tipo ] ?? '';
				$term = $tax ? get_term_by( 'slug', $termo, $tax ) : null;
				$titulo = $term ? $term->name : '';
			}
		}
		$more = in_array( $tipo, array_keys( Catalog::params() ), true ) && $termo
			? add_query_arg( $tipo, $termo, Settings::catalog_url() )
			: '';

		return self::wrap( Render::rail( (string) $titulo, Catalog::rail_ids( $tipo, $termo, max( 1, min( 30, (int) $atts['limite'] ) ) ), $more ) );
	}

	public static function aula( $atts ): string {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'evo_aula' );
		$id   = (int) $atts['id'] ?: (int) get_the_ID();
		if ( EVO_CPT_AULA !== get_post_type( $id ) || ! Access::can_view_aula( $id ) ) {
			return '';
		}
		return self::wrap( Render::aula( $id ) );
	}
}
