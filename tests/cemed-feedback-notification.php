<?php
/** Avaliações notificam o Cemed e reutilizam o fluxo de tentativas. */
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
class WP_Error { public $code; function __construct( $code, $message ) { $this->code = $code; } }
class FeedbackRedirect extends RuntimeException {}
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function absint( $value ) { return abs( (int) $value ); }
function wp_unslash( $value ) { return $value; }
function get_post( $id ) { return 10 === $id ? (object) array( 'ID' => 10, 'post_type' => 'cemed_pergunta', 'post_status' => 'publish' ) : null; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['meta'][$key] ?? ''; }
function add_post_meta( $id, $key, $value, $unique ) { if ( isset( $GLOBALS['meta'][$key] ) ) { return false; } $GLOBALS['meta'][$key] = $value; return true; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][$key] = $value; }
function wp_verify_nonce( $nonce, $action ) { return 'valid' === $nonce; }
function sanitize_textarea_field( $text ) { return $text; }
function current_time( $type ) { return '2026-12-03 12:00:00'; }
function wp_get_environment_type() { return $GLOBALS['environment']; }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES ); }
function esc_url( $url ) { return $url; }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
function get_permalink() { return 'https://example.test/feedback/'; }
function wp_safe_redirect( $url, $status ) { throw new FeedbackRedirect(); }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_mail( $to, $subject, $body, $headers ) { $GLOBALS['mail'][] = compact( 'to', 'subject', 'body' ); return $GLOBALS['send_success']; }
function wp_next_scheduled( $hook, $args ) { return false; }
function wp_schedule_single_event( $time, $hook, $args ) { $GLOBALS['scheduled'][] = $args; }
function check_feedback( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } }
require dirname( __DIR__ ) . '/inc/modules/cemed.php';
function reset_feedback_fixture() {
 $GLOBALS['meta'] = array( '_cemed_public_post_id' => 20, '_cemed_code' => 'CEMEDUFMG-1234567890' );
 $GLOBALS['mail'] = array(); $GLOBALS['scheduled'] = array(); $GLOBALS['send_success'] = true;
 $_SERVER['REQUEST_METHOD'] = 'POST';
 $_POST = array( 'fafar_cemed_feedback_action' => 'submit', 'fafar_cemed_feedback_nonce' => 'valid', 'duvida_esclarecida' => 'Sim', 'linguagem_clara' => 'Sim', 'nota' => '5', 'comentarios' => 'Texto particular' );
}
$GLOBALS['environment'] = 'production'; reset_feedback_fixture();
try { fafar_cemed_handle_feedback( get_post( 10 ), 'token' ); } catch ( FeedbackRedirect $e ) {}
check_feedback( count( $GLOBALS['mail'] ) === 1 && array( 'cemed.ufmg@gmail.com' ) === $GLOBALS['mail'][0]['to'], 'Destinatário ou envio incorreto.' );
check_feedback( false !== strpos( $GLOBALS['mail'][0]['body'], 'pergunta=10' ) && false === strpos( $GLOBALS['mail'][0]['body'], 'Texto particular' ), 'Link ou privacidade incorretos.' );
check_feedback( 'sent' === $GLOBALS['meta']['_cemed_email_feedback']['status'], 'Envio não registrado.' );
check_feedback( 'already_sent' === fafar_cemed_handle_feedback( get_post( 10 ), 'token' )->code && count( $GLOBALS['mail'] ) === 1, 'Avaliação repetida gerou nova notificação.' );
reset_feedback_fixture(); $GLOBALS['send_success'] = false;
try { fafar_cemed_handle_feedback( get_post( 10 ), 'token' ); } catch ( FeedbackRedirect $e ) {}
check_feedback( 'failed' === $GLOBALS['meta']['_cemed_email_feedback']['status'] && array( array( 10, 'feedback' ) ) === $GLOBALS['scheduled'], 'Falha não agendou tentativa.' );
$GLOBALS['send_success'] = true; fafar_cemed_retry_notification( 10, 'feedback' );
check_feedback( 'sent' === $GLOBALS['meta']['_cemed_email_feedback']['status'] && 2 === count( $GLOBALS['mail'] ), 'Tentativa não enviou a notificação.' );
$GLOBALS['environment'] = 'development'; reset_feedback_fixture();
try { fafar_cemed_handle_feedback( get_post( 10 ), 'token' ); } catch ( FeedbackRedirect $e ) {}
check_feedback( ! $GLOBALS['mail'] && 'suppressed_non_production' === $GLOBALS['meta']['_cemed_email_feedback']['status'], 'Desenvolvimento enviou e-mail real.' );
echo "PASS: notificação de avaliação, repetição, falhas e ambiente.\n";
