<?php
/** Integração: executar dentro do WordPress com php < tests/cemed-blog.php. */
$root = getenv( 'FAFAR_WP_ROOT' ) ?: '/var/www/html';
if ( ! file_exists( $root . '/wp-load.php' ) ) { echo "SKIP: requer WordPress local.\n"; exit; }
require $root . '/wp-load.php';
if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) { throw new RuntimeException( 'Execute somente em desenvolvimento.' ); }
function cemed_assert( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } }
$ip = '8.8.4.4';
$geo_key = 'fafar_cemed_geo_' . hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
$rate_key = 'fafar_cemed_rate_' . hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
$old_geo = get_transient( $geo_key );
$old_rate = get_option( $rate_key );
$ids = array();
$region = 'SP';
$weekday = '2';
$failure = false;
$marker = 'Teste Cemed ' . wp_generate_uuid4();
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$region, &$failure ) {
	if ( strpos( $url, 'https://ipwho.is/' ) !== 0 ) { return $pre; }
	if ( $failure ) { return new WP_Error( 'timeout', 'Simulado' ); }
	return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'success' => true, 'country_code' => 'BR', 'region_code' => $region ) ), 'headers' => array(), 'cookies' => array() );
}, 10, 3 );
add_filter( 'wp_date', function ( $date, $format ) use ( &$weekday ) { return 'N' === $format ? $weekday : $date; }, 10, 2 );
add_filter( 'wp_die_handler', function () { return function ( $message, $title, $args ) { throw new RuntimeException( $message, (int) $args['response'] ); }; } );
try {
	delete_option( $rate_key ); delete_transient( $geo_key );
	global $wp_query, $wp_the_query;
	$wp_query = new WP_Query( array( 'pagename' => 'criar-post-blog-cemed' ) );
	$_SERVER['REMOTE_ADDR'] = $ip;
	foreach ( array( 'GET', 'POST' ) as $method ) {
		$_SERVER['REQUEST_METHOD'] = $method;
		try { fafar_cemed_blog_access(); throw new RuntimeException( 'Acesso externo permitido' ); }
		catch ( RuntimeException $e ) { cemed_assert( 403 === $e->getCode(), 'Esperado HTTP 403' ); }
	}
	$r = fafar_cemed_blog_submit( $marker, $ip );
	cemed_assert( is_wp_error( $r ) && 'location' === $r->get_error_code(), 'Envio externo deve ser recusado' );
	$region = 'MG'; delete_transient( $geo_key );
	cemed_assert( fafar_cemed_ip_in_minas( $ip ), 'MG deve ser aceita' );
	cemed_assert( 'published' === fafar_cemed_blog_submit( '<p>' . $marker . '</p><script>alert(1)</script>', $ip ), 'Terça deve publicar' );
	$created = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'title' => $marker, 'numberposts' => -1 ) );
	$ids = wp_list_pluck( $created, 'ID' );
	cemed_assert( count( $ids ) === 1 && has_category( 'blog-do-cemed', $ids[0] ), 'Categoria do blog incorreta' );
	cemed_assert( strpos( get_post( $ids[0] )->post_content, '<script' ) === false, 'HTML inseguro salvo' );
	$r = fafar_cemed_blog_submit( $marker, $ip );
	cemed_assert( is_wp_error( $r ) && 'rate' === $r->get_error_code(), 'Segundo envio deve respeitar uma hora' );
	wp_cache_flush(); // O limite deve sobreviver à perda de caches.
	$r = fafar_cemed_blog_submit( $marker, $ip );
	cemed_assert( is_wp_error( $r ) && 'blocked' === $r->get_error_code(), 'Terceira tentativa deve bloquear 24h' );
	$state = get_option( $rate_key );
	cemed_assert( $state['blocked_until'] >= time() + DAY_IN_SECONDS - 2, 'Duração do bloqueio incorreta' );
	delete_option( $rate_key ); $weekday = '3';
	cemed_assert( 'draft' === fafar_cemed_blog_submit( $marker . ' rascunho', $ip ), 'Quarta deve salvar rascunho' );
	$created = get_posts( array( 'post_type' => 'post', 'post_status' => 'draft', 'title' => $marker . ' rascunho', 'numberposts' => -1 ) );
	$ids = array_merge( $ids, wp_list_pluck( $created, 'ID' ) );
	$failure = true; delete_transient( $geo_key );
	cemed_assert( ! fafar_cemed_ip_in_minas( $ip ), 'Falha do provedor deve negar acesso' );
	$question = wp_insert_post( array( 'post_type' => 'cemed_pergunta', 'post_status' => 'draft', 'post_title' => $marker . ' pergunta' ) );
	$ids[] = $question;
	$answer = fafar_cemed_publish_answer( $question, $marker . ' resposta', 'Pergunta de teste', 'Resposta de teste' );
	cemed_assert( ! is_wp_error( $answer ), 'Publicação da resposta falhou' );
	$ids[] = $answer['post_id'];
	cemed_assert( has_category( 'perguntas-e-respostas-cemed', $answer['post_id'] ), 'Resposta sem categoria específica' );
	// A listagem de notícias não pode incluir posts do blog.
	$wp_query = new WP_Query();
	$wp_the_query = $wp_query;
	$wp_query->query( array( 'category_name' => 'cemed', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	cemed_assert( ! in_array( $ids[0], $wp_query->posts, true ), 'Blog vazou na listagem de notícias' );
	cemed_assert( ! in_array( $answer['post_id'], $wp_query->posts, true ), 'Resposta vazou na listagem de notícias' );
	echo "PASS: bloqueio GET/POST externo, falha do provedor, dias, sanitização, limites persistentes e notícias.\n";
} finally {
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
	delete_option( $rate_key ); if ( false !== $old_rate ) { update_option( $rate_key, $old_rate, false ); }
	delete_transient( $geo_key ); if ( false !== $old_geo ) { set_transient( $geo_key, $old_geo, 900 ); }
}
