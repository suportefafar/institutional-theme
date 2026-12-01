<?php
/** Listagens e submissões do blog do Cemed. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function fafar_cemed_content_category( $slug, $name ) {
	$term = get_term_by( 'slug', $slug, 'category' );
	if ( ! $term ) {
		$parent = get_term_by( 'slug', 'cemed', 'category' );
		$created = wp_insert_term( $name, 'category', array( 'slug' => $slug, 'parent' => $parent ? $parent->term_id : 0 ) );
		if ( is_wp_error( $created ) ) { return 0; }
		return (int) $created['term_id'];
	}
	return (int) $term->term_id;
}

add_action( 'init', 'fafar_cemed_setup_publications', 30 );
function fafar_cemed_setup_publications() {
	if ( get_option( 'fafar_cemed_publications_v2' ) ) { return; }
	$blog = fafar_cemed_content_category( 'blog-do-cemed', 'Blog do CEMED' );
	$answers = fafar_cemed_content_category( 'perguntas-e-respostas-cemed', 'Perguntas e Respostas' );
	if ( ! $blog || ! $answers ) { return; }
	$pages = array( 'blog-cemed' => 'Blog do CEMED', 'cemed-perguntas-e-respostas' => 'Perguntas e Respostas', 'criar-post-blog-cemed' => 'Criar post para o Blog do CEMED' );
	foreach ( $pages as $slug => $title ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( ! $page ) {
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title ), true );
			if ( is_wp_error( $id ) || ! $id ) { return; }
		}
	}
	$menu = wp_get_nav_menu_object( 'cemed' );
	if ( ! $menu ) { return; }
	$items = (array) wp_get_nav_menu_items( $menu->term_id );
	foreach ( array( 'blog-cemed' => 'Blog do CEMED', 'cemed-perguntas-e-respostas' => 'Perguntas e Respostas' ) as $slug => $title ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		$found = false;
		foreach ( $items as $item ) { if ( 'page' === $item->object && (int) $item->object_id === (int) $page->ID ) { $found = true; break; } }
		if ( ! $found ) {
			$result = wp_update_nav_menu_item( $menu->term_id, 0, array( 'menu-item-title' => $title, 'menu-item-object' => 'page', 'menu-item-object-id' => $page->ID, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
			if ( is_wp_error( $result ) || ! $result ) { return; }
		}
	}
	// Classifica as respostas já publicadas sem alterar as demais categorias.
	$posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_cemed_question_id', 'suppress_filters' => false ) );
	foreach ( $posts as $post_id ) {
		if ( is_wp_error( wp_set_post_terms( $post_id, array( $answers ), 'category', true ) ) ) { return; }
	}
	update_option( 'fafar_cemed_publications_v2', 1, false );
}

add_action( 'pre_get_posts', 'fafar_cemed_news_exclusions' );
function fafar_cemed_news_exclusions( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_category( 'cemed' ) ) { return; }
	$excluded = array();
	foreach ( array( 'blog-do-cemed', 'perguntas-e-respostas-cemed' ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( $term ) { $excluded[] = (int) $term->term_id; }
	}
	if ( $excluded ) { $query->set( 'category__not_in', array_unique( array_merge( (array) $query->get( 'category__not_in' ), $excluded ) ) ); }
}

/** Considera o cabeçalho somente quando enviado pelo proxy conhecido do Docker. */
function fafar_cemed_visitor_ip() {
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$proxy = gethostbynamel( 'reverse-proxy' );
	if ( is_array( $proxy ) && in_array( $remote, $proxy, true ) && ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
		$chain = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
		$remote = trim( end( $chain ) );
	}
	return filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '';
}

function fafar_cemed_ip_in_minas( $ip ) {
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) { return false; }
	$response = wp_remote_get( 'https://ipwho.is/' . rawurlencode( $ip ), array( 'timeout' => 5, 'redirection' => 0 ) );
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) { return false; }
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	return is_array( $data ) && ! empty( $data['success'] ) && 'BR' === ( $data['country_code'] ?? '' ) && 'MG' === ( $data['region_code'] ?? '' );
}

/** Reserva a tentativa sob bloqueio do banco, inclusive as recusadas pelo limite de uma hora. */
function fafar_cemed_blog_submit( $content, $ip ) {
	global $wpdb;
	if ( ! $ip ) { return new WP_Error( 'ip', 'Não foi possível identificar sua conexão. Tente novamente mais tarde.' ); }
	$hash = hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	$key = 'fafar_cemed_rate_' . $hash;
	$lock = 'cemed_' . substr( $hash, 0, 40 );
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) { return new WP_Error( 'busy', 'Tente novamente em instantes.' ); }
	try {
		$now = time();
		$state = get_transient( $key );
		$state = is_array( $state ) ? $state : array();
		if ( ( $state['blocked_until'] ?? 0 ) > $now ) { return new WP_Error( 'blocked', 'Limite de tentativas excedido. Tente novamente após 24 horas.' ); }
		$attempts = array_values( array_filter( (array) ( $state['attempts'] ?? array() ), function ( $time ) use ( $now ) { return $time > $now - 600; } ) );
		$attempts[] = $now;
		$state['attempts'] = $attempts;
		if ( count( $attempts ) > 2 ) {
			$state['blocked_until'] = $now + DAY_IN_SECONDS;
			set_transient( $key, $state, DAY_IN_SECONDS );
			return new WP_Error( 'blocked', 'Limite de tentativas excedido. Tente novamente após 24 horas.' );
		}
		if ( ( $state['last_post'] ?? 0 ) > $now - HOUR_IN_SECONDS ) {
			set_transient( $key, $state, DAY_IN_SECONDS );
			return new WP_Error( 'rate', 'É permitido enviar um post por hora.' );
		}
		$plain = trim( wp_strip_all_tags( $content ) );
		if ( '' === $plain ) { set_transient( $key, $state, DAY_IN_SECONDS ); return new WP_Error( 'empty', 'Escreva o conteúdo do post.' ); }
		$category = fafar_cemed_content_category( 'blog-do-cemed', 'Blog do CEMED' );
		$cemed = get_term_by( 'slug', 'cemed', 'category' );
		if ( ! $category || ! $cemed ) { return new WP_Error( 'category', 'Não foi possível preparar o blog.' ); }
		$weekday = (int) wp_date( 'N', $now, new DateTimeZone( 'America/Sao_Paulo' ) );
		$publish = in_array( $weekday, array( 2, 4 ), true ) && fafar_cemed_ip_in_minas( $ip );
		$post_id = wp_insert_post( wp_slash( array( 'post_type' => 'post', 'post_status' => $publish ? 'publish' : 'draft', 'post_title' => wp_trim_words( $plain, 12, '…' ), 'post_content' => wp_kses_post( $content ), 'post_author' => 0, 'post_category' => array( $cemed->term_id, $category ) ) ), true );
		if ( is_wp_error( $post_id ) || ! $post_id ) { return new WP_Error( 'save', 'Não foi possível enviar o post. Tente novamente.' ); }
		$state['last_post'] = $now;
		set_transient( $key, $state, DAY_IN_SECONDS );
		return $publish ? 'published' : 'draft';
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}
}
