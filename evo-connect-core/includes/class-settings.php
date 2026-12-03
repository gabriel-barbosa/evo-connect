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
			'hero_autoplay'      => 7,
			'new_days'           => 30,
			// Etapa 2: cadastro e acesso.
			'register_page'      => 0,
			'profile_page'       => 0,
			'privacy_page'       => 0,
			'access_months'      => 3,
			'warn_days'          => 7,
			'seg_medico'         => '205870',
			'seg_hof'            => '205871',
			'colab_domains'      => "evopharma.com.br\nlmglasers.com.br",
			'colab_months'       => 6,
			'consultant_contact' => '',
		);
	}

	/** Lista de inteiros a partir de um texto "1, 2, 3". */
	public static function int_list( string $key ): array {
		return array_values( array_filter( array_map( 'intval', preg_split( '/[\s,;]+/', (string) self::get( $key ) ) ) ) );
	}

	/** Domínios de e-mail de colaboradores, em minúsculas. */
	public static function colab_domains(): array {
		$list = preg_split( '/[\s,;]+/', strtolower( (string) self::get( 'colab_domains' ) ) );
		return array_values( array_filter( array_map( fn( $d ) => ltrim( trim( $d ), '@' ), $list ) ) );
	}

	/** URL de uma página configurada (login, cadastro, perfil, privacidade). */
	public static function page_url( string $key ): string {
		$id = (int) self::get( $key );
		return $id ? (string) get_permalink( $id ) : '';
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
			'hero_autoplay'     => min( 30, absint( $input['hero_autoplay'] ?? 7 ) ),
			'new_days'          => min( 180, max( 1, absint( $input['new_days'] ?? 30 ) ) ),
			'register_page'     => absint( $input['register_page'] ?? 0 ),
			'profile_page'      => absint( $input['profile_page'] ?? 0 ),
			'privacy_page'      => absint( $input['privacy_page'] ?? 0 ),
			'access_months'     => min( 24, max( 1, absint( $input['access_months'] ?? 3 ) ) ),
			'warn_days'         => min( 60, absint( $input['warn_days'] ?? 7 ) ),
			'seg_medico'        => implode( ', ', array_filter( array_map( 'absint', preg_split( '/[\s,;]+/', (string) ( $input['seg_medico'] ?? '' ) ) ) ) ),
			'seg_hof'           => implode( ', ', array_filter( array_map( 'absint', preg_split( '/[\s,;]+/', (string) ( $input['seg_hof'] ?? '' ) ) ) ) ),
			'colab_domains'     => implode( "\n", array_filter( array_map( fn( $d ) => sanitize_text_field( ltrim( trim( strtolower( $d ) ), '@' ) ), preg_split( '/[\s,;]+/', (string) ( $input['colab_domains'] ?? '' ) ) ) ) ),
			'colab_months'      => min( 24, max( 1, absint( $input['colab_months'] ?? 6 ) ) ),
			'consultant_contact'=> sanitize_text_field( (string) ( $input['consultant_contact'] ?? '' ) ),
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
					<?php
					$pages = array(
						'login_page'    => array( 'Página de login', 'Login padrão do WordPress', '[evo_login]' ),
						'register_page' => array( 'Página de primeiro acesso', 'Nenhuma', '[evo_cadastro]' ),
						'profile_page'  => array( 'Página do perfil', 'Nenhuma', '[evo_perfil]' ),
						'privacy_page'  => array( 'Política de privacidade', 'Nenhuma', '' ),
					);
					foreach ( $pages as $key => [ $label, $none, $sc ] ) :
						?>
						<tr>
							<th scope="row"><label for="evo-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td>
								<?php wp_dropdown_pages( array( 'name' => $name . '[' . $key . ']', 'id' => 'evo-' . $key, 'selected' => (int) $o[ $key ], 'show_option_none' => $none, 'option_none_value' => 0 ) ); ?>
								<?php if ( $sc ) : ?><p class="description">Página com o shortcode <code><?php echo esc_html( $sc ); ?></code>.</p><?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>

				<h2>Validade do acesso (clientes)</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="evo-months">Cada liberação vale</label></th>
						<td><input type="number" id="evo-months" min="1" max="24" name="<?php echo esc_attr( $name ); ?>[access_months]" value="<?php echo esc_attr( $o['access_months'] ); ?>" class="small-text"> meses
							<p class="description">Primeiro acesso: a partir da data do cadastro. Recompra: a partir da data do pedido (nunca encurta o acesso).</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="evo-warn">Avisar por e-mail</label></th>
						<td><input type="number" id="evo-warn" min="0" max="60" name="<?php echo esc_attr( $name ); ?>[warn_days]" value="<?php echo esc_attr( $o['warn_days'] ); ?>" class="small-text"> dias antes de vencer (0 = não avisar)</td>
					</tr>
					<tr>
						<th scope="row"><label for="evo-seg-med">Segmentos do Mercos: Médico</label></th>
						<td><input type="text" id="evo-seg-med" name="<?php echo esc_attr( $name ); ?>[seg_medico]" value="<?php echo esc_attr( $o['seg_medico'] ); ?>" class="regular-text">
							<p class="description">IDs de segmento separados por vírgula.</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="evo-seg-hof">Segmentos do Mercos: HOF</label></th>
						<td><input type="text" id="evo-seg-hof" name="<?php echo esc_attr( $name ); ?>[seg_hof]" value="<?php echo esc_attr( $o['seg_hof'] ); ?>" class="regular-text">
							<p class="description">Clientes de outros segmentos entram como "Profissional" (veem só aulas para todos) e aparecem num aviso no painel para alguém classificar.</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="evo-consultor">Contato do consultor</label></th>
						<td><input type="text" id="evo-consultor" name="<?php echo esc_attr( $name ); ?>[consultant_contact]" value="<?php echo esc_attr( $o['consultant_contact'] ); ?>" class="regular-text" placeholder="WhatsApp (11) 99999-9999">
							<p class="description">Exibido quando o cadastro não é aprovado ou o acesso vence.</p></td>
					</tr>
				</table>

				<h2>Colaboradores</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="evo-domains">Domínios de e-mail</label></th>
						<td><textarea id="evo-domains" rows="3" class="regular-text" name="<?php echo esc_attr( $name ); ?>[colab_domains]"><?php echo esc_textarea( $o['colab_domains'] ); ?></textarea>
							<p class="description">Um por linha. Quem se cadastra com esses e-mails vira Colaborador (vê tudo) depois de confirmar o e-mail, sem consulta ao Mercos.</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="evo-colab-months">Pedir nova confirmação a cada</label></th>
						<td><input type="number" id="evo-colab-months" min="1" max="24" name="<?php echo esc_attr( $name ); ?>[colab_months]" value="<?php echo esc_attr( $o['colab_months'] ); ?>" class="small-text"> meses
							<p class="description">Quem saiu da empresa e perdeu o e-mail corporativo perde o acesso sozinho.</p></td>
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
						<th scope="row"><label for="evo-autoplay">Destaques da home</label></th>
						<td><input type="number" id="evo-autoplay" min="0" max="30" name="<?php echo esc_attr( $name ); ?>[hero_autoplay]" value="<?php echo esc_attr( $o['hero_autoplay'] ); ?>" class="small-text"> segundos por slide (0 = não troca sozinho)
							<p class="description">Escolha e ordene os destaques em <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . EVO_CPT_AULA . '&page=evo-connect-destaques' ) ); ?>">EVO Connect &gt; Destaques</a>.</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="evo-new-days">Etiqueta "Novo"</label></th>
						<td><input type="number" id="evo-new-days" min="1" max="180" name="<?php echo esc_attr( $name ); ?>[new_days]" value="<?php echo esc_attr( $o['new_days'] ); ?>" class="small-text"> dias depois da publicação
							<p class="description">Aparece nos cards da busca, do catálogo e das linhas da home, menos na linha "Novidades".</p></td>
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
