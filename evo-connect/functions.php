<?php
/**
 * Tema EVO Connect.
 */

defined( 'ABSPATH' ) || exit;

define( 'EVO_THEME_VERSION', '0.3.0' );

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'evo-connect', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'custom-logo', array( 'height' => 88, 'width' => 88, 'flex-width' => true, 'flex-height' => true ) );
	register_nav_menus( array(
		'principal' => __( 'Menu principal (barra azul)', 'evo-connect' ),
		'rodape'    => __( 'Menu do rodapé', 'evo-connect' ),
	) );
} );

/** Largura de conteúdo para embeds. */
$GLOBALS['content_width'] = 1280;

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'evo-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap', array(), null );
	wp_enqueue_style( 'evo-theme', get_template_directory_uri() . '/assets/css/theme.css', array( 'evo-fonts' ), EVO_THEME_VERSION );
	wp_enqueue_script( 'evo-theme', get_template_directory_uri() . '/assets/js/theme.js', array(), EVO_THEME_VERSION, true );
} );

add_filter( 'wp_resource_hints', function ( $urls, $relation ) {
	if ( 'preconnect' === $relation ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}, 10, 2 );

/**
 * Aplica o tema claro/escuro antes da página pintar (evita "piscar").
 * Padrão: claro. A escolha fica salva no navegador.
 */
add_action( 'wp_head', function () {
	?>
	<script>try{var t=localStorage.getItem('evo-theme');document.documentElement.setAttribute('data-theme',t==='dark'?'dark':'light');}catch(e){document.documentElement.setAttribute('data-theme','light');}</script>
	<meta name="theme-color" content="#7E9BD0">
	<?php
}, 1 );

/* -------------------------------------------------------------------------- */
/* Elementor / Elementor Pro                                                  */
/* -------------------------------------------------------------------------- */

/** Registra cabeçalho, rodapé e páginas para o Theme Builder do Elementor Pro. */
add_action( 'elementor/theme/register_locations', function ( $manager ) {
	$manager->register_all_core_location();
} );

/**
 * Exibe uma localização do Elementor Pro se houver template; senão, devolve false.
 */
function evo_theme_location( string $location ): bool {
	return function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( $location );
}

/** A página foi montada no Elementor? */
function evo_is_elementor_page( ?int $post_id = null ): bool {
	$post_id = $post_id ?: get_the_ID();
	return $post_id && did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' )
		&& \Elementor\Plugin::$instance->documents->get( $post_id )
		&& \Elementor\Plugin::$instance->documents->get( $post_id )->is_built_with_elementor();
}

/* -------------------------------------------------------------------------- */
/* Busca                                                                      */
/* -------------------------------------------------------------------------- */

/** A busca padrão do WordPress leva para o catálogo, que entende produto, região e palestrante. */
add_action( 'template_redirect', function () {
	if ( is_search() && ! is_admin() && class_exists( 'EvoConnect\\Settings' ) ) {
		wp_safe_redirect( add_query_arg( 'q', rawurlencode( get_search_query( false ) ), EvoConnect\Settings::catalog_url() ) );
		exit;
	}
} );

/** URL de destino do campo de busca do topo. */
function evo_search_action(): string {
	return class_exists( 'EvoConnect\\Settings' ) ? EvoConnect\Settings::catalog_url() : home_url( '/' );
}

/** Termo buscado atualmente (para manter no campo do topo). */
function evo_current_query(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
}

/* -------------------------------------------------------------------------- */
/* Utilidades de layout                                                       */
/* -------------------------------------------------------------------------- */

/** Iniciais do usuário para o avatar. */
function evo_user_initials( WP_User $user ): string {
	$name  = trim( $user->display_name ?: $user->user_login );
	$parts = preg_split( '/\s+/u', $name );
	$first = mb_substr( $parts[0] ?? '', 0, 1 );
	$last  = count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '';
	return mb_strtoupper( $first . $last );
}

/** Menu padrão quando nenhum menu foi criado em Aparência > Menus. */
function evo_fallback_menu(): void {
	$items = array( home_url( '/' ) => __( 'Início', 'evo-connect' ) );
	if ( class_exists( 'EvoConnect\\Settings' ) ) {
		$items[ EvoConnect\Settings::catalog_url() ] = __( 'Aulas', 'evo-connect' );
	}
	echo '<ul class="evo-nav-list">';
	foreach ( $items as $url => $label ) {
		$current = untrailingslashit( $url ) === untrailingslashit( home_url( add_query_arg( array() ) ) );
		printf( '<li class="%s"><a href="%s">%s</a></li>', $current ? 'current-menu-item' : '', esc_url( $url ), esc_html( $label ) );
	}
	echo '</ul>';
}

/** Classe no body quando a página é montada no Elementor (sem container do tema). */
add_filter( 'body_class', function ( $classes ) {
	if ( is_singular() && evo_is_elementor_page() ) {
		$classes[] = 'evo-elementor-page';
	}
	return $classes;
} );

/** Avisa no painel se o plugin não estiver ativo. */
add_action( 'admin_notices', function () {
	if ( ! class_exists( 'EvoConnect\\Settings' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'O tema EVO Connect precisa do plugin EVO Connect Core ativo.', 'evo-connect' ) . '</p></div>';
	}
} );
