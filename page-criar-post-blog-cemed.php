<?php
/** Formulário público de envio ao blog do Cemed. */
$result = null;
$content = '';
if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['fafar_cemed_blog_submit'] ) ) {
	$nonce = isset( $_POST['_wpnonce'] ) && is_scalar( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	$content = isset( $_POST['cemed_blog_content'] ) && is_scalar( $_POST['cemed_blog_content'] ) ? wp_unslash( $_POST['cemed_blog_content'] ) : '';
	if ( ! wp_verify_nonce( $nonce, 'fafar_cemed_blog_submit' ) ) { $result = new WP_Error( 'nonce', 'Sua sessão expirou. Recarregue a página e tente novamente.' ); }
	else { $result = fafar_cemed_blog_submit( $content, fafar_cemed_visitor_ip() ); }
	if ( ! is_wp_error( $result ) ) { $content = ''; }
}
get_header();
?>
<header class="entry-header"><h1 class="entry-title">Criar post para o Blog do CEMED</h1></header>
<p>O acesso é permitido somente para conexões identificadas em Minas Gerais. Os posts enviados às terças e quintas-feiras são publicados; nos outros dias, ficam como rascunho para revisão. É permitido um envio por hora; mais de duas tentativas em dez minutos bloqueiam novos envios por 24 horas. O endereço IP é usado para aplicar esses limites e enviado ao serviço ipwho.is para consultar a localização aproximada.</p>
<?php if ( is_wp_error( $result ) ) : ?><p class="fafar-cemed-message is-error" role="alert"><?php echo esc_html( $result->get_error_message() ); ?></p>
<?php elseif ( 'published' === $result ) : ?><p class="fafar-cemed-message is-success" role="status">Seu post foi publicado.</p>
<?php elseif ( 'draft' === $result ) : ?><p class="fafar-cemed-message is-success" role="status">Seu post foi salvo para revisão.</p><?php endif; ?>
<form method="post">
	<?php wp_nonce_field( 'fafar_cemed_blog_submit' ); ?>
	<label for="cemed_blog_content">Conteúdo do post</label>
	<?php wp_editor( $content, 'cemed_blog_content', array( 'media_buttons' => false, 'textarea_rows' => 14, 'teeny' => true ) ); ?>
	<p><button class="ffds-btn" type="submit" name="fafar_cemed_blog_submit" value="1">Enviar post</button></p>
</form>
<?php get_footer();
