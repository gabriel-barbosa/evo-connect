<?php
/**
 * Campos da aula: vídeo, tabela de aplicação, referências e materiais.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Aula_Meta {

	const NONCE = 'evo_aula_meta_nonce';

	/** Unidades disponíveis na tabela de aplicação. */
	public static function units(): array {
		return apply_filters( 'evo_connect_units', array( 'mL', 'fios', 'seringas', 'frascos', 'U' ) );
	}

	public static function init(): void {
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'classic_editor' ), 10, 2 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_boxes' ) );
		add_action( 'save_post_' . EVO_CPT_AULA, array( __CLASS__, 'save_aula' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
	}

	/** Editor clássico nas aulas: formulário mais direto para cadastro. */
	public static function classic_editor( bool $use, string $post_type ): bool {
		return EVO_CPT_AULA === $post_type ? false : $use;
	}

	public static function register_meta(): void {
		$fields = array(
			'_evo_panda_id'   => 'string',
			'_evo_panda_host' => 'string',
			'_evo_duration'   => 'integer',
			'_evo_featured'   => 'boolean',
			'_evo_thumb_url'  => 'string',
		);
		foreach ( $fields as $key => $type ) {
			register_post_meta( EVO_CPT_AULA, $key, array(
				'type'          => $type,
				'single'        => true,
				'show_in_rest'  => false,
				'auth_callback' => fn() => current_user_can( 'edit_posts' ),
			) );
		}
	}

	public static function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, array( EVO_CPT_AULA ), true ) || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'evo-admin', EVO_CONNECT_URL . 'assets/css/admin.css', array(), EVO_CONNECT_VERSION );
		wp_enqueue_script( 'evo-admin-aula', EVO_CONNECT_URL . 'assets/js/admin-aula.js', array( 'jquery', 'jquery-ui-sortable' ), EVO_CONNECT_VERSION, true );
	}

	public static function add_boxes(): void {
		add_meta_box( 'evo-video', 'Vídeo (Panda Video)', array( __CLASS__, 'box_video' ), EVO_CPT_AULA, 'normal', 'high' );
		add_meta_box( 'evo-tabela', 'Produtos e quantidades', array( __CLASS__, 'box_tabela' ), EVO_CPT_AULA, 'normal', 'high' );
		add_meta_box( 'evo-procedimento', 'Passo a passo (opcional)', array( __CLASS__, 'box_procedimento' ), EVO_CPT_AULA, 'normal', 'high' );
		add_meta_box( 'evo-refs', 'Referências e materiais', array( __CLASS__, 'box_refs' ), EVO_CPT_AULA, 'normal', 'default' );
		add_meta_box( 'evo-destaque', 'Destaque', array( __CLASS__, 'box_destaque' ), EVO_CPT_AULA, 'side', 'high' );
		add_meta_box( 'evo-chart', 'Chart do procedimento', array( __CLASS__, 'box_chart' ), EVO_CPT_AULA, 'side', 'default' );
	}

	/* ------------------------------------------------------------------ */
	/* Caixas                                                              */
	/* ------------------------------------------------------------------ */

	public static function box_video( \WP_Post $post ): void {
		wp_nonce_field( 'evo_save_aula', self::NONCE );
		$id       = (string) evo_aula_meta( $post->ID, 'panda_id' );
		$duration = (int) evo_aula_meta( $post->ID, 'duration', 0 );
		$embed    = Panda::embed_url( $post->ID );
		?>
		<p>
			<label for="evo-panda-input"><strong>Link de incorporação, código &lt;iframe&gt; ou ID do vídeo</strong></label><br>
			<input type="text" class="widefat" id="evo-panda-input" name="evo_panda_input" value="<?php echo esc_attr( $embed ?: $id ); ?>" placeholder="https://player-vz-....tv.pandavideo.com.br/embed/?v=...">
			<span class="description">No painel do Panda, abra o vídeo, copie o código de incorporação e cole aqui. O plugin identifica o vídeo sozinho.</span>
		</p>
		<?php if ( $id ) : ?>
			<p class="evo-video-ok">ID do vídeo: <code><?php echo esc_html( $id ); ?></code><?php echo $embed ? '' : ' · <strong>Configure o domínio do player em EVO Connect &gt; Configurações.</strong>'; ?></p>
		<?php endif; ?>
		<?php
		$status = (string) get_post_meta( $post->ID, '_evo_panda_status', true );
		if ( $status && 'ok' !== $status ) :
			?>
			<p class="notice notice-warning inline evo-panda-status"><strong>Não foi possível buscar os dados no Panda.</strong> <?php echo esc_html( $status ); ?></p>
		<?php elseif ( 'ok' === $status ) : ?>
			<p class="evo-panda-ok">Duração e thumbnail buscadas no Panda.</p>
		<?php endif; ?>
		<p>
			<label for="evo-duration"><strong>Duração</strong> (mm:ss ou h:mm:ss)</label><br>
			<input type="text" id="evo-duration" name="evo_duration" value="<?php echo $duration ? esc_attr( evo_format_clock( $duration ) ) : ''; ?>" placeholder="Preenchida automaticamente" style="width:140px">
			<span class="description">Preenchida pela API do Panda ao salvar. Se ficar vazia, salve de novo ou digite manualmente.</span>
		</p>
		<?php
	}

	public static function box_destaque( \WP_Post $post ): void {
		?>
		<label><input type="checkbox" name="evo_featured" value="1" <?php checked( Featured::has( $post->ID ) ); ?>> Mostrar no slider da home</label>
		<p class="description">Ordem e lista completa em <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . EVO_CPT_AULA . '&page=evo-connect-destaques' ) ); ?>">EVO Connect &gt; Destaques</a>.</p>
		<?php
	}

	/** Sugestões (não obrigatórias) para o campo de plano. */
	public static function plano_sugestoes(): array {
		return apply_filters( 'evo_connect_plano_sugestoes', array( 'Intradérmico', 'Subdérmico', 'Subcutâneo', 'Subcutâneo profundo', 'Supraperiosteal', 'Submucoso', 'Intramuscular', 'Retroinjeção em leque' ) );
	}

	/** Colunas opcionais da tabela desta aula. */
	public static function tabela_cols( int $post_id ): array {
		$cols = get_post_meta( $post_id, '_evo_tabela_cols', true );
		return wp_parse_args( is_array( $cols ) ? $cols : array(), array( 'plano' => 1, 'diluicao' => 0 ) );
	}

	public static function box_tabela( \WP_Post $post ): void {
		$rows     = self::get_tabela( $post->ID );
		$cols     = self::tabela_cols( $post->ID );
		$produtos = self::term_options( EVO_TAX_PRODUTO );
		$regioes  = get_terms( array( 'taxonomy' => EVO_TAX_REGIAO, 'hide_empty' => false, 'fields' => 'names' ) );
		?>
		<p class="description">Região e plano são texto livre: escreva do jeito que faz sentido para esta aula (ex.: "Sulco lacrimal", "Retroinjeção em leque"). Para os filtros do catálogo, marque as regiões na caixa <strong>Regiões do corpo</strong> ao lado. O total é calculado automaticamente.</p>
		<?php if ( ! $produtos ) : ?>
			<p class="notice notice-warning inline" style="padding:8px">Cadastre primeiro os Produtos (menu EVO Connect &gt; Produtos).</p>
		<?php endif; ?>
		<p class="evo-tabela-cols">
			<label><input type="checkbox" name="evo_tabela_cols[plano]" value="1" data-evo-col="plano" <?php checked( (bool) $cols['plano'] ); ?>> Usar coluna <strong>Plano de aplicação</strong></label>
			<label><input type="checkbox" name="evo_tabela_cols[diluicao]" value="1" data-evo-col="diluicao" <?php checked( (bool) $cols['diluicao'] ); ?>> Usar coluna <strong>Diluição</strong></label>
			<span class="description">A diluição é ligada automaticamente quando um produto EvoSculpt é escolhido.</span>
		</p>
		<div class="evo-tabela-wrap"><table class="widefat evo-tabela-admin<?php echo $cols['plano'] ? '' : ' no-plano'; ?><?php echo $cols['diluicao'] ? '' : ' no-diluicao'; ?>" id="evo-tabela-grid">
			<thead><tr>
				<th class="evo-col-handle"></th><th>Região</th><th class="evo-c-plano">Plano</th><th>Produto</th><th class="evo-c-diluicao">Diluição</th><th>Esquerdo <span class="evo-th-note">(ou quantidade)</span></th><th>Direito</th><th>Unidade</th><th>Total</th><th></th>
			</tr></thead>
			<tbody id="evo-tabela-rows">
				<?php
				foreach ( $rows as $i => $row ) {
					self::tabela_row( (string) $i, $row, $produtos );
				}
				?>
			</tbody>
		</table></div>
		<datalist id="evo-dl-regiao"><?php foreach ( (array) $regioes as $r ) : ?><option value="<?php echo esc_attr( $r ); ?>"></option><?php endforeach; ?></datalist>
		<datalist id="evo-dl-plano"><?php foreach ( self::plano_sugestoes() as $pl ) : ?><option value="<?php echo esc_attr( $pl ); ?>"></option><?php endforeach; ?></datalist>
		<script type="text/html" id="tmpl-evo-tabela-row"><?php self::tabela_row( '__i__', array(), $produtos ); ?></script>
		<p><button type="button" class="button" id="evo-tabela-add">Adicionar linha</button></p>
		<?php
	}

	private static function tabela_row( string $i, array $row, array $produtos ): void {
		$row = wp_parse_args( $row, array( 'regiao' => '', 'plano' => '', 'produto' => 0, 'diluicao' => '', 'esq' => '', 'dir' => '', 'unidade' => 'mL', 'unica' => 0 ) );
		$n   = 'evo_tabela[' . $i . ']';
		printf( '<tr class="evo-tabela-row%s">', $row['unica'] ? ' is-unica' : '' );
		echo '<td class="evo-col-handle" title="Arrastar para reordenar">⋮⋮</td>';
		printf( '<td><input type="text" class="evo-txt" list="evo-dl-regiao" name="%s[regiao]" value="%s" placeholder="Ex.: Sulco lacrimal"></td>', esc_attr( $n ), esc_attr( (string) $row['regiao'] ) );
		printf( '<td class="evo-c-plano"><input type="text" class="evo-txt" list="evo-dl-plano" name="%s[plano]" value="%s" placeholder="Ex.: Intradérmico"></td>', esc_attr( $n ), esc_attr( (string) $row['plano'] ) );
		printf( '<td><select name="%s[produto]" data-evo-produto><option value="">Selecione</option>', esc_attr( $n ) );
		foreach ( $produtos as $id => $label ) {
			printf( '<option value="%d" %s>%s</option>', (int) $id, selected( (int) $row['produto'], (int) $id, false ), esc_html( $label ) );
		}
		echo '</select></td>';
		printf( '<td class="evo-c-diluicao"><input type="text" class="evo-txt evo-txt--sm" name="%s[diluicao]" value="%s" placeholder="Ex.: 1:1"></td>', esc_attr( $n ), esc_attr( (string) $row['diluicao'] ) );
		$fmt = fn( $v ) => '' === $v ? '' : esc_attr( evo_format_number( (float) $v ) );
		printf(
			'<td class="evo-c-esq"><input type="text" inputmode="decimal" class="evo-num" name="%1$s[esq]" value="%2$s" data-evo-qtd><label class="evo-unica" title="Para regiões sem lado direito e esquerdo (ex.: prócero, mento)"><input type="checkbox" name="%1$s[unica]" value="1" data-evo-unica %3$s> Sem lado</label></td>',
			esc_attr( $n ),
			$fmt( $row['esq'] ),
			checked( (bool) $row['unica'], true, false )
		);
		printf( '<td class="evo-c-dir"><input type="text" inputmode="decimal" class="evo-num" name="%s[dir]" value="%s"><span class="evo-unica-note">área única</span></td>', esc_attr( $n ), $fmt( $row['dir'] ) );
		printf( '<td><select name="%s[unidade]">', esc_attr( $n ) );
		foreach ( self::units() as $u ) {
			printf( '<option %s>%s</option>', selected( $row['unidade'], $u, false ), esc_html( $u ) );
		}
		echo '</select></td>';
		echo '<td class="evo-total">–</td>';
		echo '<td><button type="button" class="button-link evo-tabela-remove" aria-label="Remover linha">Remover</button></td>';
		echo '</tr>';
	}

	public static function box_chart( \WP_Post $post ): void {
		$id  = (int) get_post_meta( $post->ID, '_evo_chart', true );
		$src = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		?>
		<div class="evo-chart-box" data-evo-chart>
			<img src="<?php echo esc_url( (string) $src ); ?>" alt="" <?php echo $src ? '' : 'hidden'; ?>>
			<input type="hidden" name="evo_chart" value="<?php echo $id ? (int) $id : ''; ?>">
			<p>
				<button type="button" class="button" data-evo-chart-pick><?php echo $src ? 'Trocar imagem' : 'Escolher imagem'; ?></button>
				<button type="button" class="button-link evo-chart-remove" data-evo-chart-remove <?php echo $src ? '' : 'hidden'; ?>>Remover</button>
			</p>
			<p class="description">Imagem com a marcação do procedimento (vetores, pontos, áreas). Aparece na aula ao lado da tabela, com zoom ao clicar. Opcional.</p>
		</div>
		<?php
	}

	public static function box_procedimento( \WP_Post $post ): void {
		$etapas = self::get_etapas( $post->ID );
		$cont   = (bool) get_post_meta( $post->ID, '_evo_etapas_continua', true ) || ! metadata_exists( 'post', $post->ID, '_evo_etapas_continua' );
		?>
		<p class="description">Organize o passo a passo em etapas com o nome que fizer sentido (ex.: "Preparação do paciente", "Técnica", "Pós-procedimento"), ou use uma etapa só, sem título. Escreva <strong>um passo por linha</strong>. Se o passo começar com um rótulo seguido de dois-pontos (ex.: "Registro fotográfico: capture..."), o rótulo aparece em negrito. Sem etapas, a seção não aparece na aula.</p>
		<div id="evo-etapas" class="evo-etapas">
			<?php
			foreach ( $etapas as $i => $etapa ) {
				self::etapa_row( (string) $i, $etapa );
			}
			?>
		</div>
		<script type="text/html" id="tmpl-evo-etapa"><?php self::etapa_row( '__e__', array() ); ?></script>
		<p class="evo-etapas-foot">
			<button type="button" class="button" id="evo-etapa-add">Adicionar etapa</button>
			<label><input type="checkbox" name="evo_etapas_continua" value="1" <?php checked( $cont ); ?>> Numeração contínua entre as etapas (1 a 13, em vez de recomeçar em cada etapa)</label>
		</p>
		<?php
	}

	private static function etapa_row( string $i, array $etapa ): void {
		$etapa = wp_parse_args( $etapa, array( 'titulo' => '', 'passos' => array() ) );
		$n     = 'evo_etapas[' . $i . ']';
		?>
		<div class="evo-etapa">
			<div class="evo-etapa-head">
				<span class="evo-col-handle" title="Arrastar para reordenar">⋮⋮</span>
				<input type="text" class="evo-txt" name="<?php echo esc_attr( $n ); ?>[titulo]" value="<?php echo esc_attr( $etapa['titulo'] ); ?>" placeholder="Título da etapa (opcional), ex.: Preparação do paciente">
				<button type="button" class="button-link evo-etapa-remove">Remover etapa</button>
			</div>
			<textarea class="widefat" rows="5" name="<?php echo esc_attr( $n ); ?>[passos]" placeholder="Um passo por linha&#10;Fotografia padronizada.&#10;Aplicação de anestesia tópica (lidocaína 4%) – 20/30 minutos."><?php echo esc_textarea( implode( "\n", (array) $etapa['passos'] ) ); ?></textarea>
		</div>
		<?php
	}

	/**
	 * Etapas do procedimento: [ [titulo, passos[]], ... ].
	 * Aulas da v0.4 (texto formatado) são convertidas na leitura.
	 */
	public static function get_etapas( int $post_id ): array {
		$etapas = get_post_meta( $post_id, '_evo_etapas', true );
		if ( is_array( $etapas ) ) {
			return $etapas;
		}
		$legacy = (string) get_post_meta( $post_id, '_evo_procedimento', true );
		return $legacy ? self::parse_legacy_procedimento( $legacy ) : array();
	}

	/** Remove "6. " / "6) " do começo de um passo. */
	private static function clean_step( string $t ): string {
		$t = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $t, ENT_QUOTES, 'UTF-8' ) ) );
		return trim( preg_replace( '/^\d{1,3}\s*[\.\)\-–]\s*/u', '', $t ) );
	}

	/** Converte o texto formatado antigo em etapas (títulos em negrito/subtítulo + listas ou linhas). */
	public static function parse_legacy_procedimento( string $html ): array {
		$etapas  = array();
		$current = array( 'titulo' => '', 'passos' => array() );
		$flush   = function () use ( &$etapas, &$current ) {
			if ( $current['passos'] || $current['titulo'] ) {
				$etapas[] = $current;
			}
			$current = array( 'titulo' => '', 'passos' => array() );
		};
		$doc = new \DOMDocument();
		libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?><div id="r">' . wpautop( $html ) . '</div>' );
		libxml_clear_errors();
		$root = $doc->getElementById( 'r' );
		if ( ! $root ) {
			return array();
		}
		foreach ( $root->childNodes as $node ) {
			if ( ! $node instanceof \DOMElement ) {
				continue;
			}
			$tag  = strtolower( $node->tagName );
			$text = trim( $node->textContent );
			if ( '' === $text ) {
				continue;
			}
			$strong   = $node->getElementsByTagName( 'strong' )->item( 0 ) ?: $node->getElementsByTagName( 'b' )->item( 0 );
			$is_title = in_array( $tag, array( 'h2', 'h3', 'h4', 'h5' ), true )
				|| ( 'p' === $tag && $strong && trim( $strong->textContent ) === $text );
			if ( $is_title ) {
				$flush();
				$current['titulo'] = rtrim( $text, " :\u{00A0}" );
				continue;
			}
			if ( in_array( $tag, array( 'ol', 'ul' ), true ) ) {
				foreach ( $node->getElementsByTagName( 'li' ) as $li ) {
					$step = self::clean_step( $li->textContent );
					if ( '' !== $step ) {
						$current['passos'][] = $step;
					}
				}
				continue;
			}
			// Parágrafo: cada linha (separada por <br>) vira um passo; um título em negrito no começo vira etapa.
			$inner = '';
			foreach ( $node->childNodes as $c ) {
				$inner .= $doc->saveHTML( $c );
			}
			$lines = preg_split( '#<br\s*/?>|\n#i', $inner );
			foreach ( $lines as $k => $line ) {
				$plain = self::clean_step( wp_strip_all_tags( $line ) );
				if ( '' === $plain ) {
					continue;
				}
				if ( 0 === $k && preg_match( '#^\s*<(strong|b)>(.*?)</\1>\s*$#is', trim( $line ) ) ) {
					$flush();
					$current['titulo'] = rtrim( $plain, " :" );
					continue;
				}
				$current['passos'][] = $plain;
			}
		}
		$flush();
		return $etapas;
	}

	public static function box_refs( \WP_Post $post ): void {
		$refs      = (string) get_post_meta( $post->ID, '_evo_referencias', true );
		$materiais = array_filter( array_map( 'intval', (array) get_post_meta( $post->ID, '_evo_materiais', true ) ) );
		?>
		<p>
			<label for="evo-refs"><strong>Referências bibliográficas</strong> (uma por linha)</label>
			<textarea class="widefat" rows="6" id="evo-refs" name="evo_referencias" placeholder="Autor A, Autor B. Título do artigo. Periódico. 2024;12(3):45-52. doi:10.xxxx/xxxxx"><?php echo esc_textarea( $refs ); ?></textarea>
			<span class="description">DOIs e links viram links clicáveis automaticamente.</span>
		</p>
		<p><strong>Materiais para download</strong> (PDF de slides, fichas técnicas…)</p>
		<ul id="evo-materiais" class="evo-materiais">
			<?php foreach ( $materiais as $att_id ) : ?>
				<li data-id="<?php echo (int) $att_id; ?>"><?php echo esc_html( get_the_title( $att_id ) ?: basename( (string) get_attached_file( $att_id ) ) ); ?> <button type="button" class="button-link evo-material-remove">Remover</button><input type="hidden" name="evo_materiais[]" value="<?php echo (int) $att_id; ?>"></li>
			<?php endforeach; ?>
		</ul>
		<p><button type="button" class="button" id="evo-materiais-add">Adicionar material</button></p>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Salvamento                                                          */
	/* ------------------------------------------------------------------ */

	private static function can_save( int $post_id, string $action ): bool {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return false;
		}
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( $_POST[ self::NONCE ] ), $action ) ) {
			return false;
		}
		return current_user_can( 'edit_post', $post_id );
	}

	public static function save_aula( int $post_id, \WP_Post $post ): void {
		if ( ! self::can_save( $post_id, 'evo_save_aula' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verificado em can_save().

		// Vídeo.
		$old_id = (string) evo_aula_meta( $post_id, 'panda_id' );
		$parsed = Panda::parse_input( (string) ( $_POST['evo_panda_input'] ?? '' ) );
		update_post_meta( $post_id, '_evo_panda_id', $parsed['id'] );
		if ( $parsed['host'] ) {
			update_post_meta( $post_id, '_evo_panda_host', $parsed['host'] );
		}
		$video_changed = $parsed['id'] !== $old_id;
		if ( $video_changed ) {
			delete_post_meta( $post_id, '_evo_thumb_url' );
		}

		// Duração digitada.
		$duration = self::parse_clock( (string) ( $_POST['evo_duration'] ?? '' ) );
		if ( $duration > 0 ) {
			update_post_meta( $post_id, '_evo_duration', $duration );
		} elseif ( $video_changed ) {
			delete_post_meta( $post_id, '_evo_duration' );
		}

		Featured::toggle( $post_id, ! empty( $_POST['evo_featured'] ) && 'publish' === $post->post_status );

		// Chart do procedimento (opcional).
		$chart = absint( $_POST['evo_chart'] ?? 0 );
		$chart && wp_attachment_is_image( $chart ) ? update_post_meta( $post_id, '_evo_chart', $chart ) : delete_post_meta( $post_id, '_evo_chart' );

		// Procedimento técnico (opcional): etapas com passos, um por linha.
		$etapas = array();
		foreach ( (array) ( $_POST['evo_etapas'] ?? array() ) as $key => $etapa ) {
			if ( '__e__' === (string) $key || ! is_array( $etapa ) ) {
				continue;
			}
			$titulo = sanitize_text_field( wp_unslash( (string) ( $etapa['titulo'] ?? '' ) ) );
			$passos = array_values( array_filter( array_map(
				fn( $l ) => self::clean_step( sanitize_text_field( $l ) ),
				preg_split( '/\R/u', wp_unslash( (string) ( $etapa['passos'] ?? '' ) ) )
			), 'strlen' ) );
			if ( $titulo || $passos ) {
				$etapas[] = array( 'titulo' => $titulo, 'passos' => $passos );
			}
		}
		update_post_meta( $post_id, '_evo_etapas', $etapas );
		update_post_meta( $post_id, '_evo_etapas_continua', empty( $_POST['evo_etapas_continua'] ) ? 0 : 1 );
		delete_post_meta( $post_id, '_evo_procedimento' );

		// Referências e materiais.
		update_post_meta( $post_id, '_evo_referencias', sanitize_textarea_field( wp_unslash( (string) ( $_POST['evo_referencias'] ?? '' ) ) ) );
		$materiais = array_values( array_filter( array_map( 'absint', (array) ( $_POST['evo_materiais'] ?? array() ) ) ) );
		update_post_meta( $post_id, '_evo_materiais', $materiais );

		// Tabela de aplicação.
		$rows = array();
		foreach ( (array) ( $_POST['evo_tabela'] ?? array() ) as $key => $row ) {
			if ( '__i__' === (string) $key || ! is_array( $row ) ) {
				continue;
			}
			$clean = array(
				'regiao'   => sanitize_text_field( wp_unslash( (string) ( $row['regiao'] ?? '' ) ) ),
				'plano'    => sanitize_text_field( wp_unslash( (string) ( $row['plano'] ?? '' ) ) ),
				'produto'  => absint( $row['produto'] ?? 0 ),
				'diluicao' => sanitize_text_field( wp_unslash( (string) ( $row['diluicao'] ?? '' ) ) ),
				'unica'    => empty( $row['unica'] ) ? 0 : 1,
				'esq'      => self::parse_number( (string) ( $row['esq'] ?? '' ) ),
				// Área única (sem lado): a quantidade fica toda em "esq".
				'dir'      => empty( $row['unica'] ) ? self::parse_number( (string) ( $row['dir'] ?? '' ) ) : 0.0,
				'unidade'  => in_array( $row['unidade'] ?? '', self::units(), true ) ? $row['unidade'] : 'mL',
			);
			if ( '' === $clean['regiao'] && ! $clean['produto'] ) {
				continue; // Linha vazia.
			}
			$rows[] = $clean;
		}
		update_post_meta( $post_id, '_evo_tabela', $rows );
		$cols_in = (array) ( $_POST['evo_tabela_cols'] ?? array() );
		update_post_meta( $post_id, '_evo_tabela_cols', array(
			'plano'    => empty( $cols_in['plano'] ) ? 0 : 1,
			'diluicao' => empty( $cols_in['diluicao'] ) ? 0 : 1,
		) );

		// Produtos da tabela também passam a valer nos filtros.
		$produtos = array_filter( wp_list_pluck( $rows, 'produto' ) );
		if ( $produtos ) {
			wp_set_object_terms( $post_id, array_map( 'intval', $produtos ), EVO_TAX_PRODUTO, true );
		}

		// Texto da tabela entra na busca (regiões e planos escritos livremente).
		update_post_meta( $post_id, '_evo_busca', implode( ' ', array_filter( array_merge( wp_list_pluck( $rows, 'regiao' ), wp_list_pluck( $rows, 'plano' ) ) ) ) );
		// phpcs:enable

		/**
		 * Disparado após salvar os campos da aula.
		 *
		 * @param int  $post_id
		 * @param bool $video_changed
		 */
		do_action( 'evo_connect_aula_saved', $post_id, $video_changed );
	}

	/* ------------------------------------------------------------------ */
	/* Leitura                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Linhas da tabela de aplicação.
	 *
	 * @return array<int,array{regiao:string,plano:string,produto:int,diluicao:string,esq:float,dir:float,unidade:string,unica?:int}>
	 */
	public static function get_tabela( int $post_id ): array {
		$rows = get_post_meta( $post_id, '_evo_tabela', true );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Referências: lista de strings.
	 */
	public static function get_referencias( int $post_id ): array {
		$raw = (string) get_post_meta( $post_id, '_evo_referencias', true );
		return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', $raw ) ) ) );
	}

	/** Opções de termos para os selects (hierarquia indicada com travessão curto). */
	private static function term_options( string $taxonomy ): array {
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'orderby' => 'name' ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$by_parent = array();
		foreach ( $terms as $t ) {
			$by_parent[ $t->parent ][] = $t;
		}
		$out  = array();
		$walk = function ( int $parent, int $depth ) use ( &$walk, &$out, $by_parent ) {
			foreach ( $by_parent[ $parent ] ?? array() as $t ) {
				$out[ $t->term_id ] = str_repeat( '– ', $depth ) . $t->name;
				$walk( $t->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );
		return $out;
	}

	/** "1,5" ou "1.5" -> 1.5 */
	public static function parse_number( string $raw ): float {
		$raw = trim( str_replace( ' ', '', $raw ) );
		if ( '' === $raw ) {
			return 0.0;
		}
		if ( str_contains( $raw, ',' ) ) {
			$raw = str_replace( array( '.', ',' ), array( '', '.' ), $raw );
		}
		return max( 0.0, round( (float) $raw, 2 ) );
	}

	/** "48:30" ou "1:02:00" ou "48" (minutos) -> segundos */
	public static function parse_clock( string $raw ): int {
		$raw = trim( $raw );
		if ( '' === $raw ) {
			return 0;
		}
		$parts = array_map( 'intval', explode( ':', $raw ) );
		switch ( count( $parts ) ) {
			case 1:
				return $parts[0] * 60;
			case 2:
				return $parts[0] * 60 + $parts[1];
			default:
				return $parts[0] * 3600 + $parts[1] * 60 + $parts[2];
		}
	}
}
