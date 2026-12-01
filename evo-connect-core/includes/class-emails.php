<?php
/**
 * E-mails da plataforma com a identidade EVO.
 *
 * Para os e-mails chegarem (e não caírem no spam), configure o envio por SMTP
 * no servidor, por exemplo com o plugin "WP Mail SMTP" ou o add-on de e-mail
 * do Cloudways.
 */

namespace EvoConnect;

defined( 'ABSPATH' ) || exit;

class Emails {

	/**
	 * @param string[] $paragraphs
	 */
	public static function send( string $to, string $subject, string $heading, array $paragraphs, string $button = '', string $url = '' ): bool {
		$html = self::render( $heading, $paragraphs, $button, $url );
		$text = $heading . "\n\n" . implode( "\n\n", $paragraphs ) . ( $url ? "\n\n" . $button . ': ' . $url : '' );

		$set_alt = function ( $phpmailer ) use ( $text ) {
			$phpmailer->AltBody = $text; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		};
		add_action( 'phpmailer_init', $set_alt );
		$sent = wp_mail( $to, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
		remove_action( 'phpmailer_init', $set_alt );
		return (bool) $sent;
	}

	private static function render( string $heading, array $paragraphs, string $button, string $url ): string {
		$p = '';
		foreach ( $paragraphs as $para ) {
			$p .= '<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#3a4a63">' . esc_html( $para ) . '</p>';
		}
		$btn = $url ? sprintf(
			'<p style="margin:24px 0 8px"><a href="%s" style="display:inline-block;background:#14213A;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:13px 24px;border-radius:999px">%s</a></p><p style="margin:12px 0 0;font-size:12px;color:#5B6A82;word-break:break-all">%s<br>%s</p>',
			esc_url( $url ),
			esc_html( $button ),
			esc_html__( 'Se o botão não funcionar, copie e cole este endereço no navegador:', 'evo-connect' ),
			esc_html( $url )
		) : '';

		return '<!doctype html><html lang="pt-BR"><body style="margin:0;background:#F3F6FB;font-family:Inter,Segoe UI,Helvetica,Arial,sans-serif">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F6FB;padding:32px 12px"><tr><td align="center">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #DAE1EC">'
			. '<tr><td style="background:#7E9BD0;padding:18px 28px;color:#12203A;font-weight:800;font-size:18px">EVO Connect</td></tr>'
			. '<tr><td style="padding:28px">'
			. '<h1 style="margin:0 0 16px;font-size:20px;color:#14213A">' . esc_html( $heading ) . '</h1>'
			. $p . $btn
			. '</td></tr>'
			. '<tr><td style="padding:16px 28px;background:#EBF0F7;font-size:12px;color:#5B6A82">'
			. esc_html__( 'EVO Pharma · Conteúdo destinado exclusivamente a profissionais de saúde habilitados.', 'evo-connect' )
			. '</td></tr></table></td></tr></table></body></html>';
	}
}
