<?php
/** Testa a notificação de rascunhos sem enviar e-mails reais. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function get_post( $id ) { return 10 === $id ? (object) array( 'post_type' => 'post', 'post_status' => $GLOBALS['status'], 'post_title' => 'Título <teste>' ) : null; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['meta'][$key] ?? ''; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][$key] = $value; }
function fafar_cemed_email_delivery_enabled() { return $GLOBALS['production']; }
function current_time( $format ) { return '2026-12-03 12:00:00'; }
function absint( $value ) { return abs( (int) $value ); }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function wp_mail( $to, $subject, $body, $headers ) { $GLOBALS['mail'][] = compact( 'to', 'subject', 'body' ); return $GLOBALS['success']; }
function wp_next_scheduled( $hook, $args ) { return false; }
function wp_schedule_single_event( $time, $hook, $args ) { $GLOBALS['scheduled'][] = array( $hook, $args ); }
function check_notification( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
require dirname( __DIR__ ) . '/inc/modules/cemed-blog.php';
$GLOBALS['status'] = 'draft'; $GLOBALS['production'] = true; $GLOBALS['success'] = true;
$GLOBALS['mail'] = array(); $GLOBALS['scheduled'] = array();
$GLOBALS['meta'] = array( '_cemed_blog_draft_reasons' => array( 'Fora de Minas Gerais', 'Fora dos dias permitidos' ) );
fafar_cemed_blog_notify_draft( 10 );
$message = $GLOBALS['mail'][0];
check_notification( 'cemed.ufmg@gmail.com' === $message['to'] && false !== strpos( $message['body'], 'Fora de Minas Gerais' ) && false !== strpos( $message['body'], 'Fora dos dias permitidos' ), 'Destinatário ou motivos incorretos' );
check_notification( false !== strpos( $message['body'], 'post=10' ) && false !== strpos( $message['body'], 'Título &lt;teste&gt;' ), 'Link ou título incorretos' );
fafar_cemed_blog_notify_draft( 10 );
check_notification( count( $GLOBALS['mail'] ) === 1, 'Notificação repetida' );
unset( $GLOBALS['meta']['_cemed_blog_draft_notification'] ); $GLOBALS['success'] = false;
fafar_cemed_blog_notify_draft( 10 );
check_notification( 'failed' === $GLOBALS['meta']['_cemed_blog_draft_notification']['status'] && 1 === count( $GLOBALS['scheduled'] ), 'Falha sem nova tentativa' );
$GLOBALS['success'] = true; fafar_cemed_blog_notify_draft( 10 );
check_notification( 'sent' === $GLOBALS['meta']['_cemed_blog_draft_notification']['status'], 'Nova tentativa falhou' );
unset( $GLOBALS['meta']['_cemed_blog_draft_notification'] ); $GLOBALS['production'] = false; $before = count( $GLOBALS['mail'] );
fafar_cemed_blog_notify_draft( 10 );
check_notification( count( $GLOBALS['mail'] ) === $before && 'suppressed_non_production' === $GLOBALS['meta']['_cemed_blog_draft_notification']['status'], 'E-mail enviado em desenvolvimento' );
$GLOBALS['status'] = 'publish'; $GLOBALS['production'] = true;
fafar_cemed_blog_notify_draft( 10 );
check_notification( count( $GLOBALS['mail'] ) === $before, 'Post publicado gerou notificação' );
echo "PASS: motivos, destinatário, tentativas e ambiente.\n";
