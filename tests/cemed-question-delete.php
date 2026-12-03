<?php
/** Verifica a exclusão restrita da pergunta e a preservação do post público. */
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
class WP_Error { public $code; function __construct( $code, $message ) { $this->code = $code; } }
class TestRedirect extends RuntimeException { public $url; function __construct( $url ) { $this->url = $url; } }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function absint( $value ) { return abs( (int) $value ); }
function wp_unslash( $value ) { return $value; }
function is_admin() { return $GLOBALS['admin_screen']; }
function is_user_logged_in() { return true; }
function current_user_can( $cap ) { return 'manage_options' === $cap && $GLOBALS['administrator']; }
function get_post( $id ) { return $GLOBALS['posts'][$id] ?? null; }
function wp_verify_nonce( $nonce, $action ) { return 'valid' === $nonce && 'fafar_cemed_delete_question_10' === $action; }
function wp_trash_post( $id ) { $GLOBALS['trashed'][] = $id; return $GLOBALS['posts'][$id] ?? false; }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function sanitize_text_field( $value ) { return $value; }
function add_query_arg( $args, $url ) { return $url . ( strpos( $url, '?' ) === false ? '?' : '&' ) . http_build_query( $args ); }
function remove_query_arg( $keys, $url ) { $parts = parse_url( $url ); parse_str( $parts['query'] ?? '', $query ); foreach ( $keys as $key ) { unset( $query[$key] ); } return $parts['scheme'] . '://' . $parts['host'] . $parts['path'] . ( $query ? '?' . http_build_query( $query ) : '' ); }
function wp_create_nonce( $action ) { return 'confirmation'; }
function wp_safe_redirect( $url, $status ) { if ( 303 !== $status ) { throw new RuntimeException( 'Redirecionamento incorreto' ); } throw new TestRedirect( $url ); }
function check_delete( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } }
require dirname( __DIR__ ) . '/inc/modules/cemed.php';
$GLOBALS['posts'] = array( 10 => (object) array( 'post_type' => 'cemed_pergunta', 'post_status' => 'publish' ), 20 => (object) array( 'post_type' => 'post', 'post_status' => 'publish' ) );
$GLOBALS['admin_screen'] = true;
$GLOBALS['administrator'] = false;
$GLOBALS['trashed'] = array();
$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET = array( 'pergunta' => '10', 'pagina' => '2' );
$_POST = array( 'fafar_cemed_manage_action' => 'delete_question', 'cemed_question_id' => '10', 'fafar_cemed_delete_question_nonce' => 'valid' );
check_delete( 'forbidden' === fafar_cemed_delete_question()->code && ! $GLOBALS['trashed'], 'Usuário sem permissão conseguiu excluir.' );
$GLOBALS['administrator'] = true;
$_POST['fafar_cemed_delete_question_nonce'] = 'invalid';
check_delete( 'nonce' === fafar_cemed_delete_question()->code && ! $GLOBALS['trashed'], 'Nonce inválido foi aceito.' );
$_POST['fafar_cemed_delete_question_nonce'] = 'valid';
$_POST['cemed_question_id'] = '20';
check_delete( 'invalid_question' === fafar_cemed_delete_question()->code && ! $GLOBALS['trashed'], 'Um post comum foi aceito como pergunta.' );
$_POST['cemed_question_id'] = '10';
try { fafar_cemed_delete_question(); throw new RuntimeException( 'Sem redirecionamento.' ); } catch ( TestRedirect $redirect ) { check_delete( false !== strpos( $redirect->url, 'pergunta_excluida=10' ) && false === strpos( $redirect->url, 'pergunta=10' ), 'Redirecionamento incorreto.' ); }
check_delete( array( 10 ) === $GLOBALS['trashed'], 'Apenas a pergunta deve ser enviada à lixeira.' );
echo "PASS: exclusão de pergunta restrita a administradores preserva o post.\n";
