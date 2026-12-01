<?php
/** Lista pública de posts de uma das categorias do Cemed. */
$cemed_slug = is_page( 'blog-cemed' ) ? 'blog-do-cemed' : 'perguntas-e-respostas-cemed';
$paged = isset( $_GET['pagina'] ) && is_scalar( $_GET['pagina'] ) ? max( 1, absint( $_GET['pagina'] ) ) : 1;
$cemed_posts = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'tax_query' => array( array( 'taxonomy' => 'category', 'field' => 'slug', 'terms' => array( $cemed_slug ), 'include_children' => false ) ), 'posts_per_page' => get_option( 'posts_per_page' ), 'paged' => $paged ) );
get_header();
?>
<header class="entry-header"><h1 class="entry-title"><?php echo esc_html( get_the_title( get_queried_object_id() ) ); ?></h1></header>
<?php if ( 'blog-do-cemed' === $cemed_slug ) : ?><p><a href="<?php echo esc_url( home_url( '/criar-post-blog-cemed/' ) ); ?>">Escrever para o Blog do Cemed</a></p><?php endif; ?>
<?php if ( $cemed_posts->have_posts() ) : ?>
	<div class="post-list"><?php while ( $cemed_posts->have_posts() ) { $cemed_posts->the_post(); get_template_part( 'template-parts/content', 'card' ); } ?></div>
	<?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'pagina', '%#%', get_permalink( get_queried_object_id() ) ), 'format' => '', 'current' => $paged, 'total' => $cemed_posts->max_num_pages, 'prev_text' => '← Anterior', 'next_text' => 'Próxima →' ) ) ); ?>
<?php else : ?><div class="empty-state ffds-card"><p>Ainda não há posts nesta página.</p></div><?php endif; ?>
<?php wp_reset_postdata(); get_footer();
