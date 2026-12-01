<?php
/**
 * Cor de cada produto (a cor da embalagem), usada nas etiquetas dos cards,
 * do destaque, da página da aula e da tabela de aplicação.
 * Um subproduto sem cor herda a cor do produto pai.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Products {

	const META = 'evo_cor';

	public static function init(): void {
		add_action( EVO_TAX_PRODUTO . '_add_form_fields', array( __CLASS__, 'add_field' ) );
		add_action( EVO_TAX_PRODUTO . '_edit_form_fields', array( __CLASS__, 'edit_field' ) );
		add_action( 'created_' . EVO_TAX_PRODUTO, array( __CLASS__, 'save' ) );
		add_action( 'edited_' . EVO_TAX_PRODUTO, array( __CLASS__, 'save' ) );
		add_filter( 'manage_edit-' . EVO_TAX_PRODUTO . '_columns', array( __CLASS__, 'columns' ) );
		add_filter( 'manage_' . EVO_TAX_PRODUTO . '_custom_column', array( __CLASS__, 'column' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}

	/** Cor do produto (ou do pai), em #rrggbb; vazio se nenhuma. */
	public static function color( $term ): string {
		$term = $term instanceof \WP_Term ? $term : get_term( (int) $term, EVO_TAX_PRODUTO );
		for ( $i = 0; $term instanceof \WP_Term && $i < 5; $i++ ) {
			$c = (string) get_term_meta( $term->term_id, self::META, true );
			if ( $c ) {
				return $c;
			}
			$term = $term->parent ? get_term( $term->parent, EVO_TAX_PRODUTO ) : null;
		}
		return '';
	}

	/**
	 * Etiqueta colorida de produto.
	 */
	public static function chip( \WP_Term $term, string $tag = 'span', string $href = '' ): string {
		$color = self::color( $term );
		$style = $color ? sprintf( ' style="--evo-c:%s"', esc_attr( $color ) ) : '';
		if ( 'a' === $tag && $href ) {
			return sprintf( '<a class="evo-chip evo-chip--prod" href="%s"%s><i aria-hidden="true"></i>%s</a>', esc_url( $href ), $style, esc_html( $term->name ) );
		}
		return sprintf( '<span class="evo-chip evo-chip--prod"%s><i aria-hidden="true"></i>%s</span>', $style, esc_html( $term->name ) );
	}

	/* ---------------- Painel ---------------- */

	public static function admin_assets(): void {
		$screen = get_current_screen();
		if ( ! $screen || EVO_TAX_PRODUTO !== $screen->taxonomy ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_style( 'evo-admin', EVO_CONNECT_URL . 'assets/css/admin.css', array(), EVO_CONNECT_VERSION );
		wp_add_inline_script( 'wp-color-picker', "jQuery(function($){ $('.evo-color').wpColorPicker(); $(document).ajaxSuccess(function(e,x,s){ if(s&&s.data&&String(s.data).indexOf('action=add-tag')>-1){ $('#addtag .evo-color').wpColorPicker('color',''); $('#addtag .evo-color').val(''); } }); });" );
	}

	private static function input( string $value ): void {
		wp_nonce_field( 'evo_produto_cor', '_evo_produto_nonce' );
		printf( '<input type="text" name="evo_cor" class="evo-color" value="%s" data-default-color="">', esc_attr( $value ) );
		echo '<p class="description">Cor da embalagem. Aparece na etiqueta do produto nos cards e nas aulas. Subprodutos sem cor usam a do produto pai.</p>';
	}

	public static function add_field(): void {
		echo '<div class="form-field"><label>Cor</label>';
		self::input( '' );
		echo '</div>';
	}

	public static function edit_field( \WP_Term $term ): void {
		echo '<tr class="form-field"><th scope="row"><label>Cor</label></th><td>';
		self::input( (string) get_term_meta( $term->term_id, self::META, true ) );
		echo '</td></tr>';
	}

	public static function save( int $term_id ): void {
		if ( ! isset( $_POST['_evo_produto_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_evo_produto_nonce'] ) ), 'evo_produto_cor' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$color = sanitize_hex_color( wp_unslash( (string) ( $_POST['evo_cor'] ?? '' ) ) );
		$color ? update_term_meta( $term_id, self::META, $color ) : delete_term_meta( $term_id, self::META );
	}

	public static function columns( array $cols ): array {
		return array_slice( $cols, 0, 2, true ) + array( 'evo_cor' => 'Cor' ) + array_slice( $cols, 2, null, true );
	}

	public static function column( $out, string $col, int $term_id ) {
		if ( 'evo_cor' !== $col ) {
			return $out;
		}
		$c = self::color( $term_id );
		return $c ? sprintf( '<span class="evo-swatch" style="background:%s" title="%s"></span>', esc_attr( $c ), esc_attr( $c ) ) : '–';
	}
}
