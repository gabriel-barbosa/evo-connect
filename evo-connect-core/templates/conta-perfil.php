<?php
/**
 * Perfil do usuário.
 *
 * @var WP_User $user
 * @var array   $state      code, until
 * @var int[]   $concluidas
 * @var int[]   $andamento
 * @var int[]   $lista
 * @var int     $segundos   tempo total assistido
 */

defined( 'ABSPATH' ) || exit;

use EvoConnect\Account;
use EvoConnect\Membership;
use EvoConnect\Render;

$telefone = (string) Membership::meta( $user->ID, 'telefone' );
$doc      = (string) Membership::meta( $user->ID, 'documento' );
$doc_mask = $doc ? str_repeat( '•', max( 0, strlen( $doc ) - 4 ) ) . substr( $doc, -4 ) : '';
$role     = Membership::role_label( $user->ID );
$horas    = $segundos >= 3600 ? sprintf( '%s h', number_format_i18n( $segundos / 3600, 1 ) ) : sprintf( '%d min', (int) round( $segundos / 60 ) );

$name_parts = preg_split( '/\s+/u', trim( $user->display_name ) );
$initials   = mb_strtoupper( mb_substr( $name_parts[0] ?? '', 0, 1 ) . ( count( $name_parts ) > 1 ? mb_substr( end( $name_parts ), 0, 1 ) : '' ) );
?>
<div class="evo-profile">
	<header class="evo-profile-head">
		<span class="evo-avatar evo-avatar--lg" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
		<div class="evo-profile-id">
			<h1><?php echo esc_html( $user->display_name ); ?></h1>
			<div class="evo-profile-meta">
				<?php if ( $role ) : ?><span class="evo-pill"><?php echo esc_html( $role ); ?></span><?php endif; ?>
				<?php if ( 'ativo' === $state['code'] && $state['until'] ) : ?>
					<span class="evo-pill evo-pill--ok"><?php echo esc_html( sprintf( __( 'Acesso até %s', 'evo-connect' ), Membership::format_date( $state['until'] ) ) ); ?></span>
				<?php endif; ?>
			</div>
		</div>
	</header>

	<dl class="evo-stats">
		<div><dt><?php esc_html_e( 'Aulas concluídas', 'evo-connect' ); ?></dt><dd><?php echo (int) count( $concluidas ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Em andamento', 'evo-connect' ); ?></dt><dd><?php echo (int) count( $andamento ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Tempo assistido', 'evo-connect' ); ?></dt><dd><?php echo esc_html( $horas ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Na minha lista', 'evo-connect' ); ?></dt><dd><?php echo (int) count( $lista ); ?></dd></div>
	</dl>

	<?php
	echo Render::rail( __( 'Continue assistindo', 'evo-connect' ), \EvoConnect\Catalog::rail_ids( 'continuar', '', 30 ) ); // phpcs:ignore
	echo Render::rail( __( 'Minha lista', 'evo-connect' ), \EvoConnect\Catalog::rail_ids( 'minha-lista', '', 30 ) ); // phpcs:ignore
	if ( $concluidas ) {
		echo Render::rail( __( 'Concluídas', 'evo-connect' ), array_slice( array_reverse( $concluidas ), 0, 30 ) ); // phpcs:ignore
	}
	?>

	<div class="evo-profile-forms">
		<section class="evo-card-box">
			<h2 class="evo-block-h"><?php esc_html_e( 'Meus dados', 'evo-connect' ); ?></h2>
			<?php echo Account::notices( 'perfil_dados' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<form class="evo-form" method="post">
				<input type="hidden" name="evo_action" value="perfil_dados">
				<?php wp_nonce_field( 'evo_perfil_dados', '_evo_nonce' ); ?>
				<label class="evo-field">
					<span><?php esc_html_e( 'Nome e sobrenome', 'evo-connect' ); ?></span>
					<input type="text" name="nome" id="evo-p-nome" autocomplete="name" required value="<?php echo esc_attr( $user->display_name ); ?>">
				</label>
				<label class="evo-field">
					<span><?php esc_html_e( 'Telefone', 'evo-connect' ); ?></span>
					<input type="tel" name="telefone" id="evo-p-telefone" autocomplete="tel" data-evo-mask="telefone" value="<?php echo esc_attr( $telefone ); ?>">
				</label>
				<label class="evo-field">
					<span><?php esc_html_e( 'E-mail', 'evo-connect' ); ?></span>
					<input type="email" id="evo-p-email" value="<?php echo esc_attr( $user->user_email ); ?>" readonly>
					<small><?php esc_html_e( 'Para trocar o e-mail, fale com seu consultor EVO.', 'evo-connect' ); ?></small>
				</label>
				<?php if ( $doc_mask ) : ?>
					<label class="evo-field">
						<span><?php esc_html_e( 'CPF/CNPJ da compra', 'evo-connect' ); ?></span>
						<input type="text" id="evo-p-doc" value="<?php echo esc_attr( $doc_mask ); ?>" readonly>
					</label>
				<?php endif; ?>
				<button type="submit" class="evo-btn evo-btn--primary"><?php esc_html_e( 'Salvar dados', 'evo-connect' ); ?></button>
			</form>
		</section>

		<section class="evo-card-box">
			<h2 class="evo-block-h"><?php esc_html_e( 'Alterar senha', 'evo-connect' ); ?></h2>
			<?php echo Account::notices( 'perfil_senha' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<form class="evo-form" method="post">
				<input type="hidden" name="evo_action" value="perfil_senha">
				<?php wp_nonce_field( 'evo_perfil_senha', '_evo_nonce' ); ?>
				<label class="evo-field">
					<span><?php esc_html_e( 'Senha atual', 'evo-connect' ); ?></span>
					<input type="password" name="atual" id="evo-p-atual" autocomplete="current-password" required>
				</label>
				<label class="evo-field">
					<span><?php esc_html_e( 'Nova senha', 'evo-connect' ); ?></span>
					<input type="password" name="nova" id="evo-p-nova" autocomplete="new-password" minlength="8" required>
					<small><?php esc_html_e( 'Mínimo de 8 caracteres.', 'evo-connect' ); ?></small>
				</label>
				<label class="evo-field">
					<span><?php esc_html_e( 'Repita a nova senha', 'evo-connect' ); ?></span>
					<input type="password" name="nova2" id="evo-p-nova2" autocomplete="new-password" minlength="8" required>
				</label>
				<button type="submit" class="evo-btn evo-btn--primary"><?php esc_html_e( 'Alterar senha', 'evo-connect' ); ?></button>
			</form>
		</section>
	</div>
</div>
