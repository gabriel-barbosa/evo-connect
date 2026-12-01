<?php
/**
 * Destaques da home: lista ordenada de aulas exibidas no slider do topo.
 * Gerenciada em EVO Connect > Destaques ou pela caixa "Destaque" de cada aula.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Featured {

	const OPTION = 'evo_connect_destaques';
	const MAX    = 10;

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_evo_destaques', array( __CLASS__, 'save_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/** IDs na ordem definida. */
	public static function ids(): array {
		$ids = get_option( self::OPTION, array() );
		return is_array( $ids ) ? array_values( array_unique( array_map( 'intval', $ids ) ) ) : array();
	}

	public static function has( int $aula_id ): bool {
		return in_array( $aula_id, self::ids(), true );
	}

	public static function set_ids( array $ids ): void {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		update_option( self::OPTION, array_slice( $ids, 0, self::MAX ), false );
	}

	/** Liga/desliga uma aula (usado pela caixa "Destaque" da aula). */
	public static function toggle( int $aula_id, bool $on ): void {
		$ids = self::ids();
		if ( $on && ! in_array( $aula_id, $ids, true ) ) {
			$ids[] = $aula_id;
		} elseif ( ! $on ) {
			$ids = array_diff( $ids, array( $aula_id ) );
		}
		self::set_ids( $ids );
	}

	public static function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . EVO_CPT_AULA,
			__( 'Destaques da home', 'evo-connect' ),
			__( 'Destaques', 'evo-connect' ),
			'edit_others_posts',
			'evo-connect-destaques',
			array( __CLASS__, 'render' ),
			1
		);
	}

	public static function assets( string $hook ): void {
		if ( ! str_contains( $hook, 'evo-connect-destaques' ) ) {
			return;
		}
		wp_enqueue_script( 'jquery-ui-sortable' );
		wp_enqueue_style( 'evo-admin', EVO_CONNECT_URL . 'assets/css/admin.css', array(), EVO_CONNECT_VERSION );
	}

	public static function render(): void {
		$ids   = self::ids();
		$aulas = get_posts( array(
			'post_type'      => EVO_CPT_AULA,
			'post_status'    => 'publish',
			'posts_per_page' => 300,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );
		$by_id = array();
		foreach ( $aulas as $a ) {
			$by_id[ $a->ID ] = $a;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved = isset( $_GET['salvo'] );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Destaques da home', 'evo-connect' ); ?></h1>
			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Destaques salvos.', 'evo-connect' ); ?></p></div>
			<?php endif; ?>
			<p><?php echo esc_html( sprintf( __( 'Escolha até %d aulas para o slider do topo da página inicial e arraste para definir a ordem. Cada pessoa vê só os destaques do seu público.', 'evo-connect' ), self::MAX ) ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="evo-destaques-form">
				<input type="hidden" name="action" value="evo_destaques">
				<?php wp_nonce_field( 'evo_destaques' ); ?>

				<ol id="evo-destaques" class="evo-destaques">
					<?php foreach ( $ids as $id ) : ?>
						<?php if ( ! isset( $by_id[ $id ] ) ) { continue; } ?>
						<?php self::row( $by_id[ $id ] ); ?>
					<?php endforeach; ?>
				</ol>
				<p class="evo-destaques-empty" <?php echo $ids ? 'hidden' : ''; ?>><?php esc_html_e( 'Nenhum destaque escolhido. Sem destaques, a home mostra a aula mais recente.', 'evo-connect' ); ?></p>

				<p class="evo-destaques-add">
					<label for="evo-destaque-select" class="screen-reader-text"><?php esc_html_e( 'Aula', 'evo-connect' ); ?></label>
					<select id="evo-destaque-select">
						<option value=""><?php esc_html_e( 'Escolha uma aula…', 'evo-connect' ); ?></option>
						<?php foreach ( $aulas as $a ) : ?>
							<option value="<?php echo (int) $a->ID; ?>" data-title="<?php echo esc_attr( $a->post_title ); ?>" data-meta="<?php echo esc_attr( trim( evo_term_names( $a->ID, EVO_TAX_PRODUTO ) . ' · ' . get_the_date( 'd/m/Y', $a ), ' ·' ) ); ?>"><?php echo esc_html( $a->post_title ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="button" id="evo-destaque-add"><?php esc_html_e( 'Adicionar ao slider', 'evo-connect' ); ?></button>
				</p>

				<?php submit_button( __( 'Salvar destaques', 'evo-connect' ) ); ?>
			</form>
		</div>
		<script type="text/html" id="tmpl-evo-destaque"><?php self::row( null ); ?></script>
		<script>
		jQuery(function ($) {
			var $list = $('#evo-destaques'), max = <?php echo (int) self::MAX; ?>;
			function refresh() {
				$('.evo-destaques-empty').prop('hidden', $list.children().length > 0);
				$('#evo-destaque-add').prop('disabled', $list.children().length >= max);
			}
			$list.sortable({ handle: '.evo-col-handle', axis: 'y' });
			$('#evo-destaque-add').on('click', function () {
				var $opt = $('#evo-destaque-select option:selected'), id = $opt.val();
				if (!id || $list.find('input[value="' + id + '"]').length) return;
				var html = $('#tmpl-evo-destaque').html().replace(/__ID__/g, id);
				var $li = $(html);
				$li.find('.evo-destaque-title').text($opt.data('title'));
				$li.find('.evo-destaque-meta').text($opt.data('meta'));
				$list.append($li);
				refresh();
			});
			$list.on('click', '.evo-destaque-remove', function () { $(this).closest('li').remove(); refresh(); });
			refresh();
		});
		</script>
		<?php
	}

	private static function row( ?\WP_Post $aula ): void {
		$id    = $aula ? (string) $aula->ID : '__ID__';
		$title = $aula ? $aula->post_title : '';
		$meta  = $aula ? trim( evo_term_names( $aula->ID, EVO_TAX_PRODUTO ) . ' · ' . get_the_date( 'd/m/Y', $aula ), ' ·' ) : '';
		$pub   = $aula ? evo_term_names( $aula->ID, EVO_TAX_PUBLICO ) : '';
		?>
		<li>
			<span class="evo-col-handle" title="<?php esc_attr_e( 'Arrastar para reordenar', 'evo-connect' ); ?>">⋮⋮</span>
			<span class="evo-destaque-info"><strong class="evo-destaque-title"><?php echo esc_html( $title ); ?></strong><small class="evo-destaque-meta"><?php echo esc_html( $meta . ( $pub ? ' · Público: ' . $pub : '' ) ); ?></small></span>
			<input type="hidden" name="destaques[]" value="<?php echo esc_attr( $id ); ?>">
			<button type="button" class="button-link evo-destaque-remove"><?php esc_html_e( 'Remover', 'evo-connect' ); ?></button>
		</li>
		<?php
	}

	public static function save_page(): void {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'Sem permissão.', 'evo-connect' ) );
		}
		check_admin_referer( 'evo_destaques' );
		self::set_ids( (array) ( $_POST['destaques'] ?? array() ) );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . EVO_CPT_AULA . '&page=evo-connect-destaques&salvo=1' ) );
		exit;
	}
}
