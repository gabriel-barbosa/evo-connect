<?php
/**
 * Página de configurações: EVO Connect > Configurações.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Settings {

	const OPTION = 'evo_connect_settings';

	public static function defaults(): array {
		return array(
			'panda_api_key'      => '',
			'panda_player_host'  => '',
			'require_login'      => 1,
			'login_page'         => 0,
			'catalog_page'       => 0,
			'complete_percent'   => 90,
			'popular_days'       => 30,
		);
	}

	public static function get( string $key ) {
		$opts = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );

		// Chaves sensíveis podem (e devem) ficar no wp-config.php.
		if ( 'panda_api_key' === $key && defined( 'EVO_PANDA_API_KEY' ) && EVO_PANDA_API_KEY ) {
			return EVO_PANDA_API_KEY;
		}
		return $opts[ $key ] ?? null;
	}

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . EVO_CPT_AULA,
			__( 'Configurações do EVO Connect', 'evo-connect' ),
			__( 'Configurações', 'evo-connect' ),
			'manage_options',
			'evo-connect-settings',
			array( __CLASS__, 'render' )
		);
	}

	public static function register(): void {
		register_setting( 'evo_connect', self::OPTION, array(
			'type'              => 'array',
			'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			'default'           => self::defaults(),
		) );
	}

	public static function sanitize( $input ): array {
		$input = (array) $input;
		$old   = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );

		$host = trim( (string) ( $input['panda_player_host'] ?? '' ) );
		$host = preg_replace( '#^https?://#', '', $host );
		$host = preg_replace( '#/.*$#', '', $host );

		$key = trim( (string) ( $input['panda_api_key'] ?? '' ) );

		return array(
			// Campo vazio mantém a chave já salva (ela não é exibida de volta).
			'panda_api_key'     => '' === $key ? $old['panda_api_key'] : sanitize_text_field( $key ),
			'panda_player_host' => sanitize_text_field( $host ),
			'require_login'     => empty( $input['require_login'] ) ? 0 : 1,
			'login_page'        => absint( $input['login_page'] ?? 0 ),
			'catalog_page'      => absint( $input['catalog_page'] ?? 0 ),
			'complete_percent'  => min( 100, max( 50, absint( $input['complete_percent'] ?? 90 ) ) ),
			'popular_days'      => min( 365, max( 7, absint( $input['popular_days'] ?? 30 ) ) ),
		);
	}

	public static function render(): void {
		$o            = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		$key_constant = defined( 'EVO_PANDA_API_KEY' ) && EVO_PANDA_API_KEY;
		$name         = self::OPTION;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Configurações do EVO Connect', 'evo-connect' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'evo_connect' ); ?>

				<h2>Panda Video</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="evo-panda-key">Chave da API</label></th>
						<td>
							<?php if ( $key_constant ) : ?>
								<p><strong>Definida no wp-config.php</strong> (constante <code>EVO_PANDA_API_KEY</code>).</p>
							<?php else : ?>
								<input type="password" id="evo-panda-key" name="<?php echo esc_attr( $name ); ?>[panda_api_key]" value="" class="regular-text" autocomplete="off" placeholder="<?php echo $o['panda_api_key'] ? esc_attr__( 'Chave salva. Deixe em branco para manter.', 'evo-connect' ) : ''; ?>">
								<p class="description">Usada para buscar duração e thumbnail dos vídeos automaticamente. Recomendado: defina <code>define( 'EVO_PANDA_API_KEY', '...' );</code> no wp-config.php em vez de salvar aqui.</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="evo-panda-host">Domínio do player</label></th>
						<td>
							<input type="text" id="evo-panda-host" name="<?php echo esc_attr( $name ); ?>[panda_player_host]" value="<?php echo esc_attr( $o['panda_player_host'] ); ?>" class="regular-text" placeholder="player-vz-xxxxxxxx-xxx.tv.pandavideo.com.br">
							<p class="description">Copie do código de incorporação de qualquer vídeo no painel do Panda. Usado quando a API não informa o link do player.</p>
						</td>
					</tr>
				</table>

				<h2>Acesso</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Exigir login</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[require_login]" value="1" <?php checked( $o['require_login'] ); ?>> Toda a plataforma exige login (exceto a página de login).</label></td>
					</tr>
					<tr>
						<th scope="row"><label for="evo-login-page">Página de login</label></th>
						<td><?php wp_dropdown_pages( array( 'name' => $name . '[login_page]', 'id' => 'evo-login-page', 'selected' => (int) $o['login_page'], 'show_option_none' => 'Login padrão do WordPress', 'option_none_value' => 0 ) ); ?></td>
					</tr>
				</table>

				<h2>Catálogo</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="evo-catalog-page">Página do catálogo</label></th>
						<td>
							<?php wp_dropdown_pages( array( 'name' => $name . '[catalog_page]', 'id' => 'evo-catalog-page', 'selected' => (int) $o['catalog_page'], 'show_option_none' => 'Arquivo padrão (/aulas)', 'option_none_value' => 0 ) ); ?>
							<p class="description">Página com o shortcode <code>[evo_catalogo]</code>. A busca do topo leva para ela.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="evo-complete">Aula concluída a partir de</label></th>
						<td><input type="number" id="evo-complete" min="50" max="100" name="<?php echo esc_attr( $name ); ?>[complete_percent]" value="<?php echo esc_attr( $o['complete_percent'] ); ?>" class="small-text"> % assistido</td>
					</tr>
					<tr>
						<th scope="row"><label for="evo-popular">"Mais assistidas" considera os últimos</label></th>
						<td><input type="number" id="evo-popular" min="7" max="365" name="<?php echo esc_attr( $name ); ?>[popular_days]" value="<?php echo esc_attr( $o['popular_days'] ); ?>" class="small-text"> dias</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/** URL do catálogo (página configurada ou arquivo /aulas). */
	public static function catalog_url(): string {
		$page = (int) self::get( 'catalog_page' );
		return $page ? (string) get_permalink( $page ) : (string) get_post_type_archive_link( EVO_CPT_AULA );
	}
}
