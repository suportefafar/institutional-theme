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

add_filter( 'nav_menu_item_title', function ( $title ) { return preg_replace( '/\bCEMED\b/u', 'Cemed', $title ); } );
add_filter( 'the_title', function ( $title ) { return preg_replace( '/\bCEMED\b/u', 'Cemed', $title ); } );

add_action( 'init', 'fafar_cemed_setup_publications', 30 );
function fafar_cemed_setup_publications() {
	global $wpdb;
	if ( ! wp_next_scheduled( 'fafar_cemed_blog_cleanup' ) ) { wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'fafar_cemed_blog_cleanup' ); }
	if ( get_option( 'fafar_cemed_publications_v3' ) ) { return; }
	if ( '1' !== (string) $wpdb->get_var( "SELECT GET_LOCK('fafar_cemed_setup_publications', 5)" ) ) { return; }
	try {
	wp_cache_delete( 'fafar_cemed_publications_v3', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	if ( get_option( 'fafar_cemed_publications_v3' ) ) { return; }
	$blog = fafar_cemed_content_category( 'blog-do-cemed', 'Blog do Cemed' );
	$answers = fafar_cemed_content_category( 'perguntas-e-respostas-cemed', 'Perguntas e Respostas' );
	if ( ! $blog || ! $answers ) { return; }
	$pages = array( 'blog-cemed' => 'Blog do Cemed', 'cemed-perguntas-e-respostas' => 'Perguntas e Respostas', 'criar-post-blog-cemed' => 'Criar post para o Blog do Cemed' );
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
	foreach ( array( 'blog-cemed' => 'Blog do Cemed', 'cemed-perguntas-e-respostas' => 'Perguntas e Respostas' ) as $slug => $title ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		$found = false;
		foreach ( $items as $item ) {
			if ( 'page' !== $item->object || (int) $item->object_id !== (int) $page->ID ) { continue; }
			if ( $found ) { if ( ! wp_delete_post( $item->ID, true ) ) { return; } }
			$found = true;
		}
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
	update_option( 'fafar_cemed_publications_v3', 1, false );
	} finally { $wpdb->get_var( "SELECT RELEASE_LOCK('fafar_cemed_setup_publications')" ); }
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
	return filter_var( $remote, FILTER_VALIDATE_IP ) ? inet_ntop( inet_pton( $remote ) ) : '';
}

/** Retorna país e estado confirmados, ou false quando a localização é desconhecida. */
function fafar_cemed_ip_location( $ip ) {
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) { return false; }
	$key = 'fafar_cemed_geo_v2_' . hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	$cached = get_transient( $key );
	if ( is_array( $cached ) && isset( $cached['country'], $cached['region'] ) ) { return $cached; }
	$response = wp_remote_get( 'https://ipwho.is/' . rawurlencode( $ip ), array( 'timeout' => 5, 'redirection' => 0 ) );
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) { return false; }
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $data ) || true !== ( $data['success'] ?? false ) ) { return false; }
	$country = $data['country_code'] ?? '';
	$region = $data['region_code'] ?? '';
	if ( ! is_string( $country ) || ! preg_match( '/^[A-Z]{2}$/D', $country ) || ! is_string( $region ) ) { return false; }
	$location = array( 'country' => $country, 'region' => $region );
	set_transient( $key, $location, 15 * MINUTE_IN_SECONDS );
	return $location;
}

add_action( 'template_redirect', 'fafar_cemed_blog_access', 0 );
function fafar_cemed_blog_access() {
	if ( ! is_page( 'criar-post-blog-cemed' ) ) { return; }
	nocache_headers();
	$location = fafar_cemed_ip_location( fafar_cemed_visitor_ip() );
	if ( ! $location || 'BR' !== $location['country'] ) {
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}
}

