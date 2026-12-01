<?php
/**
 * Regiões do corpo: imagem de cada região e navegação visual por região
 * (círculos com a área marcada, como no Connect atual).
 *
 *   [evo_regioes]  Navegação por região (grupos + círculos)
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Regions {

	const META = 'evo_imagem';

	public static function init(): void {
		add_action( EVO_TAX_REGIAO . '_add_form_fields', array( __CLASS__, 'add_field' ) );
		add_action( EVO_TAX_REGIAO . '_edit_form_fields', array( __CLASS__, 'edit_field' ) );
		add_action( 'created_' . EVO_TAX_REGIAO, array( __CLASS__, 'save' ) );
		add_action( 'edited_' . EVO_TAX_REGIAO, array( __CLASS__, 'save' ) );
		add_filter( 'manage_edit-' . EVO_TAX_REGIAO . '_columns', array( __CLASS__, 'columns' ) );
		add_filter( 'manage_' . EVO_TAX_REGIAO . '_custom_column', array( __CLASS__, 'column' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_shortcode( 'evo_regioes', fn() => '<div class="evo-connect">' . self::nav() . '</div>' );
	}

	public static function image_id( int $term_id ): int {
		return (int) get_term_meta( $term_id, self::META, true );
	}

	/* ---------------- Painel ---------------- */

	public static function admin_assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || EVO_TAX_REGIAO !== $screen->taxonomy ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'evo-admin', EVO_CONNECT_URL . 'assets/css/admin.css', array(), EVO_CONNECT_VERSION );
		wp_add_inline_script( 'jquery-core', "jQuery(function($){var f;$(document).on('click','.evo-term-img-pick',function(e){e.preventDefault();var w=$(this).closest('.evo-term-img');f=wp.media({title:'Imagem da região',button:{text:'Usar imagem'},library:{type:'image'},multiple:false});f.on('select',function(){var a=f.state().get('selection').first().toJSON();w.find('input').val(a.id);var u=(a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url);w.find('img').attr('src',u).prop('hidden',false);w.find('.evo-term-img-clear').prop('hidden',false);});f.open();});$(document).on('click','.evo-term-img-clear',function(e){e.preventDefault();var w=$(this).closest('.evo-term-img');w.find('input').val('');w.find('img').prop('hidden',true);$(this).prop('hidden',true);});$(document).ajaxSuccess(function(e,x,s){if(s&&s.data&&String(s.data).indexOf('action=add-tag')>-1){var w=$('#addtag .evo-term-img');w.find('input').val('');w.find('img').prop('hidden',true);}});});" );
	}

	private static function picker( int $image_id ): void {
		$src = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
		wp_nonce_field( 'evo_regiao_img', '_evo_regiao_nonce' );
		?>
		<div class="evo-term-img">
			<img src="<?php echo esc_url( (string) $src ); ?>" alt="" <?php echo $src ? '' : 'hidden'; ?>>
			<input type="hidden" name="evo_imagem" value="<?php echo $image_id ? (int) $image_id : ''; ?>">
			<button type="button" class="button evo-term-img-pick">Escolher imagem</button>
			<button type="button" class="button-link evo-term-img-clear" <?php echo $src ? '' : 'hidden'; ?>>Remover</button>
		</div>
		<p class="description">Imagem quadrada com a área destacada (ex.: rosto com a região marcada). Aparece em círculo na navegação por região.</p>
		<?php
	}

	public static function add_field(): void {
		echo '<div class="form-field"><label>Imagem</label>';
		self::picker( 0 );
		echo '</div><div class="form-field"><label for="evo-ordem">Ordem</label><input type="number" id="evo-ordem" name="evo_ordem" value="" style="width:90px"><p class="description">Posição na navegação por região (menor aparece primeiro).</p></div>';
	}

	public static function edit_field( \WP_Term $term ): void {
		echo '<tr class="form-field"><th scope="row"><label>Imagem</label></th><td>';
		self::picker( self::image_id( $term->term_id ) );
		echo '</td></tr>';
		printf(
			'<tr class="form-field"><th scope="row"><label for="evo-ordem">Ordem</label></th><td><input type="number" id="evo-ordem" name="evo_ordem" value="%s" style="width:90px"><p class="description">Posição na navegação por região (menor aparece primeiro).</p></td></tr>',
			esc_attr( (string) get_term_meta( $term->term_id, 'evo_ordem', true ) )
		);
	}

	/** Ordena por "Ordem" e depois por nome. */
	public static function sort( array $terms ): array {
		usort( $terms, function ( $a, $b ) {
			$oa = get_term_meta( $a->term_id, 'evo_ordem', true );
			$ob = get_term_meta( $b->term_id, 'evo_ordem', true );
			$oa = '' === $oa ? 999 : (int) $oa;
			$ob = '' === $ob ? 999 : (int) $ob;
			return $oa === $ob ? strcoll( $a->name, $b->name ) : $oa <=> $ob;
		} );
		return $terms;
	}

	public static function save( int $term_id ): void {
		if ( ! isset( $_POST['_evo_regiao_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_evo_regiao_nonce'] ) ), 'evo_regiao_img' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$id = absint( $_POST['evo_imagem'] ?? 0 );
		$id ? update_term_meta( $term_id, self::META, $id ) : delete_term_meta( $term_id, self::META );
		$ordem = isset( $_POST['evo_ordem'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['evo_ordem'] ) ) ) : '';
		'' === $ordem ? delete_term_meta( $term_id, 'evo_ordem' ) : update_term_meta( $term_id, 'evo_ordem', (int) $ordem );
	}

	public static function columns( array $cols ): array {
		return array_slice( $cols, 0, 1, true ) + array( 'evo_img' => 'Imagem' ) + array_slice( $cols, 1, null, true );
	}

	public static function column( $out, string $col, int $term_id ) {
		if ( 'evo_img' !== $col ) {
			return $out;
		}
		$id = self::image_id( $term_id );
		return $id ? wp_get_attachment_image( $id, 'thumbnail' ) : '–';
	}

	/* ---------------- Site ---------------- */

	/**
	 * Árvore de regiões com aulas visíveis para o usuário.
	 *
	 * @return array<int,array{term:\WP_Term,children:\WP_Term[]}>
	 */
	public static function tree(): array {
		$terms = get_terms( array( 'taxonomy' => EVO_TAX_REGIAO, 'hide_empty' => false, 'orderby' => 'name', 'update_term_meta_cache' => true ) );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return array();
		}
		// Regiões com pelo menos uma aula que o usuário pode ver.
		$visible = array();
		$q       = Catalog::query( array(), -1, 1, array( 'fields' => 'ids', 'no_found_rows' => true ) );
		if ( $q->posts ) {
			$visible = array_flip( wp_get_object_terms( $q->posts, EVO_TAX_REGIAO, array( 'fields' => 'ids' ) ) );
		}
		$by_parent = array();
		foreach ( self::sort( $terms ) as $t ) {
			$by_parent[ $t->parent ][] = $t;
		}
		$out = array();
		foreach ( $by_parent[0] ?? array() as $top ) {
			$children = array_values( array_filter( $by_parent[ $top->term_id ] ?? array(), fn( $c ) => isset( $visible[ $c->term_id ] ) ) );
			if ( $children || isset( $visible[ $top->term_id ] ) ) {
				$out[] = array( 'term' => $top, 'children' => $children );
			}
		}
		return $out;
	}

	public static function nav( string $title = '' ): string {
		$tree = self::tree();
		if ( ! $tree ) {
			return '';
		}
		return evo_template_html( 'regioes', array(
			'tree'  => $tree,
			'title' => $title ?: __( 'Navegue por região', 'evo-connect' ),
			'url'   => Settings::catalog_url(),
		) );
	}

	/** Círculo da região: imagem cadastrada ou inicial do nome. */
	public static function circle( \WP_Term $term ): string {
		$id = self::image_id( $term->term_id );
		if ( $id ) {
			return wp_get_attachment_image( $id, 'medium', false, array( 'class' => 'evo-region-img', 'alt' => '', 'loading' => 'lazy' ) );
		}
		return '<span class="evo-region-ph" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $term->name, 0, 1 ) ) ) . '</span>';
	}
}
