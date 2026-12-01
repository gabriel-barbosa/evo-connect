<?php
/**
 * Regras de acesso dos usuários (etapa 2).
 *
 * Clientes (Médico / HOF / Profissional):
 *   - cadastro validado no Mercos (cliente com compra);
 *   - confirmação por e-mail;
 *   - acesso de N meses a partir do cadastro;
 *   - recompra estende para N meses a partir da data do pedido (nunca encurta);
 *   - verificação diária no Mercos para quem está vencendo ou venceu há pouco,
 *     e verificação na hora do login para quem está vencido.
 *
 * Colaboradores (domínios configurados):
 *   - sem Mercos; confirmação por e-mail;
 *   - nova confirmação a cada N meses.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Membership {

	const CRON = 'evo_connect_access_cron';

	/* Status do usuário. */
	const PENDENTE  = 'pendente';
	const ATIVO     = 'ativo';
	const BLOQUEADO = 'bloqueado';

	public static function init(): void {
		add_filter( 'evo_connect_user_has_access', array( __CLASS__, 'filter_has_access' ), 10, 2 );
		add_filter( 'wp_authenticate_user', array( __CLASS__, 'block_pending_login' ), 20 );
		add_action( 'wp_login', array( __CLASS__, 'on_login' ), 10, 2 );
		add_action( self::CRON, array( __CLASS__, 'cron' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 300, 'hourly', self::CRON );
		}
	}

	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::CRON );
	}

	/* ------------------------------------------------------------------ */
	/* Leitura                                                             */
	/* ------------------------------------------------------------------ */

	public static function meta( int $user_id, string $key, $default = '' ) {
		$v = get_user_meta( $user_id, '_evo_' . $key, true );
		return ( '' === $v || null === $v ) ? $default : $v;
	}

	public static function set( int $user_id, string $key, $value ): void {
		update_user_meta( $user_id, '_evo_' . $key, $value );
	}

	/** Usuário gerenciado pela plataforma (tem status). Contas antigas/admin não são. */
	public static function is_managed( int $user_id ): bool {
		return '' !== self::meta( $user_id, 'status' );
	}

	public static function is_colaborador( int $user_id ): bool {
		$user = get_userdata( $user_id );
		return $user && in_array( 'evo_colaborador', (array) $user->roles, true );
	}

	public static function is_colab_email( string $email ): bool {
		$domain = strtolower( substr( strrchr( $email, '@' ) ?: '', 1 ) );
		return $domain && in_array( $domain, Settings::colab_domains(), true );
	}

	/** Hoje no fuso do site (Y-m-d). */
	public static function today(): string {
		return wp_date( 'Y-m-d' );
	}

	/** Soma meses de calendário. 31/08 + 3 meses = 30/11 (último dia do mês, sem pular para dezembro). */
	public static function add_months( string $ymd, int $months ): string {
		$d = \DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, wp_timezone() );
		if ( ! $d ) {
			return $ymd;
		}
		$day    = (int) $d->format( 'd' );
		$first  = $d->modify( 'first day of this month' )->modify( "+{$months} months" );
		$last   = (int) $first->format( 't' );
		return $first->setDate( (int) $first->format( 'Y' ), (int) $first->format( 'm' ), min( $day, $last ) )->format( 'Y-m-d' );
	}

	/**
	 * Situação do usuário.
	 *
	 * @return array{code:string,until:string}
	 *   code: ativo | pendente | bloqueado | expirado | reconfirmar | livre (conta sem controle, ex.: admin)
	 */
	public static function state( int $user_id ): array {
		if ( user_can( $user_id, 'edit_posts' ) || ! self::is_managed( $user_id ) ) {
			return array( 'code' => 'livre', 'until' => '' );
		}
		$status = (string) self::meta( $user_id, 'status' );
		if ( self::PENDENTE === $status ) {
			return array( 'code' => 'pendente', 'until' => '' );
		}
		if ( self::BLOQUEADO === $status ) {
			return array( 'code' => 'bloqueado', 'until' => '' );
		}
		if ( self::is_colaborador( $user_id ) ) {
			$confirmed = (string) self::meta( $user_id, 'colab_confirmed' );
			$until     = $confirmed ? self::add_months( $confirmed, (int) Settings::get( 'colab_months' ) ) : '';
			return array( 'code' => ( $until && $until >= self::today() ) ? 'ativo' : 'reconfirmar', 'until' => $until );
		}
		$until = (string) self::meta( $user_id, 'access_until' );
		return array( 'code' => ( $until && $until >= self::today() ) ? 'ativo' : 'expirado', 'until' => $until );
	}

	public static function filter_has_access( bool $has, int $user_id ): bool {
		$code = self::state( $user_id )['code'];
		return in_array( $code, array( 'ativo', 'livre' ), true );
	}

	/* ------------------------------------------------------------------ */
	/* Cadastro                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Cria a conta (pendente de confirmação por e-mail).
	 *
	 * @param array $data nome, email, telefone, documento, senha, senha2, lgpd
	 * @return int|\WP_Error ID do usuário
	 */
	public static function register( array $data ) {
		$nome     = sanitize_text_field( (string) ( $data['nome'] ?? '' ) );
		$email    = sanitize_email( (string) ( $data['email'] ?? '' ) );
		$telefone = preg_replace( '/[^\d()+\- ]/', '', (string) ( $data['telefone'] ?? '' ) );
		$doc      = Mercos::digits( (string) ( $data['documento'] ?? '' ) );
		$senha    = (string) ( $data['senha'] ?? '' );

		$errors = new \WP_Error();
		if ( mb_strlen( $nome ) < 3 || ! str_contains( trim( $nome ), ' ' ) ) {
			$errors->add( 'nome', __( 'Informe nome e sobrenome.', 'evo-connect' ) );
		}
		if ( ! is_email( $email ) ) {
			$errors->add( 'email', __( 'Informe um e-mail válido.', 'evo-connect' ) );
		}
		if ( strlen( preg_replace( '/\D/', '', $telefone ) ) < 10 ) {
			$errors->add( 'telefone', __( 'Informe o telefone com DDD.', 'evo-connect' ) );
		}
		if ( strlen( $senha ) < 8 ) {
			$errors->add( 'senha', __( 'A senha precisa ter pelo menos 8 caracteres.', 'evo-connect' ) );
		} elseif ( $senha !== (string) ( $data['senha2'] ?? '' ) ) {
			$errors->add( 'senha2', __( 'As senhas não são iguais.', 'evo-connect' ) );
		}
		if ( empty( $data['lgpd'] ) ) {
			$errors->add( 'lgpd', __( 'É preciso aceitar a política de privacidade.', 'evo-connect' ) );
		}

		$colab = is_email( $email ) && self::is_colab_email( $email );
		if ( ! $colab && ! Mercos::documento_valido( $doc ) ) {
			$errors->add( 'documento', __( 'Informe um CPF ou CNPJ válido.', 'evo-connect' ) );
		}
		if ( $errors->has_errors() ) {
			return $errors;
		}

		if ( email_exists( $email ) || username_exists( $email ) ) {
			return new \WP_Error( 'email', __( 'Já existe uma conta com este e-mail. Entre com sua senha ou use "Esqueci minha senha".', 'evo-connect' ) );
		}

		$role    = 'evo_colaborador';
		$cliente = null;
		if ( ! $colab ) {
			$cliente = Mercos::cliente( $doc );
			if ( is_wp_error( $cliente ) ) {
				return $cliente;
			}
			if ( null === $cliente ) {
				self::log( 0, 'cadastro_recusado', 'Documento sem compra válida (final ' . substr( $doc, -4 ) . ')' );
				return new \WP_Error( 'documento', self::not_authorized_message() );
			}
			$role = self::role_for_segment( $cliente['segmento_id'] );
		}

		$user_id = wp_insert_user( array(
			'user_login'   => $email,
			'user_email'   => $email,
			'user_pass'    => $senha,
			'display_name' => $nome,
			'first_name'   => strtok( $nome, ' ' ),
			'last_name'    => trim( (string) strstr( $nome, ' ' ) ),
			'role'         => $role,
		) );
		if ( is_wp_error( $user_id ) ) {
			return new \WP_Error( 'conta', __( 'Não foi possível criar a conta. Tente novamente.', 'evo-connect' ) );
		}

		self::set( $user_id, 'status', self::PENDENTE );
		self::set( $user_id, 'telefone', $telefone );
		self::set( $user_id, 'registered', self::today() );
		self::set( $user_id, 'lgpd', current_time( 'mysql' ) );
		if ( $cliente ) {
			self::set( $user_id, 'documento', $doc );
			self::set( $user_id, 'mercos_id', $cliente['id'] );
			self::set( $user_id, 'segmento', $cliente['segmento_id'] );
		}

		self::log( $user_id, 'cadastro', $colab ? 'Colaborador' : 'Cliente, segmento ' . ( $cliente['segmento_id'] ?? '?' ) );
		self::send_confirmation( $user_id );
		return $user_id;
	}

	public static function role_for_segment( int $segmento ): string {
		if ( in_array( $segmento, Settings::int_list( 'seg_medico' ), true ) ) {
			return 'evo_medico';
		}
		if ( in_array( $segmento, Settings::int_list( 'seg_hof' ), true ) ) {
			return 'evo_hof';
		}
		return 'evo_profissional';
	}

	public static function not_authorized_message(): string {
		$msg     = __( 'Não encontramos compras vinculadas a este CPF/CNPJ. Use o documento que aparece na nota fiscal da sua compra EVO.', 'evo-connect' );
		$contact = (string) Settings::get( 'consultant_contact' );
		return $contact ? $msg . ' ' . sprintf( __( 'Dúvidas? Fale com seu consultor: %s', 'evo-connect' ), $contact ) : $msg . ' ' . __( 'Em caso de dúvida, fale com seu consultor EVO.', 'evo-connect' );
	}

	/* ------------------------------------------------------------------ */
	/* Confirmação de e-mail                                               */
	/* ------------------------------------------------------------------ */

	public static function send_confirmation( int $user_id ): bool {
		$token = wp_generate_password( 32, false );
		self::set( $user_id, 'confirm_hash', wp_hash_password( $token ) );
		self::set( $user_id, 'confirm_expires', time() + 2 * DAY_IN_SECONDS );

		$base = Settings::page_url( 'login_page' ) ?: home_url( '/' );
		$url  = add_query_arg( array( 'evo_confirmar' => $user_id, 'token' => $token ), $base );
		$user = get_userdata( $user_id );

		$colab_reconfirm = self::is_colaborador( $user_id ) && self::meta( $user_id, 'colab_confirmed' );
		return Emails::send(
			$user->user_email,
			$colab_reconfirm ? __( 'Confirme seu e-mail para continuar no EVO Connect', 'evo-connect' ) : __( 'Ative seu acesso ao EVO Connect', 'evo-connect' ),
			sprintf( __( 'Olá, %s', 'evo-connect' ), $user->first_name ?: $user->display_name ),
			array(
				$colab_reconfirm
					? __( 'Por segurança, colaboradores confirmam o e-mail corporativo de tempos em tempos. Clique no botão abaixo para continuar com acesso ao EVO Connect.', 'evo-connect' )
					: __( 'Recebemos seu cadastro no EVO Connect. Para ativar o acesso, confirme seu e-mail clicando no botão abaixo.', 'evo-connect' ),
				__( 'O link vale por 48 horas. Se você não fez este cadastro, ignore esta mensagem.', 'evo-connect' ),
			),
			__( 'Confirmar e-mail', 'evo-connect' ),
			$url
		);
	}

	/**
	 * Valida o link de confirmação e ativa a conta.
	 *
	 * @return true|\WP_Error
	 */
	public static function confirm( int $user_id, string $token ) {
		$hash    = (string) self::meta( $user_id, 'confirm_hash' );
		$expires = (int) self::meta( $user_id, 'confirm_expires', 0 );
		if ( ! $hash || ! $token || ! wp_check_password( $token, $hash ) ) {
			return new \WP_Error( 'token', __( 'Este link de confirmação não é válido ou já foi usado. Entre com seu e-mail e senha para receber um novo.', 'evo-connect' ) );
		}
		if ( $expires < time() ) {
			return new \WP_Error( 'token', __( 'Este link de confirmação expirou. Entre com seu e-mail e senha para receber um novo.', 'evo-connect' ) );
		}

		delete_user_meta( $user_id, '_evo_confirm_hash' );
		delete_user_meta( $user_id, '_evo_confirm_expires' );

		$was_pending = self::PENDENTE === self::meta( $user_id, 'status' );
		self::set( $user_id, 'status', self::ATIVO );

		if ( self::is_colaborador( $user_id ) ) {
			self::set( $user_id, 'colab_confirmed', self::today() );
			self::log( $user_id, 'confirmacao', 'Colaborador confirmou o e-mail' );
		} elseif ( $was_pending && ! self::meta( $user_id, 'access_until' ) ) {
			$registered = (string) self::meta( $user_id, 'registered', self::today() );
			self::set( $user_id, 'access_until', self::add_months( $registered, (int) Settings::get( 'access_months' ) ) );
			self::log( $user_id, 'ativacao', 'Acesso até ' . self::meta( $user_id, 'access_until' ) );
		}
		return true;
	}

	/** Conta pendente não entra; o erro explica e oferece reenviar o link. */
	public static function block_pending_login( $user ) {
		if ( ! $user instanceof \WP_User ) {
			return $user;
		}
		$status = (string) self::meta( $user->ID, 'status' );
		if ( self::PENDENTE === $status ) {
			$resend = add_query_arg(
				array( 'evo_reenviar' => $user->ID, '_wpnonce' => wp_create_nonce( 'evo_reenviar_' . $user->ID ) ),
				Settings::page_url( 'login_page' ) ?: home_url( '/' )
			);
			return new \WP_Error(
				'evo_pendente',
				sprintf(
					/* translators: %s: link para reenviar */
					__( 'Confirme seu e-mail para ativar o acesso. Procure a mensagem do EVO Connect na caixa de entrada ou no spam. <a href="%s">Reenviar e-mail de confirmação</a>', 'evo-connect' ),
					esc_url( $resend )
				)
			);
		}
		if ( self::BLOQUEADO === $status ) {
			return new \WP_Error( 'evo_bloqueado', __( 'Este acesso está bloqueado. Fale com seu consultor EVO.', 'evo-connect' ) );
		}
		return $user;
	}

	/* ------------------------------------------------------------------ */
	/* Renovação                                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * Consulta o pedido mais recente e estende o acesso se for o caso.
	 *
	 * @return bool|\WP_Error true se o acesso foi estendido
	 */
	public static function check_renewal( int $user_id ) {
		$doc = (string) self::meta( $user_id, 'documento' );
		if ( ! $doc || self::is_colaborador( $user_id ) ) {
			return false;
		}
		self::set( $user_id, 'checked', self::today() );

		$pedido = Mercos::ultimo_pedido( $doc );
		if ( is_wp_error( $pedido ) ) {
			return $pedido;
		}
		if ( ! $pedido || (int) self::meta( $user_id, 'last_order', 0 ) === $pedido['id'] ) {
			return false;
		}

		$new_until = self::add_months( $pedido['data'], (int) Settings::get( 'access_months' ) );
		$current   = (string) self::meta( $user_id, 'access_until' );
		self::set( $user_id, 'last_order', $pedido['id'] );
		self::set( $user_id, 'last_order_date', $pedido['data'] );

		if ( $current && $new_until <= $current ) {
			return false; // Compra não estende (nunca encurta).
		}
		self::set( $user_id, 'access_until', $new_until );
		if ( self::ATIVO !== self::meta( $user_id, 'status' ) && self::BLOQUEADO !== self::meta( $user_id, 'status' ) ) {
			self::set( $user_id, 'status', self::ATIVO );
		}
		self::log( $user_id, 'renovacao', sprintf( 'Pedido %d de %s. Acesso até %s', $pedido['id'], $pedido['data'], $new_until ) );
		return true;
	}

	/** No login, quem está vencido ou vencendo é verificado na hora. */
	public static function on_login( string $login, \WP_User $user ): void {
		if ( ! self::is_managed( $user->ID ) || self::is_colaborador( $user->ID ) ) {
			return;
		}
		$until = (string) self::meta( $user->ID, 'access_until' );
		$soon  = wp_date( 'Y-m-d', time() + (int) Settings::get( 'warn_days' ) * DAY_IN_SECONDS );
		if ( ( ! $until || $until <= $soon ) && self::meta( $user->ID, 'checked' ) !== self::today() ) {
			self::check_renewal( $user->ID );
		}
	}

	/**
	 * Rotina de hora em hora: verifica no Mercos quem está para vencer (ou venceu
	 * nos últimos 90 dias) e ainda não foi verificado hoje, e envia avisos de vencimento.
	 */
	public static function cron(): void {
		$today   = self::today();
		$horizon = wp_date( 'Y-m-d', time() + max( 1, (int) Settings::get( 'warn_days' ) ) * DAY_IN_SECONDS );
		$since   = wp_date( 'Y-m-d', time() - 90 * DAY_IN_SECONDS );

		$users = get_users( array(
			'number'     => (int) apply_filters( 'evo_connect_cron_batch', 60 ),
			'fields'     => 'ID',
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'AND',
				array( 'key' => '_evo_status', 'value' => self::BLOQUEADO, 'compare' => '!=' ),
				array( 'key' => '_evo_documento', 'compare' => 'EXISTS' ),
				array( 'key' => '_evo_access_until', 'value' => array( $since, $horizon ), 'compare' => 'BETWEEN', 'type' => 'DATE' ),
				array(
					'relation' => 'OR',
					array( 'key' => '_evo_checked', 'compare' => 'NOT EXISTS' ),
					array( 'key' => '_evo_checked', 'value' => $today, 'compare' => '<', 'type' => 'DATE' ),
				),
			),
		) );

		foreach ( $users as $user_id ) {
			$user_id = (int) $user_id;
			$result  = self::check_renewal( $user_id );
			if ( is_wp_error( $result ) ) {
				break; // Intermediário fora do ar: tenta na próxima hora.
			}
			if ( ! $result ) {
				self::maybe_warn( $user_id );
			}
		}
	}

	/** Aviso de vencimento, uma vez por período. */
	private static function maybe_warn( int $user_id ): void {
		$days = (int) Settings::get( 'warn_days' );
		$until = (string) self::meta( $user_id, 'access_until' );
		if ( ! $days || ! $until || $until < self::today() || self::meta( $user_id, 'warned_for' ) === $until ) {
			return;
		}
		if ( $until > wp_date( 'Y-m-d', time() + $days * DAY_IN_SECONDS ) ) {
			return;
		}
		$user    = get_userdata( $user_id );
		$contact = (string) Settings::get( 'consultant_contact' );
		$sent    = Emails::send(
			$user->user_email,
			__( 'Seu acesso ao EVO Connect está terminando', 'evo-connect' ),
			sprintf( __( 'Olá, %s', 'evo-connect' ), $user->first_name ?: $user->display_name ),
			array_filter( array(
				sprintf( __( 'Seu acesso ao EVO Connect vale até %s.', 'evo-connect' ), self::format_date( $until ) ),
				sprintf( __( 'Ele é renovado automaticamente por mais %d meses a cada nova compra EVO no seu CPF/CNPJ. Não é preciso fazer nada além da compra.', 'evo-connect' ), (int) Settings::get( 'access_months' ) ),
				$contact ? sprintf( __( 'Fale com seu consultor: %s', 'evo-connect' ), $contact ) : '',
			) ),
			__( 'Continuar assistindo', 'evo-connect' ),
			home_url( '/' )
		);
		if ( $sent ) {
			self::set( $user_id, 'warned_for', $until );
			self::log( $user_id, 'aviso', 'Aviso de vencimento enviado' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Utilidades                                                          */
	/* ------------------------------------------------------------------ */

	public static function format_date( string $ymd ): string {
		$ts = strtotime( $ymd . ' 12:00:00' );
		return $ts ? wp_date( 'd/m/Y', $ts ) : '';
	}

	public static function role_label( int $user_id ): string {
		$user  = get_userdata( $user_id );
		$names = array_merge( Install::roles(), array( 'administrator' => __( 'Administrador', 'evo-connect' ) ) );
		foreach ( (array) ( $user->roles ?? array() ) as $r ) {
			if ( isset( $names[ $r ] ) ) {
				return $names[ $r ];
			}
		}
		return '';
	}

	/** Histórico curto por usuário (últimos 30 eventos), visível no perfil do painel. */
	public static function log( int $user_id, string $event, string $detail = '' ): void {
		if ( $user_id ) {
			$history   = (array) get_user_meta( $user_id, '_evo_history', true );
			$history[] = array( 't' => current_time( 'mysql' ), 'e' => $event, 'd' => $detail );
			update_user_meta( $user_id, '_evo_history', array_slice( $history, -30 ) );
		}
		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			error_log( sprintf( '[EVO Connect] %s user=%d %s', $event, $user_id, $detail ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
	}
}
