<?php
/**
 * Campos da aula (vídeo, palestrantes, tabela de aplicação, referências,
 * materiais) e dos palestrantes.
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
		add_action( 'save_post_' . EVO_CPT_PALESTRANTE, array( __CLASS__, 'save_palestrante' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
	}

	/** Editor clássico nas aulas: formulário mais direto para cadastro. */
	public static function classic_editor( bool $use, string $post_type ): bool {
		return in_array( $post_type, array( EVO_CPT_AULA, EVO_CPT_PALESTRANTE ), true ) ? false : $use;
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
		add_meta_box( 'evo-refs', 'Referências e materiais', array( __CLASS__, 'box_refs' ), EVO_CPT_AULA, 'normal', 'default' );
		add_meta_box( 'evo-palestrantes', 'Palestrantes', array( __CLASS__, 'box_palestrantes' ), EVO_CPT_AULA, 'side', 'default' );
		add_meta_box( 'evo-destaque', 'Destaque', array( __CLASS__, 'box_destaque' ), EVO_CPT_AULA, 'side', 'high' );
		add_meta_box( 'evo-palestrante-dados', 'Dados do palestrante', array( __CLASS__, 'box_palestrante' ), EVO_CPT_PALESTRANTE, 'normal', 'high' );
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

	public static function box_palestrantes( \WP_Post $post ): void {
		$selected = array_map( 'intval', (array) get_post_meta( $post->ID, '_evo_palestrantes', true ) );
		$people   = get_posts( array( 'post_type' => EVO_CPT_PALESTRANTE, 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => 'publish' ) );
		if ( ! $people ) {
			printf( '<p>Nenhum palestrante cadastrado. <a href="%s">Adicionar palestrante</a></p>', esc_url( admin_url( 'post-new.php?post_type=' . EVO_CPT_PALESTRANTE ) ) );
			return;
		}
		echo '<div class="evo-checklist">';
		foreach ( $people as $p ) {
			printf(
				'<label><input type="checkbox" name="evo_palestrantes[]" value="%d" %s> %s</label>',
				(int) $p->ID,
				checked( in_array( $p->ID, $selected, true ), true, false ),
				esc_html( $p->post_title )
			);
		}
		echo '</div>';
	}

	public static function box_tabela( \WP_Post $post ): void {
		$rows = self::get_tabela( $post->ID );
		$opts = array(
			'regiao'  => self::term_options( EVO_TAX_REGIAO ),
			'plano'   => self::term_options( EVO_TAX_PLANO ),
			'produto' => self::term_options( EVO_TAX_PRODUTO ),
		);
		$missing = array_keys( array_filter( $opts, fn( $o ) => empty( $o ) ) );
		?>
		<p class="description">Cada linha vira uma linha da tabela na página da aula. O total é calculado automaticamente. Os produtos e regiões usados aqui também passam a valer nos filtros do catálogo.</p>
		<?php if ( $missing ) : ?>
			<p class="notice notice-warning inline" style="padding:8px">Cadastre primeiro: <?php echo esc_html( implode( ', ', array_map( fn( $k ) => array( 'regiao' => 'Regiões do corpo', 'plano' => 'Planos de aplicação', 'produto' => 'Produtos' )[ $k ], $missing ) ) ); ?> (menu EVO Connect).</p>
		<?php endif; ?>
		<div class="evo-tabela-wrap"><table class="widefat evo-tabela-admin">
			<thead><tr>
				<th class="evo-col-handle"></th><th>Região</th><th>Plano</th><th>Produto</th><th>Esquerdo</th><th>Direito</th><th>Unidade</th><th>Total</th><th></th>
			</tr></thead>
			<tbody id="evo-tabela-rows">
				<?php
				foreach ( $rows as $i => $row ) {
					self::tabela_row( (string) $i, $row, $opts );
				}
				?>
			</tbody>
		</table></div>
		<script type="text/html" id="tmpl-evo-tabela-row"><?php self::tabela_row( '__i__', array(), $opts ); ?></script>
		<p><button type="button" class="button" id="evo-tabela-add">Adicionar linha</button></p>
		<?php
	}

	private static function tabela_row( string $i, array $row, array $opts ): void {
		$row = wp_parse_args( $row, array( 'regiao' => 0, 'plano' => 0, 'produto' => 0, 'esq' => '', 'dir' => '', 'unidade' => 'mL' ) );
		$n   = 'evo_tabela[' . $i . ']';
		echo '<tr class="evo-tabela-row">';
		echo '<td class="evo-col-handle" title="Arrastar para reordenar">⋮⋮</td>';
		foreach ( array( 'regiao', 'plano', 'produto' ) as $field ) {
			printf( '<td><select name="%s[%s]"><option value="">Selecione</option>', esc_attr( $n ), esc_attr( $field ) );
			foreach ( $opts[ $field ] as $id => $label ) {
				printf( '<option value="%d" %s>%s</option>', (int) $id, selected( (int) $row[ $field ], (int) $id, false ), esc_html( $label ) );
			}
			echo '</select></td>';
		}
		foreach ( array( 'esq', 'dir' ) as $field ) {
			printf(
				'<td><input type="text" inputmode="decimal" class="evo-num" name="%s[%s]" value="%s"></td>',
				esc_attr( $n ),
				esc_attr( $field ),
				'' === $row[ $field ] ? '' : esc_attr( evo_format_number( (float) $row[ $field ] ) )
			);
		}
		printf( '<td><select name="%s[unidade]">', esc_attr( $n ) );
		foreach ( self::units() as $u ) {
			printf( '<option %s>%s</option>', selected( $row['unidade'], $u, false ), esc_html( $u ) );
		}
		echo '</select></td>';
		echo '<td class="evo-total">–</td>';
		echo '<td><button type="button" class="button-link evo-tabela-remove" aria-label="Remover linha">Remover</button></td>';
		echo '</tr>';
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

	public static function box_palestrante( \WP_Post $post ): void {
		wp_nonce_field( 'evo_save_palestrante', self::NONCE );
		$fields = array(
			'registro'      => array( 'Registro profissional', 'CRM 000000/SP' ),
			'especialidade' => array( 'Especialidade', 'Dermatologia' ),
			'instituicao'   => array( 'Instituição', '' ),
		);
		echo '<p class="description">Use o campo de texto principal para a mini-bio e a imagem destacada para a foto.</p>';
		foreach ( $fields as $key => [ $label, $ph ] ) {
			printf(
				'<p><label for="evo-p-%1$s"><strong>%2$s</strong></label><br><input type="text" class="widefat" id="evo-p-%1$s" name="evo_p[%1$s]" value="%3$s" placeholder="%4$s"></p>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( (string) get_post_meta( $post->ID, '_evo_' . $key, true ) ),
				esc_attr( $ph )
			);
		}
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

		// Palestrantes.
		$palestrantes = array_values( array_filter( array_map( 'absint', (array) ( $_POST['evo_palestrantes'] ?? array() ) ) ) );
		update_post_meta( $post_id, '_evo_palestrantes', $palestrantes );
		// Cópia em linhas separadas para a busca por palestrante.
		delete_post_meta( $post_id, '_evo_palestrante' );
		foreach ( $palestrantes as $pid ) {
			add_post_meta( $post_id, '_evo_palestrante', $pid );
		}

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
				'regiao'  => absint( $row['regiao'] ?? 0 ),
				'plano'   => absint( $row['plano'] ?? 0 ),
				'produto' => absint( $row['produto'] ?? 0 ),
				'esq'     => self::parse_number( (string) ( $row['esq'] ?? '' ) ),
				'dir'     => self::parse_number( (string) ( $row['dir'] ?? '' ) ),
				'unidade' => in_array( $row['unidade'] ?? '', self::units(), true ) ? $row['unidade'] : 'mL',
			);
			if ( ! $clean['regiao'] && ! $clean['produto'] ) {
				continue; // Linha vazia.
			}
			$rows[] = $clean;
		}
		update_post_meta( $post_id, '_evo_tabela', $rows );

		// Produtos e regiões da tabela também passam a valer nos filtros.
		$produtos = array_filter( wp_list_pluck( $rows, 'produto' ) );
		$regioes  = array_filter( wp_list_pluck( $rows, 'regiao' ) );
		if ( $produtos ) {
			wp_set_object_terms( $post_id, array_map( 'intval', $produtos ), EVO_TAX_PRODUTO, true );
		}
		if ( $regioes ) {
			wp_set_object_terms( $post_id, array_map( 'intval', $regioes ), EVO_TAX_REGIAO, true );
		}
		// phpcs:enable

		/**
		 * Disparado após salvar os campos da aula.
		 *
		 * @param int  $post_id
		 * @param bool $video_changed
		 */
		do_action( 'evo_connect_aula_saved', $post_id, $video_changed );
	}

	public static function save_palestrante( int $post_id ): void {
		if ( ! self::can_save( $post_id, 'evo_save_palestrante' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$data = (array) ( $_POST['evo_p'] ?? array() );
		foreach ( array( 'registro', 'especialidade', 'instituicao' ) as $key ) {
			update_post_meta( $post_id, '_evo_' . $key, sanitize_text_field( wp_unslash( (string) ( $data[ $key ] ?? '' ) ) ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Leitura                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Linhas da tabela de aplicação.
	 *
	 * @return array<int,array{regiao:int,plano:int,produto:int,esq:float,dir:float,unidade:string}>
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
