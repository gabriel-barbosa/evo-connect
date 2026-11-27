<?php
/**
 * Barra superior: logo, menu, busca, tema claro/escuro e usuário.
 */

defined( 'ABSPATH' ) || exit;

$user = wp_get_current_user();
?>
<header class="evo-top">
	<div class="evo-top-inner">
		<a class="evo-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) . ', ' . __( 'início', 'evo-connect' ) ); ?>">
			<?php
			if ( has_custom_logo() ) {
				echo wp_get_attachment_image( (int) get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'evo-brand-logo', 'alt' => '' ) );
			} else {
				$svg = get_template_directory() . '/assets/img/logo-evo.svg';
				// SVG do próprio tema (arquivo confiável).
				echo '<span class="evo-brand-logo" aria-hidden="true">' . preg_replace( '/<\?xml.*?\?>/', '', (string) file_get_contents( $svg ) ) . '</span>'; // phpcs:ignore
			}
			?>
			<span class="evo-brand-name">
				<b><?php echo esc_html( get_bloginfo( 'name' ) ?: 'Connect' ); ?></b>
				<?php if ( get_bloginfo( 'description' ) ) : ?><small><?php echo esc_html( get_bloginfo( 'description' ) ); ?></small><?php endif; ?>
			</span>
		</a>

		<nav class="evo-nav" aria-label="<?php esc_attr_e( 'Principal', 'evo-connect' ); ?>">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'principal',
				'container'      => false,
				'menu_class'     => 'evo-nav-list',
				'depth'          => 1,
				'fallback_cb'    => 'evo_fallback_menu',
			) );
			?>
		</nav>

		<?php if ( is_user_logged_in() ) : ?>
			<form class="evo-top-search" action="<?php echo esc_url( evo_search_action() ); ?>" method="get" role="search">
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'Buscar aulas', 'evo-connect' ); ?></span>
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
					<input type="search" name="q" value="<?php echo esc_attr( evo_current_query() ); ?>" placeholder="<?php esc_attr_e( 'Buscar aula, produto, tema…', 'evo-connect' ); ?>">
				</label>
			</form>
		<?php endif; ?>

		<button type="button" class="evo-iconbtn" data-evo-theme-toggle aria-label="<?php esc_attr_e( 'Alternar tema claro e escuro', 'evo-connect' ); ?>" title="<?php esc_attr_e( 'Tema claro / escuro', 'evo-connect' ); ?>">
			<svg class="evo-ic-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
			<svg class="evo-ic-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
		</button>

		<?php if ( $user->exists() ) : ?>
			<div class="evo-user">
				<button type="button" class="evo-avatar-btn" data-evo-user-toggle aria-expanded="false" aria-controls="evo-user-menu" title="<?php echo esc_attr( $user->display_name ); ?>">
					<?php echo esc_html( evo_user_initials( $user ) ); ?>
				</button>
				<div class="evo-user-menu" id="evo-user-menu" hidden>
					<div class="evo-user-head">
						<b><?php echo esc_html( $user->display_name ); ?></b>
						<small><?php echo esc_html( $user->user_email ); ?></small>
					</div>
					<nav class="evo-user-menu-nav" aria-label="<?php esc_attr_e( 'Principal', 'evo-connect' ); ?>">
						<?php
						wp_nav_menu( array(
							'theme_location' => 'principal',
							'container'      => false,
							'menu_class'     => 'evo-nav-list',
							'depth'          => 1,
							'fallback_cb'    => 'evo_fallback_menu',
						) );
						?>
					</nav>
					<?php
					$profile_url = apply_filters( 'evo_connect_profile_url', '' );
					if ( $profile_url ) :
						?>
						<a href="<?php echo esc_url( $profile_url ); ?>"><?php esc_html_e( 'Meu perfil', 'evo-connect' ); ?></a>
					<?php endif; ?>
					<?php if ( current_user_can( 'edit_posts' ) ) : ?>
						<a href="<?php echo esc_url( admin_url() ); ?>"><?php esc_html_e( 'Painel', 'evo-connect' ); ?></a>
					<?php endif; ?>
					<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Sair', 'evo-connect' ); ?></a>
				</div>
			</div>
		<?php endif; ?>
	</div>
</header>