/** Notifica a equipe sobre rascunhos, com novas tentativas em caso de falha. */
add_action( 'fafar_cemed_blog_retry_draft_notification', 'fafar_cemed_blog_notify_draft' );
function fafar_cemed_blog_notify_draft( $post_id ) {
	$post = get_post( $post_id );
	$reasons = get_post_meta( $post_id, '_cemed_blog_draft_reasons', true );
	if ( ! $post || 'post' !== $post->post_type || 'draft' !== $post->post_status || ! is_array( $reasons ) || ! $reasons ) { return; }
	$state = get_post_meta( $post_id, '_cemed_blog_draft_notification', true );
	$state = is_array( $state ) ? $state : array();
	if ( 'sent' === ( $state['status'] ?? '' ) ) { return; }
	if ( ! fafar_cemed_email_delivery_enabled() ) {
		update_post_meta( $post_id, '_cemed_blog_draft_notification', array( 'status' => 'suppressed_non_production', 'updated_at' => current_time( 'mysql' ) ) );
		return;
	}
	$items = '';
	foreach ( $reasons as $reason ) { $items .= '<li>' . esc_html( $reason ) . '</li>'; }
	$body = '<p>Um post enviado ao Blog do Cemed foi salvo como rascunho e precisa de revisão.</p><p><strong>Título:</strong> ' . esc_html( $post->post_title ) . '</p><p><strong>Motivos:</strong></p><ul>' . $items . '</ul><p><a href="' . esc_url( admin_url( 'post.php?post=' . absint( $post_id ) . '&action=edit' ) ) . '">Revisar o rascunho</a></p>';
	$sent = wp_mail( 'cemed.ufmg@gmail.com', 'Cemed/UFMG — post aguardando revisão', $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
	$attempts = absint( $state['attempts'] ?? 0 ) + 1;
	update_post_meta( $post_id, '_cemed_blog_draft_notification', array( 'status' => $sent ? 'sent' : 'failed', 'attempts' => $attempts, 'updated_at' => current_time( 'mysql' ) ) );
	if ( $sent ) { return; }
	error_log( sprintf( '[Cemed] Email delivery failed for blog draft #%d.', absint( $post_id ) ) );
	if ( $attempts < 5 && ! wp_next_scheduled( 'fafar_cemed_blog_retry_draft_notification', array( absint( $post_id ) ) ) ) {
		$delays = array( 5 * MINUTE_IN_SECONDS, 15 * MINUTE_IN_SECONDS, HOUR_IN_SECONDS, 4 * HOUR_IN_SECONDS );
		wp_schedule_single_event( time() + $delays[ $attempts - 1 ], 'fafar_cemed_blog_retry_draft_notification', array( absint( $post_id ) ) );
	}
}

/** Reserva a tentativa sob bloqueio do banco, inclusive as recusadas pelo limite de uma hora. */
function fafar_cemed_blog_submit( $title, $content, $ip ) {
	global $wpdb;
	if ( ! $ip ) { return new WP_Error( 'ip', 'Não foi possível identificar sua conexão. Tente novamente mais tarde.' ); }
	$location = fafar_cemed_ip_location( $ip );
	if ( ! $location || 'BR' !== $location['country'] ) { return new WP_Error( 'location', 'Não foi possível enviar o post.' ); }
	$hash = hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	$key = 'fafar_cemed_rate_' . $hash;
	$lock = 'cemed_' . substr( $hash, 0, 40 );
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) { return new WP_Error( 'busy', 'Tente novamente em instantes.' ); }
	try {
		$now = time();
		// Releitura após adquirir o lock, sem estado antigo do cache de outra requisição.
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		$state = get_option( $key );
		$state = is_array( $state ) ? $state : array();
		if ( ( $state['expires_at'] ?? 0 ) <= $now ) { $state = array(); }
		$state['expires_at'] = $now + DAY_IN_SECONDS;
		if ( ( $state['blocked_until'] ?? 0 ) > $now ) { return new WP_Error( 'blocked', 'Limite de tentativas excedido. Tente novamente após 24 horas.' ); }
		$attempts = array_values( array_filter( (array) ( $state['attempts'] ?? array() ), function ( $time ) use ( $now ) { return $time > $now - 600; } ) );
		$attempts[] = $now;
		$state['attempts'] = $attempts;
		if ( count( $attempts ) > 2 ) {
			$state['blocked_until'] = $now + DAY_IN_SECONDS;
			update_option( $key, $state, false );
			return new WP_Error( 'blocked', 'Limite de tentativas excedido. Tente novamente após 24 horas.' );
		}
		if ( ( $state['last_post'] ?? 0 ) > $now - HOUR_IN_SECONDS ) {
			update_option( $key, $state, false );
			return new WP_Error( 'rate', 'É permitido enviar um post por hora.' );
		}
		$title = sanitize_text_field( $title );
		if ( '' === $title ) { update_option( $key, $state, false ); return new WP_Error( 'empty_title', 'Escreva o título do post.' ); }
		$plain = trim( wp_strip_all_tags( $content ) );
		if ( '' === $plain ) { update_option( $key, $state, false ); return new WP_Error( 'empty', 'Escreva o conteúdo do post.' ); }
		$category = fafar_cemed_content_category( 'blog-do-cemed', 'Blog do Cemed' );
		$cemed = get_term_by( 'slug', 'cemed', 'category' );
		if ( ! $category || ! $cemed ) { return new WP_Error( 'category', 'Não foi possível preparar o blog.' ); }
		$weekday = (int) wp_date( 'N', $now, new DateTimeZone( 'America/Sao_Paulo' ) );
		$publish = 'MG' === $location['region'] && in_array( $weekday, array( 2, 4 ), true );
		$post_id = wp_insert_post( wp_slash( array( 'post_type' => 'post', 'post_status' => $publish ? 'publish' : 'draft', 'post_title' => $title, 'post_content' => wp_kses_post( $content ), 'post_author' => 0, 'post_category' => array( $cemed->term_id, $category ) ) ), true );
		if ( is_wp_error( $post_id ) || ! $post_id ) { return new WP_Error( 'save', 'Não foi possível enviar o post. Tente novamente.' ); }
		if ( ! $publish ) {
			$reasons = array();
			if ( 'MG' !== $location['region'] ) { $reasons[] = $location['region'] ? 'A conexão não foi identificada em Minas Gerais.' : 'Não foi possível identificar o estado da conexão como Minas Gerais.'; }
			if ( ! in_array( $weekday, array( 2, 4 ), true ) ) { $reasons[] = 'O envio ocorreu fora de terça e quinta-feira, no horário de São Paulo.'; }
			update_post_meta( $post_id, '_cemed_blog_draft_reasons', $reasons );
		}
		$state['last_post'] = $now;
		update_option( $key, $state, false );
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}
	if ( ! $publish ) { fafar_cemed_blog_notify_draft( $post_id ); }
	return $publish ? 'published' : 'draft';
}

/** Remove somente os registros de limite vencidos, sem guardar o IP original. */
add_action( 'fafar_cemed_blog_cleanup', 'fafar_cemed_blog_cleanup' );
function fafar_cemed_blog_cleanup() {
	global $wpdb;
	$cursor = 0;
	do {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_id, option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s AND option_id > %d ORDER BY option_id LIMIT 200", $wpdb->esc_like( 'fafar_cemed_rate_' ) . '%', $cursor ) );
		foreach ( $rows as $row ) {
			$cursor = (int) $row->option_id;
			$state = maybe_unserialize( $row->option_value );
			if ( ! is_array( $state ) || ( $state['expires_at'] ?? 0 ) > time() ) { continue; }
			$lock = 'cemed_' . substr( substr( $row->option_name, strlen( 'fafar_cemed_rate_' ) ), 0, 40 );
			if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock ) ) ) { continue; }
			try {
				wp_cache_delete( $row->option_name, 'options' );
				$state = get_option( $row->option_name );
				if ( is_array( $state ) && ( $state['expires_at'] ?? 0 ) <= time() ) { delete_option( $row->option_name ); }
			} finally { $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) ); }
		}
	} while ( count( $rows ) === 200 );
}
