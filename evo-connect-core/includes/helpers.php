<?php
/**
 * Funções utilitárias usadas pelo plugin e pelo tema.
 */

defined( 'ABSPATH' ) || exit;

/** Tipo de conteúdo das aulas. */
const EVO_CPT_AULA        = 'evo_aula';

/** Taxonomias. */
const EVO_TAX_CATEGORIA = 'evo_categoria';
const EVO_TAX_PRODUTO   = 'evo_produto';
const EVO_TAX_REGIAO    = 'evo_regiao';
const EVO_TAX_FORMATO   = 'evo_formato';
const EVO_TAX_PLANO     = 'evo_plano'; // Desativada na v0.3 (plano virou texto livre); mantida para a migração.
const EVO_TAX_PUBLICO   = 'evo_publico';
const EVO_TAX_SERIE     = 'evo_serie';

/**
 * Taxonomias que aparecem como filtro no catálogo, na ordem de exibição.
 *
 * @return array<string,string> slug da taxonomia => rótulo do filtro
 */
function evo_filter_taxonomies(): array {
	return apply_filters( 'evo_connect_filter_taxonomies', array(
		EVO_TAX_PRODUTO   => __( 'Produto', 'evo-connect' ),
		EVO_TAX_REGIAO    => __( 'Região', 'evo-connect' ),
		EVO_TAX_FORMATO   => __( 'Formato', 'evo-connect' ),
		EVO_TAX_CATEGORIA => __( 'Categoria', 'evo-connect' ),
	) );
}

/**
 * Lê um campo de meta da aula.
 */
function evo_aula_meta( int $post_id, string $key, $default = '' ) {
	$value = get_post_meta( $post_id, '_evo_' . $key, true );
	return ( '' === $value || null === $value ) ? $default : $value;
}

/**
 * Duração formatada: "48 min" ou "1 h 12 min".
 */
function evo_format_duration( int $seconds ): string {
	if ( $seconds <= 0 ) {
		return '';
	}
	$minutes = (int) round( $seconds / 60 );
	if ( $minutes < 60 ) {
		return sprintf( '%d min', max( 1, $minutes ) );
	}
	return sprintf( '%d h %02d min', intdiv( $minutes, 60 ), $minutes % 60 );
}

/**
 * Tempo em mm:ss ou h:mm:ss.
 */
function evo_format_clock( int $seconds ): string {
	$h = intdiv( $seconds, 3600 );
	$m = intdiv( $seconds % 3600, 60 );
	$s = $seconds % 60;
	return $h ? sprintf( '%d:%02d:%02d', $h, $m, $s ) : sprintf( '%d:%02d', $m, $s );
}

/**
 * Número no padrão brasileiro, sem zeros inúteis (1,5 / 2 / 0,25).
 */
function evo_format_number( float $n ): string {
	$decimals = ( floor( $n ) == $n ) ? 0 : ( ( floor( $n * 10 ) == $n * 10 ) ? 1 : 2 );
	return number_format( $n, $decimals, ',', '.' );
}

/**
 * Nomes dos termos de uma taxonomia da aula, separados por vírgula.
 */
function evo_term_names( int $post_id, string $taxonomy ): string {
	$terms = get_the_terms( $post_id, $taxonomy );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	return implode( ', ', wp_list_pluck( $terms, 'name' ) );
}

/**
 * Carrega um template do plugin, permitindo sobrescrever pelo tema em
 * /evo-connect/{nome}.php.
 */
function evo_template( string $name, array $args = array() ): void {
	$file = locate_template( 'evo-connect/' . $name . '.php' );
	if ( ! $file ) {
		$file = EVO_CONNECT_DIR . 'templates/' . $name . '.php';
	}
	if ( file_exists( $file ) ) {
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $args, EXTR_SKIP );
		include $file;
	}
}

/**
 * Retorna o HTML de um template como string.
 */
function evo_template_html( string $name, array $args = array() ): string {
	ob_start();
	evo_template( $name, $args );
	return (string) ob_get_clean();
}

/**
 * Ícones SVG (estilo Lucide) usados nos templates.
 */
function evo_icon( string $name, int $size = 16 ): string {
	$paths = array(
		'play'   => '<path d="M7 4v16l13-8z" fill="currentColor" stroke="none"/>',
		'plus'   => '<path d="M12 5v14M5 12h14"/>',
		'check'  => '<path d="M20 6 9 17l-5-5"/>',
		'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'file'   => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/>',
		'lock'   => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'x'      => '<path d="M6 6l12 12M18 6 6 18"/>',
		'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'chevron'=> '<path d="m9 6 6 6-6 6"/>',
	);
	$path = $paths[ $name ] ?? '';
	return sprintf(
		'<svg class="evo-icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>',
		$size,
		$path
	);
}
