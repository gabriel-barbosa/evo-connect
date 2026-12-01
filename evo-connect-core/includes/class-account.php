<?php
/**
 * Telas da conta: login, primeiro acesso (cadastro), perfil e situação do acesso.
 *
 *   [evo_login]     Login, confirmação de e-mail e situação do acesso (vencido, reconfirmar)
 *   [evo_cadastro]  Primeiro acesso
 *   [evo_perfil]    Perfil do usuário
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Account {

	/** Mensagens para os formulários desta requisição. */
	private static array $notices = array();
	private static array $old     = array();
	private static bool $registered = false;

	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 0 );
		add_shortcode( 'evo_login', array( __CLASS__, 'sc_login' ) );
		add_shortcode( 'evo_cadastro', array( __CLASS__, 'sc_cadastro' ) );
		add_shortcode( 'evo_perfil', array( __CLASS__, 'sc_perfil' ) );
		add_filter( 'evo_connect_profile_url', fn() => Settings::page_url( 'profile_page' ) );
		add_filter( 'evo_connect_is_public_request', array( __CLASS__, 'public_pages' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'wp_login_style' ) );
		add_filter( 'login_headerurl', fn() => home_url( '/' ) );
	}

	public static function public_pages( bool $public ): bool {
		foreach ( array( 'login_page', 'register_page', 'privacy_page' ) as $key ) {
			$id = (int) Settings::get( $key );
			if ( $id && is_page( $id ) ) {
				return true;
			}
		}
		return $public;
	}

	public static function assets(): void {
		wp_register_script( 'evo-account', EVO_CONNECT_URL . 'assets/js/account.js', array(), EVO_CONNECT_VERSION, true );
		wp_localize_script( 'evo-account', 'EVO_ACCOUNT', array( 'colabDomains' => Settings::colab_domains() ) );
	}

	private static function notice( string $form, string $type, string $msg ): void {
		self::$notices[ $form ][] = array( 'type' => $type, 'msg' => $msg );
	}

	public static function notices( string $form ): string {
		$out = '';
		foreach ( self::$notices[ $form ] ?? array() as $n ) {
			$out .= sprintf(
				'<div class="evo-notice evo-notice--%s" role="%s">%s</div>',
				esc_attr( $n['type'] ),
				'error' === $n['type'] ? 'alert' : 'status',
				wp_kses( $n['msg'], array( 'a' => array( 'href' => array() ), 'strong' => array(), 'br' => array() ) )
			);
		}
		return $out;
	}

	public static function old( string $key ): string {
		return (string) ( self::$old[ $key ] ?? '' );
	}

	/** Limite de tentativas por IP (protege contra testes de CPF/CNPJ em massa). */
	private static function rate_limited( string $bucket, int $max, int $window ): bool {
		$ip  = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$key = 'evo_rl_' . $bucket . '_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= $max ) {
			return true;
		}
		set_transient( $key, $n + 1, $window );
		return false;
	}

	private static function safe_redirect_target(): string {
		// phpcs:ignore WordPress.Security.NonceVerification
		$to = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';
		$to = $to ? wp_validate_redirect( $to, home_url( '/' ) ) : '';
		if ( ! $to ) {
			return home_url( '/' );
		}
		foreach ( array( 'login_page', 'register_page' ) as $key ) {
			$page = Settings::page_url( $key );
			if ( $page && str_starts_with( $to, $page ) ) {
				return home_url( '/' );
			}
		}
		return $to;
	}

	/* ------------------------------------------------------------------ */
	/* Ações                                                               */
	/* ------------------------------------------------------------------ */

	public static function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- links de e-mail com token próprio.
		if ( isset( $_GET['evo_confirmar'], $_GET['token'] ) ) {
			self::do_confirm( (int) $_GET['evo_confirmar'], sanitize_text_field( wp_unslash( $_GET['token'] ) ) );
		}
		if ( isset( $_GET['evo_reenviar'], $_GET['_wpnonce'] ) ) {
			self::do_resend( (int) $_GET['evo_reenviar'], sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) );
		}
		// phpcs:enable

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['evo_action'] ) ) {
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['evo_action'] ) );
		if ( ! isset( $_POST['_evo_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_evo_nonce'] ) ), 'evo_' . $action ) ) {
			self::notice( $action, 'error', __( 'A página ficou aberta por muito tempo. Tente de novo.', 'evo-connect' ) );
			return;
		}
		$post = wp_unslash( $_POST );

		switch ( $action ) {
			case 'login':
				self::do_login( $post );
				break;
			case 'cadastro':
				self::do_register( $post );
				break;
			case 'verificar':
				self::do_verify();
				break;
			case 'reconfirmar':
				self::do_reconfirm();
				break;
			case 'perfil_dados':
				self::do_profile( $post );
				break;
			case 'perfil_senha':
				self::do_password( $post );
				break;
		}
	}

	private static function do_login( array $post ): void {
		self::$old['email'] = sanitize_text_field( (string) ( $post['email'] ?? '' ) );
		if ( self::rate_limited( 'login', 20, 15 * MINUTE_IN_SECONDS ) ) {
			self::notice( 'login', 'error', __( 'Muitas tentativas. Aguarde alguns minutos e tente de novo.', 'evo-connect' ) );
			return;
		}
		$user = wp_signon( array(
			'user_login'    => self::$old['email'],
			'user_password' => (string) ( $post['senha'] ?? '' ),
			'remember'      => ! empty( $post['lembrar'] ),
		), is_ssl() );

		if ( is_wp_error( $user ) ) {
			$code = $user->get_error_code();
			if ( in_array( $code, array( 'evo_pendente', 'evo_bloqueado' ), true ) ) {
				self::notice( 'login', 'error', $user->get_error_message() );
			} elseif ( 'empty_username' === $code || 'empty_password' === $code ) {
				self::notice( 'login', 'error', __( 'Informe e-mail e senha.', 'evo-connect' ) );
			} else {
				self::notice( 'login', 'error', __( 'E-mail ou senha incorretos.', 'evo-connect' ) );
			}
			return;
		}
		wp_safe_redirect( self::safe_redirect_target() );
		exit;
	}

	private static function do_register( array $post ): void {
		self::$old = array_map( 'sanitize_text_field', array_intersect_key( $post, array_flip( array( 'nome', 'email', 'telefone', 'documento' ) ) ) );
		if ( self::rate_limited( 'cadastro', 8, HOUR_IN_SECONDS ) ) {
			self::notice( 'cadastro', 'error', __( 'Muitas tentativas de cadastro a partir desta conexão. Tente novamente em uma hora.', 'evo-connect' ) );
			return;
		}
		$result = Membership::register( $post );
		if ( is_wp_error( $result ) ) {
			foreach ( $result->get_error_messages() as $msg ) {
				self::notice( 'cadastro', 'error', esc_html( $msg ) );
			}
			return;
		}
		self::$registered = true;
	}

	private static function do_confirm( int $user_id, string $token ): void {
		$result = Membership::confirm( $user_id, $token );
		if ( is_wp_error( $result ) ) {
			self::notice( 'login', 'error', esc_html( $result->get_error_message() ) );
			return;
		}
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );
		wp_safe_redirect( add_query_arg( 'bem-vindo', '1', home_url( '/' ) ) );
		exit;
	}

	private static function do_resend( int $user_id, string $nonce ): void {
		if ( ! wp_verify_nonce( $nonce, 'evo_reenviar_' . $user_id ) || Membership::PENDENTE !== Membership::meta( $user_id, 'status' ) ) {
			return;
		}
		$key = 'evo_resend_' . $user_id;
		if ( ! get_transient( $key ) ) {
			Membership::send_confirmation( $user_id );
			set_transient( $key, 1, 2 * MINUTE_IN_SECONDS );
		}
		self::notice( 'login', 'success', __( 'Enviamos um novo link de confirmação. Confira a caixa de entrada e o spam.', 'evo-connect' ) );
	}

	private static function do_verify(): void {
		$uid = get_current_user_id();
		if ( ! $uid ) {
			return;
		}
		$key = 'evo_verify_' . $uid;
		if ( get_transient( $key ) ) {
			self::notice( 'status', 'error', __( 'Acabamos de verificar. Aguarde alguns minutos para tentar de novo.', 'evo-connect' ) );
			return;
		}
		set_transient( $key, 1, 5 * MINUTE_IN_SECONDS );
		delete_user_meta( $uid, '_evo_checked' );
		$result = Membership::check_renewal( $uid );
		if ( is_wp_error( $result ) ) {
			self::notice( 'status', 'error', esc_html( $result->get_error_message() ) );
		} elseif ( $result ) {
			wp_safe_redirect( add_query_arg( 'acesso-renovado', '1', home_url( '/' ) ) );
			exit;
		} else {
			self::notice( 'status', 'error', __( 'Ainda não encontramos uma compra nova no seu CPF/CNPJ. Pedidos podem levar até um dia útil para aparecer.', 'evo-connect' ) );
		}
	}

	private static function do_reconfirm(): void {
		$uid = get_current_user_id();
		if ( ! $uid || ! Membership::is_colaborador( $uid ) ) {
			return;
		}
		$key = 'evo_resend_' . $uid;
		if ( ! get_transient( $key ) ) {
			Membership::send_confirmation( $uid );
			set_transient( $key, 1, 2 * MINUTE_IN_SECONDS );
		}
		self::notice( 'status', 'success', __( 'Enviamos o link para o seu e-mail corporativo.', 'evo-connect' ) );
	}

	private static function do_profile( array $post ): void {
		$uid = get_current_user_id();
		if ( ! $uid ) {
			return;
		}
		$nome     = sanitize_text_field( (string) ( $post['nome'] ?? '' ) );
		$telefone = preg_replace( '/[^\d()+\- ]/', '', (string) ( $post['telefone'] ?? '' ) );
		if ( mb_strlen( $nome ) < 3 ) {
			self::notice( 'perfil_dados', 'error', __( 'Informe seu nome.', 'evo-connect' ) );
			return;
		}
		wp_update_user( array(
			'ID'           => $uid,
			'display_name' => $nome,
			'first_name'   => strtok( $nome, ' ' ),
			'last_name'    => trim( (string) strstr( $nome, ' ' ) ),
		) );
		Membership::set( $uid, 'telefone', $telefone );
		self::notice( 'perfil_dados', 'success', __( 'Dados atualizados.', 'evo-connect' ) );
	}

	private static function do_password( array $post ): void {
		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			return;
		}
		$atual = (string) ( $post['atual'] ?? '' );
		$nova  = (string) ( $post['nova'] ?? '' );
		if ( ! wp_check_password( $atual, $user->user_pass, $user->ID ) ) {
			self::notice( 'perfil_senha', 'error', __( 'A senha atual está incorreta.', 'evo-connect' ) );
			return;
		}
		if ( strlen( $nova ) < 8 ) {
			self::notice( 'perfil_senha', 'error', __( 'A nova senha precisa ter pelo menos 8 caracteres.', 'evo-connect' ) );
			return;
		}
		if ( $nova !== (string) ( $post['nova2'] ?? '' ) ) {
			self::notice( 'perfil_senha', 'error', __( 'As senhas novas não são iguais.', 'evo-connect' ) );
			return;
		}
		wp_set_password( $nova, $user->ID );
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		Membership::log( $user->ID, 'senha', 'Senha alterada pelo perfil' );
		self::notice( 'perfil_senha', 'success', __( 'Senha alterada.', 'evo-connect' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Shortcodes                                                          */
	/* ------------------------------------------------------------------ */

	public static function sc_login(): string {
		wp_enqueue_script( 'evo-account' );
		$uid = get_current_user_id();
		if ( $uid ) {
			$state = Membership::state( $uid );
			if ( in_array( $state['code'], array( 'ativo', 'livre' ), true ) ) {
				return '<div class="evo-connect">' . evo_template_html( 'conta-logado' ) . '</div>';
			}
			return '<div class="evo-connect">' . evo_template_html( 'conta-status', array( 'state' => $state ) ) . '</div>';
		}
		return '<div class="evo-connect">' . evo_template_html( 'conta-login', array(
			'redirect' => self::safe_redirect_target(),
		) ) . '</div>';
	}

	public static function sc_cadastro(): string {
		wp_enqueue_script( 'evo-account' );
		if ( is_user_logged_in() ) {
			return self::sc_login();
		}
		return '<div class="evo-connect">' . evo_template_html( 'conta-cadastro', array( 'done' => self::$registered ) ) . '</div>';
	}

	public static function sc_perfil(): string {
		$uid = get_current_user_id();
		if ( ! $uid ) {
			return '';
		}
		wp_enqueue_script( 'evo-account' );
		$progress = Progress::for_user( $uid );
		return '<div class="evo-connect">' . evo_template_html( 'conta-perfil', array(
			'user'      => wp_get_current_user(),
			'state'     => Membership::state( $uid ),
			'concluidas'=> Progress::completed_ids( $uid ),
			'andamento' => Progress::in_progress_ids( $uid, 30 ),
			'lista'     => Favorites::ids( $uid ),
			'segundos'  => array_sum( array_column( $progress, 'watched' ) ),
		) ) . '</div>';
	}

	/** Marca do login padrão do WordPress (recuperação de senha). */
	public static function wp_login_style(): void {
		$logo = get_template_directory_uri() . '/assets/img/logo-evo.svg';
		?>
		<style>
			body.login { background: #F3F6FB; font-family: Inter, system-ui, sans-serif; }
			.login h1 a { background-image: url('<?php echo esc_url( $logo ); ?>'); background-size: contain; width: 88px; height: 88px; border-radius: 20px; }
			.login form { border-radius: 16px; border: 1px solid #DAE1EC; box-shadow: 0 8px 24px rgba(20,33,58,.06); }
			.wp-core-ui .button-primary { background: #14213A; border-color: #14213A; border-radius: 999px; }
			.login #nav a, .login #backtoblog a { color: #3F5F92; }
		</style>
		<?php
	}
}
