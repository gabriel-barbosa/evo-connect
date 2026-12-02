<?php
/**
 * Componentes visuais: cards, trilhos, destaque, catálogo e partes da aula.
 * Os templates em /templates podem ser sobrescritos pelo tema em
 * /evo-connect/{nome}.php.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Render {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function assets(): void {
		wp_enqueue_style( 'evo-connect', EVO_CONNECT_URL . 'assets/css/front.css', array(), EVO_CONNECT_VERSION );
		wp_enqueue_script( 'evo-connect', EVO_CONNECT_URL . 'assets/js/front.js', array(), EVO_CONNECT_VERSION, true );
		wp_localize_script( 'evo-connect', 'EVO_CONNECT', array(
			'rest'  => esc_url_raw( rest_url( 'evo/v1/' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'i18n'  => array(
				'salvo'      => __( 'Na minha lista', 'evo-connect' ),
				'salvar'     => __( 'Minha lista', 'evo-connect' ),
				'semResult'  => __( 'Nenhuma aula encontrada com esses filtros. Tente remover um filtro ou buscar outro termo.', 'evo-connect' ),
				'erro'       => __( 'Não foi possível carregar as aulas. Verifique sua conexão e tente de novo.', 'evo-connect' ),
				'aulas'      => __( '%d aulas', 'evo-connect' ),
				'aula'       => __( '1 aula', 'evo-connect' ),
			),
		) );
	}

	/* ------------------------------------------------------------------ */
	/* Card                                                                */
	/* ------------------------------------------------------------------ */

	/** Dados de uma aula para os templates. */
	public static function card_data( int $post_id ): array {
		$user_id  = get_current_user_id();
		$progress = $user_id ? Progress::get( $user_id, $post_id ) : null;
		$formato  = get_the_terms( $post_id, EVO_TAX_FORMATO );
		$produtos = get_the_terms( $post_id, EVO_TAX_PRODUTO );
		$regioes  = get_the_terms( $post_id, EVO_TAX_REGIAO );

		return array(
			'id'        => $post_id,
			'title'     => get_the_title( $post_id ),
			'url'       => get_permalink( $post_id ),
			'thumb'     => self::thumb_html( $post_id ),
			'duration'  => evo_format_duration( (int) evo_aula_meta( $post_id, 'duration', 0 ) ),
			'formato'   => ( $formato && ! is_wp_error( $formato ) ) ? $formato[0]->name : '',
			'produto'   => ( $produtos && ! is_wp_error( $produtos ) ) ? self::leaf_terms( $produtos )[0]->name : '',
			'regiao'    => ( $regioes && ! is_wp_error( $regioes ) ) ? $regioes[0]->name : '',
			'produtos'  => ( $produtos && ! is_wp_error( $produtos ) ) ? self::leaf_terms( $produtos ) : array(),
			'regioes'   => ( $regioes && ! is_wp_error( $regioes ) ) ? wp_list_pluck( $regioes, 'name' ) : array(),
			'refs'      => count( Aula_Meta::get_referencias( $post_id ) ),
			'percent'   => $progress ? (int) $progress['percent'] : 0,
			'completed' => $progress ? (bool) $progress['completed'] : false,
			'publico'   => wp_get_object_terms( $post_id, EVO_TAX_PUBLICO, array( 'fields' => 'slugs' ) ),
		);
	}

	/**
	 * Termos sem o "pai" quando o filho também está marcado
	 * (EvoFill + EvoFill Derm vira só EvoFill Derm).
	 *
	 * @param \WP_Term[] $terms
	 * @return \WP_Term[]
	 */
	public static function leaf_terms( array $terms ): array {
		$parents = array_filter( wp_list_pluck( $terms, 'parent' ) );
		$leaves  = array_values( array_filter( $terms, fn( $t ) => ! in_array( $t->term_id, $parents, true ) ) );
		return $leaves ?: $terms;
	}

	/**
	 * Etiquetas da aula: produtos coloridos e regiões.
	 *
	 * @param \WP_Term[] $produtos
	 * @param string[]   $regioes
	 */
	public static function chips( array $produtos, array $regioes, int $max_prod = 2, int $max_reg = 2 ): string {
		$out = '';
		foreach ( array_slice( $produtos, 0, $max_prod ) as $t ) {
			$out .= Products::chip( $t );
		}
		if ( count( $produtos ) > $max_prod ) {
			$out .= sprintf( '<span class="evo-chip evo-chip--more" title="%s">+%d</span>', esc_attr( implode( ', ', wp_list_pluck( array_slice( $produtos, $max_prod ), 'name' ) ) ), count( $produtos ) - $max_prod );
		}
		foreach ( array_slice( $regioes, 0, $max_reg ) as $r ) {
			$out .= '<span class="evo-chip evo-chip--reg">' . esc_html( $r ) . '</span>';
		}
		if ( count( $regioes ) > $max_reg ) {
			$out .= sprintf( '<span class="evo-chip evo-chip--more" title="%s">+%d</span>', esc_attr( implode( ', ', array_slice( $regioes, $max_reg ) ) ), count( $regioes ) - $max_reg );
		}
		return $out ? '<span class="evo-chips">' . $out . '</span>' : '';
	}

	public static function card( int $post_id ): string {
		return evo_template_html( 'card', array( 'aula' => self::card_data( $post_id ) ) );
	}

	/**
	 * Imagem da aula: destacada, thumbnail do Panda ou arte gerada.
	 */
	public static function thumb_html( int $post_id, string $size = 'medium_large' ): string {
		if ( has_post_thumbnail( $post_id ) ) {
			return get_the_post_thumbnail( $post_id, $size, array( 'class' => 'evo-thumb-img', 'loading' => 'lazy', 'alt' => '' ) );
		}
		$remote = (string) evo_aula_meta( $post_id, 'thumb_url' );
		if ( $remote ) {
			return sprintf( '<img class="evo-thumb-img" src="%s" alt="" loading="lazy" decoding="async">', esc_url( $remote ) );
		}
		return self::art( $post_id );
	}

	/**
	 * Arte molecular gerada a partir do ID da aula, no tom do produto.
	 */
	public static function art( int $post_id ): string {
		$produtos = get_the_terms( $post_id, EVO_TAX_PRODUTO );
		$seed_key = ( $produtos && ! is_wp_error( $produtos ) ) ? $produtos[0]->slug : 'evo';
		$hue      = 190 + ( crc32( $seed_key ) % 60 );
		$state    = crc32( 'aula-' . $post_id );
		$rand     = function () use ( &$state ) {
			$state = ( $state * 1664525 + 1013904223 ) & 0xFFFFFFFF;
			return $state / 4294967296;
		};

		$nodes = array();
		for ( $i = 0; $i < 9; $i++ ) {
			$nodes[] = array( 20 + $rand() * 280, 15 + $rand() * 150, 2 + $rand() * 5 );
		}
		$lines = '';
		$count = count( $nodes );
		for ( $i = 0; $i < $count; $i++ ) {
			for ( $j = $i + 1; $j < $count; $j++ ) {
				$d = hypot( $nodes[ $i ][0] - $nodes[ $j ][0], $nodes[ $i ][1] - $nodes[ $j ][1] );
				if ( $d < 110 ) {
					$lines .= sprintf( '<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="hsla(%d,60%%,92%%,%.2f)"/>', $nodes[ $i ][0], $nodes[ $i ][1], $nodes[ $j ][0], $nodes[ $j ][1], $hue, ( 1 - $d / 110 ) * 0.55 );
				}
			}
		}
		$dots = '';
		foreach ( $nodes as $n ) {
			$dots .= sprintf( '<circle cx="%.1f" cy="%.1f" r="%.1f" fill="hsla(%d,70%%,94%%,.9)"/>', $n[0], $n[1], $n[2], $hue );
		}
		$gx  = 30 + $rand() * 60;
		$gid = 'evo-g' . $post_id;
		return sprintf(
			'<svg class="evo-thumb-art" viewBox="0 0 320 180" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><defs><linearGradient id="%1$s" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="hsl(%2$d,42%%,60%%)"/><stop offset="1" stop-color="hsl(%3$d,45%%,28%%)"/></linearGradient><radialGradient id="%1$sr" cx="%4$.0f%%" cy="40%%" r="60%%"><stop offset="0" stop-color="hsla(%2$d,70%%,85%%,.45)"/><stop offset="1" stop-color="hsla(%2$d,70%%,85%%,0)"/></radialGradient></defs><rect width="320" height="180" fill="url(#%1$s)"/><rect width="320" height="180" fill="url(#%1$sr)"/><g stroke-width="1">%5$s</g>%6$s</svg>',
			esc_attr( $gid ),
			$hue,
			$hue + 16,
			$gx,
			$lines,
			$dots
		);
	}

	/* ------------------------------------------------------------------ */
	/* Trilho, destaque, grade                                             */
	/* ------------------------------------------------------------------ */

	public static function rail( string $title, array $ids, string $more_url = '', string $note = '' ): string {
		if ( ! $ids ) {
			return '';
		}
		$cards = '';
		foreach ( $ids as $id ) {
			$cards .= self::card( (int) $id );
		}
		$count = count( $ids );
		$note  = $note ?: sprintf( _n( '%d aula', '%d aulas', $count, 'evo-connect' ), $count );
		$more  = $more_url ? sprintf( '<a class="evo-rail-more" href="%s">%s %s</a>', esc_url( $more_url ), esc_html__( 'Ver todas', 'evo-connect' ), evo_icon( 'chevron', 14 ) ) : '';
		return sprintf(
			'<section class="evo-rail-section"><div class="evo-row-head"><h2>%s</h2><span class="evo-row-note">%s</span>%s</div><div class="evo-rail" tabindex="0">%s</div></section>',
			esc_html( $title ),
			esc_html( $note ),
			$more,
			$cards
		);
	}

	public static function grid( array $ids ): string {
		$cards = '';
		foreach ( $ids as $id ) {
			$cards .= self::card( (int) $id );
		}
		return '<div class="evo-grid">' . $cards . '</div>';
	}

	/**
	 * Destaque do topo. Com mais de uma aula vira slider.
	 *
	 * @param int[] $ids IDs específicos (opcional); padrão = destaques configurados.
	 */
	public static function hero( array $ids = array() ): string {
		$ids = $ids ?: Catalog::featured_ids();
		if ( ! $ids ) {
			return '';
		}
		$slides = array();
		foreach ( $ids as $id ) {
			$data             = self::card_data( (int) $id );
			$data['excerpt']  = get_the_excerpt( (int) $id );
			$data['image']    = self::hero_image( (int) $id );
			$slides[]         = $data;
		}
		return evo_template_html( 'destaque', array(
			'slides'   => $slides,
			'autoplay' => (int) Settings::get( 'hero_autoplay' ),
		) );
	}

	/** Imagem grande do slide (destacada ou thumbnail do Panda); vazio = campo molecular. */
	private static function hero_image( int $post_id ): string {
		if ( has_post_thumbnail( $post_id ) ) {
			return (string) get_the_post_thumbnail_url( $post_id, 'large' );
		}
		return (string) evo_aula_meta( $post_id, 'thumb_url' );
	}

	/** Composição padrão da home. */
	public static function home(): string {
		$out  = '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
		$out .= self::hero();
		$out .= '<div class="evo-rails">';
		$uid  = get_current_user_id();
		if ( $uid ) {
			$out .= self::rail( __( 'Continue assistindo', 'evo-connect' ), Catalog::rail_ids( 'continuar' ) );
		}
		$out .= self::rail( __( 'Novidades', 'evo-connect' ), Catalog::rail_ids( 'novidades' ), Settings::catalog_url() );
		$out .= self::rail(
			__( 'Mais assistidas', 'evo-connect' ),
			Catalog::rail_ids( 'populares' ),
			'',
			sprintf( __( 'últimos %d dias', 'evo-connect' ), (int) Settings::get( 'popular_days' ) )
		);
		if ( $uid ) {
			$out .= self::rail( __( 'Minha lista', 'evo-connect' ), Catalog::rail_ids( 'minha-lista' ) );
		}
		$cats = get_terms( array( 'taxonomy' => EVO_TAX_CATEGORIA, 'parent' => 0, 'hide_empty' => true, 'orderby' => 'term_order' ) );
		if ( $cats && ! is_wp_error( $cats ) ) {
			foreach ( $cats as $cat ) {
				$out .= self::rail(
					$cat->name,
					Catalog::rail_ids( 'categoria', $cat->slug ),
					add_query_arg( 'categoria', $cat->slug, Settings::catalog_url() )
				);
			}
		}
		$out .= '</div>';
		return $out;
	}

	/** Catálogo com barra de filtros e grade (filtra sem recarregar). */
	public static function catalog( array $preset = array() ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- leitura de filtros públicos.
		$filters = Catalog::filters_from( array_merge( $_GET, $preset ) );
		$page    = max( 1, (int) ( $_GET['pagina'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$query   = Catalog::query( $filters, Catalog::PER_PAGE, $page, array( 'fields' => 'ids' ) );

		$options = array();
		foreach ( Catalog::params() as $param => $taxonomy ) {
			$options[ $param ] = array(
				'label' => evo_filter_taxonomies()[ $taxonomy ] ?? $param,
				'terms' => self::term_tree( $taxonomy ),
			);
		}

		return evo_template_html( 'catalogo', array(
			'filters' => $filters,
			'options' => $options,
			'ids'     => $query->posts,
			'total'   => (int) $query->found_posts,
			'pages'   => (int) $query->max_num_pages,
			'page'    => $page,
			'action'  => Settings::catalog_url(),
		) );
	}

	/** Termos com hierarquia para os selects de filtro. */
	public static function term_tree( string $taxonomy ): array {
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true, 'orderby' => 'name' ) );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return array();
		}
		$by_parent = array();
		foreach ( $terms as $t ) {
			$by_parent[ $t->parent ][] = $t;
		}
		$out  = array();
		$walk = function ( int $parent, int $depth ) use ( &$walk, &$out, $by_parent ) {
			foreach ( $by_parent[ $parent ] ?? array() as $t ) {
				$out[ $t->slug ] = str_repeat( '  ', $depth ) . $t->name;
				$walk( $t->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );
		// Termos cujo pai está vazio (sem aulas) entram no fim.
		foreach ( $terms as $t ) {
			if ( ! isset( $out[ $t->slug ] ) ) {
				$out[ $t->slug ] = $t->name;
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Página da aula                                                      */
	/* ------------------------------------------------------------------ */

	/** Bloco completo da aula (player, informações, tabela, referências). */
	public static function aula( int $aula_id ): string {
		return evo_template_html( 'aula', array( 'aula_id' => $aula_id ) );
	}

	public static function player( int $aula_id ): string {
		$src = Panda::embed_url( $aula_id );
		if ( ! $src ) {
			return '<div class="evo-player evo-player--empty"><p>' . esc_html__( 'Vídeo ainda não disponível.', 'evo-connect' ) . '</p></div>';
		}
		$uid      = get_current_user_id();
		$progress = $uid ? Progress::get( $uid, $aula_id ) : null;
		$resume   = ( $progress && ! $progress['completed'] && $progress['position'] >= 10 ) ? (int) $progress['position'] : 0;

		wp_enqueue_script( 'evo-player', EVO_CONNECT_URL . 'assets/js/player.js', array( 'evo-connect' ), EVO_CONNECT_VERSION, true );

		return sprintf(
			'<div class="evo-player" data-evo-player data-aula="%1$d" data-origin="%2$s" data-resume="%3$d" data-duration="%4$d" data-logged="%5$d">
				<iframe src="%6$s" title="%7$s" allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen loading="eager" referrerpolicy="strict-origin-when-cross-origin"></iframe>
			</div>%8$s',
			$aula_id,
			esc_attr( Panda::player_origin( $aula_id ) ),
			$resume,
			(int) evo_aula_meta( $aula_id, 'duration', 0 ),
			$uid ? 1 : 0,
			esc_url( $src ),
			esc_attr( get_the_title( $aula_id ) ),
			$resume ? sprintf(
				'<div class="evo-resume" data-evo-resume><span>%s</span><button type="button" class="evo-btn evo-btn--small" data-evo-resume-go>%s</button><button type="button" class="evo-btn evo-btn--ghost evo-btn--small" data-evo-resume-close>%s</button></div>',
				esc_html( sprintf( __( 'Você parou em %s.', 'evo-connect' ), evo_format_clock( $resume ) ) ),
				esc_html__( 'Continuar de onde parei', 'evo-connect' ),
				esc_html__( 'Começar do início', 'evo-connect' )
			) : ''
		);
	}

	public static function tabela( int $aula_id ): string {
		$rows = Aula_Meta::get_tabela( $aula_id );
		if ( ! $rows ) {
			return '';
		}
		$cols    = Aula_Meta::tabela_cols( $aula_id );
		$produto = function ( int $term_id ): string {
			$t = $term_id ? get_term( $term_id ) : null;
			return ( $t && ! is_wp_error( $t ) ) ? $t->name : '–';
		};
		$data   = array();
		$totals = array();
		foreach ( $rows as $r ) {
			$unica = ! empty( $r['unica'] );
			$total = (float) $r['esq'] + ( $unica ? 0 : (float) $r['dir'] );
			$nome  = $produto( (int) $r['produto'] );
			$cor   = (int) $r['produto'] ? Products::color( (int) $r['produto'] ) : '';
			$key   = $nome . '|' . $r['unidade'];
			$totals[ $key ] = array(
				'cor'     => $cor,
				'produto' => $nome,
				'unidade' => $r['unidade'],
				'total'   => ( $totals[ $key ]['total'] ?? 0 ) + $total,
			);
			$data[] = array(
				// Linhas antigas (v0.2) guardavam o ID do termo; as novas guardam texto.
				'regiao'   => is_numeric( $r['regiao'] ?? '' ) ? $produto( (int) $r['regiao'] ) : (string) ( $r['regiao'] ?? '' ),
				'plano'    => (string) ( $r['plano'] ?? '' ),
				'produto'  => $nome,
				'cor'      => $cor,
				'diluicao' => (string) ( $r['diluicao'] ?? '' ),
				'unica'    => $unica,
				'esq'      => (float) $r['esq'],
				'dir'      => (float) $r['dir'],
				'total'    => $total,
				'unidade'  => $r['unidade'],
			);
		}
		// Coluna opcional só aparece se estiver ligada e tiver algum valor.
		$show = array(
			'plano'    => $cols['plano'] && array_filter( array_column( $data, 'plano' ) ),
			'diluicao' => $cols['diluicao'] && array_filter( array_column( $data, 'diluicao' ) ),
		);
		return evo_template_html( 'tabela', array( 'rows' => $data, 'totals' => array_values( $totals ), 'show' => array_map( 'boolval', $show ) ) );
	}

	/** Referência com DOI e URLs clicáveis. */
	public static function format_reference( string $ref ): string {
		$html = esc_html( $ref );
		$html = preg_replace_callback(
			'#\b(?:doi:\s*|https?://(?:dx\.)?doi\.org/)(10\.\d{4,9}/[^\s<]+[^\s<.,;)])#i',
			fn( $m ) => sprintf( '<a href="https://doi.org/%1$s" target="_blank" rel="noopener">doi:%1$s</a>', $m[1] ),
			$html
		);
		$html = preg_replace_callback(
			'#(?<!["=/])\bhttps?://(?!(?:dx\.)?doi\.org)[^\s<]+[^\s<.,;)]#i',
			fn( $m ) => sprintf( '<a href="%1$s" target="_blank" rel="noopener">%1$s</a>', $m[0] ),
			$html
		);
		return $html;
	}

	public static function save_button( int $aula_id ): string {
		$uid = get_current_user_id();
		if ( ! $uid ) {
			return '';
		}
		$saved = Favorites::has( $uid, $aula_id );
		return sprintf(
			'<button type="button" class="evo-btn evo-btn--ghost" data-evo-save="%d" aria-pressed="%s">%s<span>%s</span></button>',
			$aula_id,
			$saved ? 'true' : 'false',
			evo_icon( $saved ? 'check' : 'plus' ),
			esc_html( $saved ? __( 'Na minha lista', 'evo-connect' ) : __( 'Minha lista', 'evo-connect' ) )
		);
	}
}
