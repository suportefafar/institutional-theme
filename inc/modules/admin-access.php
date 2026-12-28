<?php
/** Restrições de acesso aos cadastros e ao conteúdo administrativo do Cemed. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_filter( 'user_has_cap', 'fafar_program_admin_capabilities', 100, 4 );
function fafar_program_admin_capabilities( $allcaps, $caps, $args, $user ) {
	$is_administrator = in_array( 'administrator', (array) $user->roles, true );
	foreach ( array( 'ppgcf', 'ppgca', 'ppgmaf', 'ppgact' ) as $program ) {
		$allowed = $is_administrator || in_array( $user->user_login, array( 'admin', 'root', $program ), true );
		foreach ( array( 'edit', 'edit_others', 'publish', 'read_private', 'delete', 'delete_private', 'delete_published', 'delete_others', 'edit_private', 'edit_published' ) as $operation ) {
			$allcaps[ $operation . '_' . $program . '_candidatos' ] = $allowed;
		}
	}
	// A área de candidatos e seus documentos são acessíveis a usuários autenticados.
	$allcaps['view_ppgmaf_candidates'] = ! empty( $user->ID );
	$allcaps['manage_ppgmaf_applications'] = $is_administrator || in_array( $user->user_login, array( 'admin', 'root', 'ppgmaf' ), true );
	return $allcaps;
}

/** A listagem aceita conteúdo próprio ou associado à categoria Cemed e suas subcategorias. */
function fafar_cemed_admin_category_ids() {
	$term = get_term_by( 'slug', 'cemed', 'category' );
	if ( ! $term ) { $term = get_term_by( 'name', 'Cemed', 'category' ); }
	if ( ! $term || is_wp_error( $term ) ) { return array(); }
	$children = get_term_children( $term->term_id, 'category' );
	return array_map( 'intval', array_merge( array( $term->term_id ), is_wp_error( $children ) ? array() : $children ) );
}

add_action( 'pre_get_posts', 'fafar_cemed_restrict_admin_query' );
function fafar_cemed_restrict_admin_query( $query ) {
	global $pagenow;
	$user = wp_get_current_user();
	if ( 'cemed' !== $user->user_login || ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() ) { return; }
	$type = $query->get( 'post_type' ) ?: 'post';
	if ( ! in_array( $type, array( 'post', 'page' ), true ) ) { return; }
	// A tabela do WordPress adiciona automaticamente o autor para quem não pode editar posts de terceiros.
	if ( empty( $_REQUEST['author'] ) && (int) $query->get( 'author' ) === (int) $user->ID ) { $query->set( 'author', '' ); }
	$query->set( 'fafar_cemed_restrict_content', true );
}

add_filter( 'rest_post_query', 'fafar_cemed_restrict_rest_query' );
add_filter( 'rest_page_query', 'fafar_cemed_restrict_rest_query' );
function fafar_cemed_restrict_rest_query( $args ) {
	if ( 'cemed' === wp_get_current_user()->user_login ) { $args['fafar_cemed_restrict_content'] = true; }
	return $args;
}

add_filter( 'posts_where', 'fafar_cemed_restrict_content_where', 10, 2 );
function fafar_cemed_restrict_content_where( $where, $query ) {
	if ( ! $query->get( 'fafar_cemed_restrict_content' ) ) { return $where; }
	global $wpdb;
	$ids = fafar_cemed_admin_category_ids();
	$category = $ids ? " OR EXISTS (SELECT 1 FROM {$wpdb->term_relationships} AS cemed_rel INNER JOIN {$wpdb->term_taxonomy} AS cemed_tax ON cemed_tax.term_taxonomy_id = cemed_rel.term_taxonomy_id WHERE cemed_rel.object_id = {$wpdb->posts}.ID AND cemed_tax.taxonomy = 'category' AND cemed_tax.term_id IN (" . implode( ',', $ids ) . '))' : '';
	return $where . $wpdb->prepare( " AND ({$wpdb->posts}.post_author = %d", get_current_user_id() ) . $category . ')';
}

add_filter( 'map_meta_cap', 'fafar_cemed_restrict_content_capabilities', 100, 4 );
function fafar_cemed_restrict_content_capabilities( $caps, $cap, $user_id, $args ) {
	if ( ! in_array( $cap, array( 'edit_post', 'edit_page', 'delete_post', 'delete_page' ), true ) || empty( $args[0] ) ) { return $caps; }
	$user = get_userdata( $user_id );
	if ( ! $user || 'cemed' !== $user->user_login ) { return $caps; }
	$post = get_post( $args[0] );
	if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || (int) $post->post_author === (int) $user_id ) { return $caps; }
	$categories = fafar_cemed_admin_category_ids();
	if ( $categories && has_term( $categories, 'category', $post ) ) { return $caps; }
	return array( 'do_not_allow' );
}
