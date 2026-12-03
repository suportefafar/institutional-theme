<?php
/** Formulário público de envio ao blog do Cemed. */
$result = null;
$title = '';
$content = '';
if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['fafar_cemed_blog_submit'] ) ) {
	$nonce = isset( $_POST['_wpnonce'] ) && is_scalar( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	$title = isset( $_POST['cemed_blog_title'] ) && is_scalar( $_POST['cemed_blog_title'] ) ? wp_unslash( $_POST['cemed_blog_title'] ) : '';
	$content = isset( $_POST['cemed_blog_content'] ) && is_scalar( $_POST['cemed_blog_content'] ) ? wp_unslash( $_POST['cemed_blog_content'] ) : '';
	if ( ! wp_verify_nonce( $nonce, 'fafar_cemed_blog_submit' ) ) { $result = new WP_Error( 'nonce', 'Sua sessão expirou. Recarregue a página e tente novamente.' ); }
	else { $result = fafar_cemed_blog_submit( $title, $content, fafar_cemed_visitor_ip() ); }
	if ( ! is_wp_error( $result ) ) { $title = ''; $content = ''; }
}
get_header();
?>
<header class="entry-header"><h1 class="entry-title">Criar post para o Blog do Cemed</h1></header>
<?php if ( is_wp_error( $result ) ) : ?><p class="fafar-cemed-message is-error" role="alert"><?php echo esc_html( $result->get_error_message() ); ?></p>
<?php elseif ( 'published' === $result ) : ?><p class="fafar-cemed-message is-success" role="status">Seu post foi publicado.</p>
<?php elseif ( 'draft' === $result ) : ?><p class="fafar-cemed-message is-success" role="status">Seu post foi salvo para revisão.</p><?php endif; ?>
<form method="post">
	<?php wp_nonce_field( 'fafar_cemed_blog_submit' ); ?>
	<p><label for="cemed_blog_title">Título do post</label><br><input type="text" id="cemed_blog_title" name="cemed_blog_title" value="<?php echo esc_attr( $title ); ?>" required></p>
	<label for="cemed_blog_content">Conteúdo do post</label>
	<?php wp_editor( $content, 'cemed_blog_content', array( 'media_buttons' => false, 'textarea_rows' => 14, 'teeny' => true ) ); ?>
	<p style="margin-top:var(--space-4)"><button class="ffds-btn ffds-btn-primary" type="submit" name="fafar_cemed_blog_submit" value="1">Enviar post</button></p>
</form>
<?php get_footer();
