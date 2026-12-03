<?php
/**
 * Séries: conjuntos de aulas em sequência (ex.: as aulas de um evento,
 * um curso em módulos). A aula continua sendo uma aula normal, com
 * formato, produto, região e categoria; a série só agrupa e ordena.
 *
 *   - Cada aula pode estar em uma série, com o número do episódio.
 *   - Cada série tem capa (imagem) e descrição.
 *   - Página da série: /aulas/serie/{slug}
 *   - Linha "Séries" configurável na home.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Series {

	const META_EP   = '_evo_serie_ep';
	const META_CAPA = 'evo_capa';

	public static function init(): void {
		add_action( 'add_meta_boxes', function () {
			add_meta_box( 'evo-serie', 'Série', array( __CLASS__, 'box' ), EVO_CPT_AULA, 'side', 'default' );
		} );
		add_action( 'save_post_' . EVO_CPT_AULA, array( __CLASS__, 'save' ), 15, 2 );
		add_action( EVO_TAX_SERIE . '_add_form_fields', array( __CLASS__, 'term_add' ) );
		add_action( EVO_TAX_SERIE . '_edit_form_fields', array( __CLASS__, 'term_edit' ) );
		add_action( 'created_' . EVO_TAX_SERIE, array( __CLASS__, 'term_save' ) );
		add_action( 'edited_' . EVO_TAX_SERIE, array( __CLASS__, 'term_save' ) );
		add_filter( 'manage_edit-' . EVO_TAX_SERIE . '_columns', fn( $c ) => array_slice( $c, 0, 1, true ) + array( 'evo_capa' => 'Capa' ) + array_slice( $c, 1, null, true ) );
		add_filter( 'manage_' . EVO_TAX_SERIE . '_custom_column', array( __CLASS__, 'term_column' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_shortcode( 'evo_series', fn( $atts ) => '<div class="evo-connect">' . self::rail( (string) ( ( (array) $atts )['titulo'] ?? '' ), (int) ( ( (array) $atts )['limite'] ?? 12 ) ) . '</div>' );
	}

	/* ------------------------------------------------------------------ */
	/* Leitura                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Série da aula: id, name, slug, url, ep, total. null se não tiver.
	 */
	public static function of( int $aula_id ): ?array {
		$terms = get_the_terms( $aula_id, EVO_TAX_SERIE );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}
		$t = $terms[0];
		return array(
			'id'    => (int) $t->term_id,
			'name'  => $t->name,
			'slug'  => $t->slug,
			'url'   => (string) get_term_link( $t ),
			'ep'    => max( 1, (int) get_post_meta( $aula_id, self::META_EP, true ) ?: self::position( $aula_id, (int) $t->term_id ) ),
			'total' => (int) $t->count,
		);
	}

	/** Posição da aula na série quando o número do episódio não foi informado. */
	private static function position( int $aula_id, int $term_id ): int {
		$i = array_search( $aula_id, self::episodes( $term_id, false ), true );
		return false === $i ? 1 : $i + 1;
	}

	/**
	 * Aulas da série na ordem dos episódios (só as que o usuário pode ver).
	 *
	 * @return int[]
	 */
	public static function episodes( int $term_id, bool $respect_access = true ): array {
		$cache_key = 'evo_serie_eps_' . $term_id . '_' . ( $respect_access ? get_current_user_id() : 'all' ) . '_' . wp_cache_get_last_changed( 'posts' );
		$cached    = wp_cache_get( $cache_key, 'evo_connect' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$tax = array( array( 'taxonomy' => EVO_TAX_SERIE, 'field' => 'term_id', 'terms' => $term_id ) );
		if ( $respect_access && Access::tax_query() ) {
			$tax[] = Access::tax_query();
		}
		$ids = get_posts( array(
			'post_type'      => EVO_CPT_AULA,
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'orderby'        => 'date',
			'order'          => 'ASC',
			'tax_query'      => array_merge( array( 'relation' => 'AND' ), $tax ), // phpcs:ignore WordPress.DB.SlowDBQuery
		) );
		$order = array();
		foreach ( $ids as $i => $id ) {
			$ep           = (int) get_post_meta( $id, self::META_EP, true );
			$order[ $id ] = ( $ep ?: 9999 ) * 1000 + $i;
		}
		asort( $order );
		$ids = array_map( 'intval', array_keys( $order ) );
		wp_cache_set( $cache_key, $ids, 'evo_connect', 300 );
		return $ids;
	}

	/**
	 * Progresso do usuário na série.
	 *
	 * @return array{done:int,total:int,next:int,started:bool}
	 */
	public static function progress( int $term_id ): array {
		$eps  = self::episodes( $term_id );
		$uid  = get_current_user_id();
		$prog = $uid ? Progress::for_user( $uid ) : array();
		$done = 0;
		$next = 0;
		$started = false;
		foreach ( $eps as $id ) {
			$p = $prog[ $id ] ?? null;
			if ( $p ) {
				$started = true;
			}
			if ( $p && $p['completed'] ) {
				$done++;
			} elseif ( ! $next ) {
				$next = $id;
			}
		}
		return array( 'done' => $done, 'total' => count( $eps ), 'next' => $next ?: ( $eps[0] ?? 0 ), 'started' => $started );
	}

	/** Capa da série: imagem cadastrada ou imagem da primeira aula. */
	public static function cover_html( \WP_Term $term, string $size = 'medium_large' ): string {
		$id = (int) get_term_meta( $term->term_id, self::META_CAPA, true );
		if ( $id ) {
			return wp_get_attachment_image( $id, $size, false, array( 'class' => 'evo-thumb-img', 'alt' => '', 'loading' => 'lazy' ) );
		}
		$eps = self::episodes( $term->term_id );
		return $eps ? Render::thumb_html( $eps[0], $size ) : '';
	}

	/** Séries com pelo menos uma aula visível para o usuário, mais recentes primeiro. */
	public static function visible_terms( int $limit = 12 ): array {
		$terms = get_terms( array( 'taxonomy' => EVO_TAX_SERIE, 'hide_empty' => true ) );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $t ) {
			$eps = self::episodes( $t->term_id );
			if ( $eps ) {
				$out[] = array( 'term' => $t, 'latest' => (int) get_post_time( 'U', true, end( $eps ) ) );
			}
		}
		usort( $out, fn( $a, $b ) => $b['latest'] <=> $a['latest'] );
		return array_slice( wp_list_pluck( $out, 'term' ), 0, $limit );
	}

	/* ------------------------------------------------------------------ */
	/* Componentes                                                         */
	/* ------------------------------------------------------------------ */

	public static function card( \WP_Term $term ): string {
		return evo_template_html( 'serie-card', array( 'term' => $term, 'progress' => self::progress( $term->term_id ) ) );
	}

	/** Linha de séries para a home. */
	public static function rail( string $title = '', int $limit = 12 ): string {
		$terms = self::visible_terms( $limit );
		if ( ! $terms ) {
			return '';
		}
		$cards = '';
		foreach ( $terms as $t ) {
			$cards .= self::card( $t );
		}
		$count = count( $terms );
		return sprintf(
			'<section class="evo-rail-section"><div class="evo-row-head"><h2>%s</h2><span class="evo-row-note">%s</span></div><div class="evo-rail evo-rail--series" tabindex="0">%s</div></section>',
			esc_html( $title ?: __( 'Séries', 'evo-connect' ) ),
			esc_html( sprintf( _n( '%d série', '%d séries', $count, 'evo-connect' ), $count ) ),
			$cards
		);
	}

	/** Página da série. */
	public static function page( \WP_Term $term ): string {
		return evo_template_html( 'serie', array(
			'term'     => $term,
			'episodes' => self::episodes( $term->term_id ),
			'progress' => self::progress( $term->term_id ),
		) );
	}

	/* ------------------------------------------------------------------ */
	/* Painel                                                              */
	/* ------------------------------------------------------------------ */

	public static function box( \WP_Post $post ): void {
		wp_nonce_field( 'evo_serie_' . $post->ID, '_evo_serie_nonce' );
		$current = wp_get_object_terms( $post->ID, EVO_TAX_SERIE, array( 'fields' => 'ids' ) );
		$current = ( $current && ! is_wp_error( $current ) ) ? (int) $current[0] : 0;
		$terms   = get_terms( array( 'taxonomy' => EVO_TAX_SERIE, 'hide_empty' => false, 'orderby' => 'name' ) );
		$ep      = (int) get_post_meta( $post->ID, self::META_EP, true );
		?>
		<p>
			<label for="evo-serie-sel" class="screen-reader-text">Série</label>
			<select id="evo-serie-sel" name="evo_serie" style="width:100%">
				<option value="">Não faz parte de uma série</option>
				<?php foreach ( is_array( $terms ) ? $terms : array() as $t ) : ?>
					<option value="<?php echo (int) $t->term_id; ?>" <?php selected( $current, (int) $t->term_id ); ?>><?php echo esc_html( $t->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="evo-serie-ep">Episódio nº</label>
			<input type="number" id="evo-serie-ep" name="evo_serie_ep" min="1" max="999" value="<?php echo $ep ? (int) $ep : ''; ?>" style="width:80px">
		</p>
		<p class="description">Sem número, a ordem segue a data de publicação. <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . EVO_TAX_SERIE . '&post_type=' . EVO_CPT_AULA ) ); ?>">Criar ou editar séries</a></p>
		<?php
	}

	public static function save( int $post_id, \WP_Post $post ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['_evo_serie_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_evo_serie_nonce'] ) ), 'evo_serie_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$term = absint( $_POST['evo_serie'] ?? 0 );
		wp_set_object_terms( $post_id, $term ? array( $term ) : array(), EVO_TAX_SERIE );
		$ep = absint( $_POST['evo_serie_ep'] ?? 0 );
		$ep && $term ? update_post_meta( $post_id, self::META_EP, $ep ) : delete_post_meta( $post_id, self::META_EP );
	}

	public static function admin_assets(): void {
		$screen = get_current_screen();
		if ( ! $screen || EVO_TAX_SERIE !== $screen->taxonomy ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'evo-admin', EVO_CONNECT_URL . 'assets/css/admin.css', array(), EVO_CONNECT_VERSION );
		wp_add_inline_script( 'jquery-core', "jQuery(function($){var f;$(document).on('click','.evo-capa-pick',function(e){e.preventDefault();var w=$(this).closest('.evo-capa');f=wp.media({title:'Capa da série',button:{text:'Usar imagem'},library:{type:'image'},multiple:false});f.on('select',function(){var a=f.state().get('selection').first().toJSON();w.find('input').val(a.id);w.find('img').attr('src',(a.sizes&&a.sizes.medium?a.sizes.medium.url:a.url)).prop('hidden',false);w.find('.evo-capa-clear').prop('hidden',false);});f.open();});$(document).on('click','.evo-capa-clear',function(e){e.preventDefault();var w=$(this).closest('.evo-capa');w.find('input').val('');w.find('img').prop('hidden',true);$(this).prop('hidden',true);});});" );
	}

	private static function capa_field( int $image_id ): void {
		$src = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
		wp_nonce_field( 'evo_serie_capa', '_evo_capa_nonce' );
		?>
		<div class="evo-capa">
			<img src="<?php echo esc_url( (string) $src ); ?>" alt="" <?php echo $src ? '' : 'hidden'; ?> style="max-width:260px;border-radius:8px;display:block;margin-bottom:6px">
			<input type="hidden" name="evo_capa" value="<?php echo $image_id ? (int) $image_id : ''; ?>">
			<button type="button" class="button evo-capa-pick">Escolher imagem</button>
			<button type="button" class="button-link evo-capa-clear" <?php echo $src ? '' : 'hidden'; ?> style="color:#b32d2e;margin-left:8px">Remover</button>
		</div>
		<p class="description">Imagem horizontal (16:9). Sem capa, usa a imagem da primeira aula. A "Descrição" acima aparece na página da série.</p>
		<?php
	}

	public static function term_add(): void {
		echo '<div class="form-field"><label>Capa</label>';
		self::capa_field( 0 );
		echo '</div>';
	}

	public static function term_edit( \WP_Term $term ): void {
		echo '<tr class="form-field"><th scope="row"><label>Capa</label></th><td>';
		self::capa_field( (int) get_term_meta( $term->term_id, self::META_CAPA, true ) );
		echo '</td></tr>';
	}

	public static function term_save( int $term_id ): void {
		if ( ! isset( $_POST['_evo_capa_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_evo_capa_nonce'] ) ), 'evo_serie_capa' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$id = absint( $_POST['evo_capa'] ?? 0 );
		$id ? update_term_meta( $term_id, self::META_CAPA, $id ) : delete_term_meta( $term_id, self::META_CAPA );
	}

	public static function term_column( $out, string $col, int $term_id ) {
		if ( 'evo_capa' !== $col ) {
			return $out;
		}
		$id = (int) get_term_meta( $term_id, self::META_CAPA, true );
		return $id ? wp_get_attachment_image( $id, array( 96, 54 ), false, array( 'style' => 'border-radius:4px;object-fit:cover;width:96px;height:54px' ) ) : '–';
	}
}
