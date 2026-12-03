<?php
/**
 * Linhas da página inicial, escolhidas e ordenadas em
 * EVO Connect > Página inicial.
 *
 * Cada linha tem um conteúdo (ex.: "Novidades", "Produto: EvoSculpt"),
 * um título opcional e um limite de aulas.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Home_Rows {

	const OPTION = 'evo_connect_home_rows';

	/** Tipos fixos (sem termo). */
	public static function fixed_types(): array {
		return array(
			'continuar'   => __( 'Continue assistindo', 'evo-connect' ),
			'novidades'   => __( 'Novidades', 'evo-connect' ),
			'populares'   => __( 'Mais assistidas', 'evo-connect' ),
			'minha-lista' => __( 'Minha lista', 'evo-connect' ),
			'series'      => __( 'Séries', 'evo-connect' ),
			'categorias'  => __( 'Uma linha para cada categoria', 'evo-connect' ),
		);
	}

	/** Tipos com termo: chave => [taxonomia, rótulo do grupo]. */
	public static function term_types(): array {
		return array(
			'categoria' => array( EVO_TAX_CATEGORIA, __( 'Categoria', 'evo-connect' ) ),
			'produto'   => array( EVO_TAX_PRODUTO, __( 'Produto', 'evo-connect' ) ),
			'regiao'    => array( EVO_TAX_REGIAO, __( 'Região', 'evo-connect' ) ),
			'formato'   => array( EVO_TAX_FORMATO, __( 'Formato', 'evo-connect' ) ),
			'serie'     => array( EVO_TAX_SERIE, __( 'Série', 'evo-connect' ) ),
		);
	}

	public static function defaults(): array {
		return array(
			array( 'tipo' => 'continuar', 'termo' => '', 'titulo' => '', 'limite' => 12 ),
			array( 'tipo' => 'novidades', 'termo' => '', 'titulo' => '', 'limite' => 12 ),
			array( 'tipo' => 'populares', 'termo' => '', 'titulo' => '', 'limite' => 12 ),
			array( 'tipo' => 'minha-lista', 'termo' => '', 'titulo' => '', 'limite' => 12 ),
			array( 'tipo' => 'series', 'termo' => '', 'titulo' => '', 'limite' => 12 ),
			array( 'tipo' => 'categorias', 'termo' => '', 'titulo' => '', 'limite' => 12 ),
		);
	}

	public static function rows(): array {
		$rows = get_option( self::OPTION );
		return is_array( $rows ) ? $rows : self::defaults();
	}

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_evo_home_rows', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', function ( $hook ) {
			if ( str_contains( (string) $hook, 'evo-connect-home' ) ) {
				wp_enqueue_script( 'jquery-ui-sortable' );
				wp_enqueue_style( 'evo-admin', EVO_CONNECT_URL . 'assets/css/admin.css', array(), EVO_CONNECT_VERSION );
			}
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Site                                                                */
	/* ------------------------------------------------------------------ */

	public static function render(): string {
		$out = '';
		foreach ( self::rows() as $row ) {
			$out .= self::render_row( $row );
		}
		return $out;
	}

	public static function render_row( array $row ): string {
		$tipo   = (string) ( $row['tipo'] ?? '' );
		$termo  = (string) ( $row['termo'] ?? '' );
		$limite = max( 1, min( 30, (int) ( $row['limite'] ?? 12 ) ) );
		$titulo = trim( (string) ( $row['titulo'] ?? '' ) );
		$uid    = get_current_user_id();

		switch ( $tipo ) {
			case 'continuar':
			case 'minha-lista':
				if ( ! $uid ) {
					return '';
				}
				return Render::rail( $titulo ?: self::fixed_types()[ $tipo ], Catalog::rail_ids( $tipo, '', $limite ) );

			case 'novidades':
				// Na própria linha de novidades a etiqueta "Novo" seria repetitiva.
				return Render::rail( $titulo ?: self::fixed_types()[ $tipo ], Catalog::rail_ids( 'novidades', '', $limite ), Settings::catalog_url(), '', false );

			case 'populares':
				return Render::rail(
					$titulo ?: self::fixed_types()[ $tipo ],
					Catalog::rail_ids( 'populares', '', $limite ),
					'',
					sprintf( __( 'últimos %d dias', 'evo-connect' ), (int) Settings::get( 'popular_days' ) )
				);

			case 'series':
				return Series::rail( $titulo, $limite );

			case 'categorias':
				$out  = '';
				$cats = get_terms( array( 'taxonomy' => EVO_TAX_CATEGORIA, 'parent' => 0, 'hide_empty' => true ) );
				foreach ( is_array( $cats ) ? $cats : array() as $cat ) {
					$out .= Render::rail( $cat->name, Catalog::rail_ids( 'categoria', $cat->slug, $limite ), add_query_arg( 'categoria', $cat->slug, Settings::catalog_url() ) );
				}
				return $out;

			case 'serie':
				$term = get_term_by( 'slug', $termo, EVO_TAX_SERIE );
				if ( ! $term ) {
					return '';
				}
				$ids = array_slice( Series::episodes( $term->term_id ), 0, $limite );
				return Render::rail( $titulo ?: $term->name, $ids, (string) get_term_link( $term ) );
		}

		$types = self::term_types();
		if ( isset( $types[ $tipo ] ) && $termo ) {
			$term = get_term_by( 'slug', $termo, $types[ $tipo ][0] );
			if ( ! $term ) {
				return '';
			}
			return Render::rail(
				$titulo ?: $term->name,
				Catalog::rail_ids( $tipo, $termo, $limite ),
				add_query_arg( $tipo, $termo, Settings::catalog_url() )
			);
		}
		return '';
	}

	/* ------------------------------------------------------------------ */
	/* Painel                                                              */
	/* ------------------------------------------------------------------ */

	public static function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . EVO_CPT_AULA,
			__( 'Página inicial', 'evo-connect' ),
			__( 'Página inicial', 'evo-connect' ),
			'edit_others_posts',
			'evo-connect-home',
			array( __CLASS__, 'page' ),
			2
		);
	}

	/** Opções do seletor "Conteúdo da linha". */
	private static function content_options(): array {
		$groups = array( __( 'Linhas automáticas', 'evo-connect' ) => array() );
		foreach ( self::fixed_types() as $k => $label ) {
			$groups[ __( 'Linhas automáticas', 'evo-connect' ) ][ $k ] = $label;
		}
		foreach ( self::term_types() as $k => [ $tax, $label ] ) {
			$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'orderby' => 'name' ) );
			if ( ! $terms || is_wp_error( $terms ) ) {
				continue;
			}
			foreach ( $terms as $t ) {
				$groups[ $label ][ $k . ':' . $t->slug ] = $label . ': ' . $t->name;
			}
		}
		return $groups;
	}

	public static function page(): void {
		$rows    = self::rows();
		$options = self::content_options();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved = isset( $_GET['salvo'] );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Página inicial', 'evo-connect' ); ?></h1>
			<?php if ( $saved ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Linhas salvas.', 'evo-connect' ); ?></p></div><?php endif; ?>
			<p><?php esc_html_e( 'Escolha as linhas de aulas que aparecem na home, abaixo do slider de destaques, e arraste para definir a ordem. Linhas sem aulas para a pessoa (ou "Continue assistindo" de quem ainda não começou nada) simplesmente não aparecem.', 'evo-connect' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="evo_home_rows">
				<?php wp_nonce_field( 'evo_home_rows' ); ?>
				<div class="evo-home-rows" id="evo-home-rows">
					<?php
					foreach ( $rows as $i => $row ) {
						self::row_html( (string) $i, $row, $options );
					}
					?>
				</div>
				<script type="text/html" id="tmpl-evo-home-row"><?php self::row_html( '__r__', array( 'tipo' => 'novidades' ), $options ); ?></script>
				<p>
					<button type="button" class="button" id="evo-home-add"><?php esc_html_e( 'Adicionar linha', 'evo-connect' ); ?></button>
					<button type="submit" name="restaurar" value="1" class="button-link" style="margin-left:12px"><?php esc_html_e( 'Voltar ao padrão', 'evo-connect' ); ?></button>
				</p>
				<?php submit_button( __( 'Salvar linhas', 'evo-connect' ) ); ?>
			</form>
		</div>
		<script>
		jQuery(function ($) {
			var $list = $('#evo-home-rows'), n = Date.now();
			$list.sortable({ handle: '.evo-col-handle', axis: 'y' });
			$('#evo-home-add').on('click', function () {
				$list.append($('#tmpl-evo-home-row').html().replace(/__r__/g, 'n' + (n++)));
			});
			$list.on('click', '.evo-home-remove', function () { $(this).closest('.evo-home-row').remove(); });
		});
		</script>
		<?php
	}

	private static function row_html( string $i, array $row, array $options ): void {
		$row   = wp_parse_args( $row, array( 'tipo' => '', 'termo' => '', 'titulo' => '', 'limite' => 12 ) );
		$value = $row['termo'] ? $row['tipo'] . ':' . $row['termo'] : $row['tipo'];
		$n     = 'rows[' . $i . ']';
		?>
		<div class="evo-home-row">
			<span class="evo-col-handle" title="<?php esc_attr_e( 'Arrastar para reordenar', 'evo-connect' ); ?>">⋮⋮</span>
			<label><span><?php esc_html_e( 'Conteúdo', 'evo-connect' ); ?></span>
				<select name="<?php echo esc_attr( $n ); ?>[conteudo]">
					<?php foreach ( $options as $group => $items ) : ?>
						<optgroup label="<?php echo esc_attr( $group ); ?>">
							<?php foreach ( $items as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $value, $k ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</optgroup>
					<?php endforeach; ?>
				</select>
			</label>
			<label><span><?php esc_html_e( 'Título (opcional)', 'evo-connect' ); ?></span>
				<input type="text" name="<?php echo esc_attr( $n ); ?>[titulo]" value="<?php echo esc_attr( $row['titulo'] ); ?>" placeholder="<?php esc_attr_e( 'Usa o nome do conteúdo', 'evo-connect' ); ?>">
			</label>
			<label class="evo-home-limit"><span><?php esc_html_e( 'Até', 'evo-connect' ); ?></span>
				<input type="number" min="1" max="30" name="<?php echo esc_attr( $n ); ?>[limite]" value="<?php echo (int) $row['limite']; ?>"> <?php esc_html_e( 'aulas', 'evo-connect' ); ?>
			</label>
			<button type="button" class="button-link evo-home-remove"><?php esc_html_e( 'Remover', 'evo-connect' ); ?></button>
		</div>
		<?php
	}

	public static function save(): void {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'Sem permissão.', 'evo-connect' ) );
		}
		check_admin_referer( 'evo_home_rows' );
		if ( ! empty( $_POST['restaurar'] ) ) {
			delete_option( self::OPTION );
		} else {
			$rows = array();
			foreach ( (array) ( $_POST['rows'] ?? array() ) as $key => $r ) {
				if ( '__r__' === (string) $key || ! is_array( $r ) ) {
					continue;
				}
				$conteudo = sanitize_text_field( wp_unslash( (string) ( $r['conteudo'] ?? '' ) ) );
				[ $tipo, $termo ] = array_pad( explode( ':', $conteudo, 2 ), 2, '' );
				if ( ! isset( self::fixed_types()[ $tipo ] ) && ! isset( self::term_types()[ $tipo ] ) ) {
					continue;
				}
				$rows[] = array(
					'tipo'   => $tipo,
					'termo'  => sanitize_title( $termo ),
					'titulo' => sanitize_text_field( wp_unslash( (string) ( $r['titulo'] ?? '' ) ) ),
					'limite' => max( 1, min( 30, absint( $r['limite'] ?? 12 ) ) ),
				);
			}
			update_option( self::OPTION, $rows, false );
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . EVO_CPT_AULA . '&page=evo-connect-home&salvo=1' ) );
		exit;
	}
}
